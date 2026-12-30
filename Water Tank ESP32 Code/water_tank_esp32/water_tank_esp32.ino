/*
  Water Tank Monitoring System - ESP32 DevKit V1
  Measures the water level with a waterproof ultrasonic sensor, switches
  the pump relay, and exchanges data with the web application (API).
  Library needed: ArduinoJson (Tools > Manage Libraries)
*/
#include <WiFi.h>
#include <HTTPClient.h>
#include <WiFiClientSecure.h>
#include <ArduinoJson.h>

// ---------- Pins ----------
const int RELAY_PIN = 25;     // relay IN
const int ECHO_PIN  = 26;     // sensor ECHO through the 1k/2k divider
const int TRIG_PIN  = 27;     // sensor TRIG

// ---------- Wi-Fi and API: change these ----------
const char WIFI_NAME[]     = "your-wifi-name";       // 2.4 GHz network
const char WIFI_PASSWORD[] = "your-wifi-password";
const char API_URL[]       = "http://192.168.1.10/watertank/api/readings.php";
const char DEVICE_KEY[]    = "change-this-device-key";   // same as config.php

// ---------- Tank and pump: change these ----------
const float EMPTY_CM = 65.0;          // sensor to water when tank is empty
const float FULL_CM  = 25.0;          // sensor to water when full, 25 or more
const int PUMP_ON_LEVEL  = 20;        // start filling at or below 20 %
const int PUMP_OFF_LEVEL = 90;        // stop filling at or above 90 %
const unsigned long MAX_PUMP_MS = 5UL * 60UL * 1000UL;   // 5 minute limit
const bool RELAY_ACTIVE_LOW = true;   // false if the relay turns on with HIGH

const float NEAREST_CM = 20.0;        // the sensor cannot measure closer
const unsigned long SEND_EVERY_MS = 2000;

// What the web application needs to know
struct Status {
  int  level;           // 0 to 100 %
  int  distanceMm;
  bool pump;
  char mode;            // 'A' = auto, '1' = manual on, '0' = off
  int  fault;           // 0 = none, 1 = sensor, 2 = time limit
};

QueueHandle_t statusQueue;            // latest status, for the web task
QueueHandle_t commandQueue;           // commands from the web task

float distanceCm = 0;
int   level = 0;
char  mode = 'A';
bool  pumpOn = false;
bool  sensorFault = true;             // true until the first good reading
bool  timeoutFault = false;
int   badReadings = 0;
unsigned long pumpStart = 0;
unsigned long lastCycle = 0;

// ==================== Sensor and pump ====================

void setPump(bool on) {
  if (on && !pumpOn) pumpStart = millis();
  pumpOn = on;
  digitalWrite(RELAY_PIN, (on != RELAY_ACTIVE_LOW) ? HIGH : LOW);
}

// One reading in cm, or -1 if it is not valid
float readOnce() {
  digitalWrite(TRIG_PIN, LOW);
  delayMicroseconds(5);
  digitalWrite(TRIG_PIN, HIGH);
  delayMicroseconds(20);
  digitalWrite(TRIG_PIN, LOW);

  unsigned long echoTime = pulseIn(ECHO_PIN, HIGH, 40000UL);
  float cm = echoTime * 0.0343 / 2.0;      // speed of sound = 0.0343 cm/us
  if (cm < NEAREST_CM || cm > EMPTY_CM + 5.0) return -1;
  return cm;
}

// Middle value of 5 readings, or -1 if fewer than 3 are valid
float readDistance() {
  float good[5];
  int n = 0;
  for (int i = 0; i < 5; i++) {
    float cm = readOnce();
    if (cm > 0) {
      int j = n++;
      while (j > 0 && good[j - 1] > cm) {  // keep the list sorted
        good[j] = good[j - 1];
        j--;
      }
      good[j] = cm;
    }
    delay(60);                             // let old echoes die away
  }
  return (n >= 3) ? good[n / 2] : -1;
}

void updateLevel() {
  float cm = readDistance();
  if (cm < 0) {
    if (badReadings < 3) badReadings++;
    if (badReadings >= 3) sensorFault = true;
    return;
  }
  badReadings = 0;
  sensorFault = false;
  distanceCm = cm;
  float percent = (EMPTY_CM - cm) * 100.0 / (EMPTY_CM - FULL_CM);
  level = constrain((int)(percent + 0.5), 0, 100);
}

void readCommands() {
  char c;
  while (xQueueReceive(commandQueue, &c, 0)) {
    mode = c;
    timeoutFault = false;                  // a new command clears the limit
    pumpStart = millis();
  }
}

void controlPump() {
  if (pumpOn && millis() - pumpStart >= MAX_PUMP_MS) timeoutFault = true;

  if (mode == '1' && level >= PUMP_OFF_LEVEL) mode = '0';   // never overfill

  bool want = pumpOn;
  if (sensorFault || timeoutFault) want = false;            // safe state
  else if (mode == '1') want = true;
  else if (mode == '0') want = false;
  else if (level <= PUMP_ON_LEVEL)  want = true;
  else if (level >= PUMP_OFF_LEVEL) want = false;
  setPump(want);
}

void shareStatus() {
  Status s = {level, (int)(distanceCm * 10 + 0.5), pumpOn, mode,
              sensorFault ? 1 : (timeoutFault ? 2 : 0)};
  xQueueOverwrite(statusQueue, &s);
  Serial.printf("Level %d %%, %.1f cm, pump %s, mode %c, fault %d\n",
                s.level, distanceCm, s.pump ? "on" : "off", s.mode, s.fault);
}

// ==================== Web application ====================
// This part runs as a separate task, so a slow network
// can never delay the pump control.

long lastCommandId = 0;

// The reply looks like {"ok":true,"command":{"id":7,"action":"on"}}
void handleReply(const String &reply) {
  JsonDocument doc;
  if (deserializeJson(doc, reply)) return;      // not valid JSON
  long id = doc["command"]["id"] | 0L;
  if (id == 0 || id == lastCommandId) return;   // nothing new

  String action = doc["command"]["action"] | "";
  char c;
  if      (action == "on")   c = '1';
  else if (action == "off")  c = '0';
  else if (action == "auto") c = 'A';
  else return;

  if (xQueueSend(commandQueue, &c, 0)) lastCommandId = id;   // confirmed next time
}

void sendStatus(WiFiClient &client, const Status &s) {
  JsonDocument doc;
  doc["level"]       = s.level;
  doc["distance_mm"] = s.distanceMm;
  doc["pump"]        = s.pump ? 1 : 0;
  doc["mode"]        = s.mode == 'A' ? "auto" : (s.mode == '1' ? "on" : "off");
  doc["fault"]       = s.fault;
  doc["ack"]         = lastCommandId;
  String body;
  serializeJson(doc, body);

  HTTPClient http;
  http.setConnectTimeout(3000);
  http.setTimeout(3000);
  if (!http.begin(client, API_URL)) return;
  http.addHeader("Content-Type", "application/json");
  http.addHeader("X-Device-Key", DEVICE_KEY);
  int code = http.POST(body);
  if (code == 200) handleReply(http.getString());
  else Serial.printf("Server reply %d\n", code);
  http.end();
}

void webTask(void *) {
  Status s;
  for (;;) {
    if (WiFi.status() != WL_CONNECTED) {
      Serial.println("Waiting for Wi-Fi");
    } else if (xQueuePeek(statusQueue, &s, 0)) {
      if (strncmp(API_URL, "https://", 8) == 0) {
        WiFiClientSecure client;
        client.setInsecure();    // encrypted, but does not check the certificate
        sendStatus(client, s);
      } else {
        WiFiClient client;
        sendStatus(client, s);
      }
    }
    delay(SEND_EVERY_MS);
  }
}

// ==================== Start ====================

void setup() {
  pinMode(RELAY_PIN, OUTPUT);
  setPump(false);                // pump off before anything else
  pinMode(TRIG_PIN, OUTPUT);
  pinMode(ECHO_PIN, INPUT);
  Serial.begin(115200);

  statusQueue  = xQueueCreate(1, sizeof(Status));
  commandQueue = xQueueCreate(4, sizeof(char));

  WiFi.mode(WIFI_STA);
  WiFi.setAutoReconnect(true);
  WiFi.begin(WIFI_NAME, WIFI_PASSWORD);
  xTaskCreatePinnedToCore(webTask, "web", 12288, NULL, 1, NULL, 0);

  enableLoopWDT();               // restart, with the pump off, if loop() hangs
}

void loop() {
  readCommands();
  if (millis() - lastCycle >= 1000) {      // once every second
    lastCycle = millis();
    updateLevel();
    controlPump();
    shareStatus();
  }
  delay(10);
}
