/*
  Prabin's Tank - AquaSense Water Tank Monitoring and Pump Control
  Tank: TANK-005 / "Prabin subedi tank" (H 50 x B 40 x W 20 cm, 40 L)
  Device key: esp32-tank (linked to tank id 2 in the aquasense database)
  Board: ESP32 DevKit V1 (30-pin, select "DOIT ESP32 DEVKIT V1" in Arduino IDE)
  Library needed: ArduinoJson by Benoit Blanchon (Tools > Manage Libraries)

  Pin wiring:
  - Relay module IN  -> D25 (GPIO25), VCC -> + rail (5V), GND -> - rail
  - Sensor TRIG (RX) -> D27 (GPIO27) directly
  - Sensor ECHO (TX) -> 1k resistor -> D26 (GPIO26), and from D26 a 2k resistor -> - rail (GND)
  - Sensor 5V        -> + rail, Sensor GND -> - rail
  - ESP32 VIN        -> + rail, ESP32 GND -> - rail
  - ESP32 powered from its USB port (5V adapter); pump powered separately from its DC battery pack
*/

#include <WiFi.h>
#include <HTTPClient.h>
#include <WiFiClientSecure.h>
#include <ArduinoJson.h>

/* Pins (do not change unless you rewire) */
const int RELAY_PIN = 25;     // D25 -> relay IN
const int ECHO_PIN  = 26;     // D26 -> 1k/2k divider middle point
const int TRIG_PIN  = 27;     // D27 -> sensor TRIG (RX)

/* Wi-Fi and AquaSense server */
// Only 2.4 GHz Wi-Fi works on ESP32 (5 GHz networks are not supported).
// PC and ESP32 must be on the same Wi-Fi/LAN network.
const char WIFI_NAME[]     = "Aquasense";        // <-- SET your 2.4 GHz Wi-Fi name (SSID)
const char WIFI_PASSWORD[] = "Aquasense11";    // <-- SET your Wi-Fi password

// Server runs on this PC on the same Wi-Fi/LAN: php -S 0.0.0.0:8000
// Current PC Wi-Fi IPv4: 10.0.201.1. If the PC IP changes, update it below.
const char API_URL[]       = "https://aqua.prasuco.com/api/readings.php";
const char DEVICE_KEY[]    = "esp32-tank";  // linked to TANK-005 in iot_devices

/* Safe defaults only. The firmware fetches the real height, breadth, width,
   capacity and pump rules from GET /api/readings.php (X-Device-Key) at startup,
   every 30 seconds, and on every POST reply, so DB changes apply automatically. */
const float DEFAULT_HEIGHT_CM = 50.0; // Prabin tank height: sensor face to bottom (EMPTY_CM)
const float DEFAULT_FULL_CM   = 25.0; // distance (cm) from sensor face to FULL water level
const int DEFAULT_PUMP_ON_LEVEL  = 20; // AUTO mode starts pump at or below 20 %
const int DEFAULT_PUMP_OFF_LEVEL = 90; // AUTO mode stops pump at or above 90 %
const unsigned long MAX_PUMP_MS = 5UL * 60UL * 1000UL;   // max continuous AUTO pump run: 5 minutes
const bool RELAY_ACTIVE_LOW = true;   // most 5V relay modules switch on with LOW; false if yours is opposite

const float NEAREST_CM = 20.0;        // sensor blind zone (~20-25 cm)
const unsigned long SEND_EVERY_MS = 2000;  // POST to server every 2 seconds

/* Tank settings fetched from the database (iot_devices -> tanks). */
volatile float tankHeightCm = DEFAULT_HEIGHT_CM;
volatile float tankBreadthCm = 40.0;
volatile float tankWidthCm = 20.0;
volatile float tankCapacityLiters = 40.0;
volatile float fullDistanceCm = DEFAULT_FULL_CM;
volatile int pumpOnLevel = DEFAULT_PUMP_ON_LEVEL;
volatile int pumpOffLevel = DEFAULT_PUMP_OFF_LEVEL;
volatile bool tankSettingsReady = false;   // true only after valid tank data is fetched from API

/* Shared status between the sensor/pump loop and the network task */
struct Status {
  int  level;           // 0 to 100 %
  int  distanceMm;
  bool pump;
  char mode;            // 'A' = auto, '1' = manual on, '0' = off
  int  fault;           // 0 = none, 1 = sensor fault, 2 = pump time-limit fault
};

QueueHandle_t statusQueue;            // latest status, for the web task
QueueHandle_t commandQueue;           // commands received from AquaSense

float distanceCm = 0;
int   level = 0;
char  mode = 'A';
bool  pumpOn = false;
bool  sensorFault = true;             // stays true until the first good reading
bool  timeoutFault = false;
int   badReadings = 0;
unsigned long pumpStart = 0;
unsigned long lastCycle = 0;

/* Sensor and pump control (runs on Arduino loop core) */

void setPump(bool on) {
  if (on && !pumpOn) pumpStart = millis();
  pumpOn = on;
  digitalWrite(RELAY_PIN, (on != RELAY_ACTIVE_LOW) ? HIGH : LOW);
}

// One distance measurement in cm, or -1 if out of range
float readOnce() {
  digitalWrite(TRIG_PIN, LOW);
  delayMicroseconds(5);
  digitalWrite(TRIG_PIN, HIGH);
  delayMicroseconds(20);
  digitalWrite(TRIG_PIN, LOW);

  unsigned long echoTime = pulseIn(ECHO_PIN, HIGH, 40000UL);
  float cm = echoTime * 0.0343 / 2.0;      // speed of sound = 0.0343 cm/us
  if (cm < NEAREST_CM || cm > (float)tankHeightCm + 5.0) return -1;
  return cm;
}

// Median of 5 readings, or -1 if fewer than 3 are valid
float readDistance() {
  float good[5];
  int n = 0;
  for (int i = 0; i < 5; i++) {
    float cm = readOnce();
    if (cm > 0) {
      int j = n++;
      while (j > 0 && good[j - 1] > cm) {
        good[j] = good[j - 1];
        j--;
      }
      good[j] = cm;
    }
    delay(60);                             // let old echoes fade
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
  float height = (float)tankHeightCm;
  float fullDistance = (float)fullDistanceCm;
  if (height <= fullDistance) return;      // wait for valid tank settings from server
  float percent = (height - cm) * 100.0 / (height - fullDistance);
  level = constrain((int)(percent + 0.5), 0, 100);
}

void readCommands() {
  char c;
  while (xQueueReceive(commandQueue, &c, 0)) {
    mode = c;
    timeoutFault = false;                  // a new command clears the time-limit fault
    pumpStart = millis();
  }
}

void controlPump() {
  // Manual on: the relay stays on until an explicit manual off or auto command.
  // Level limits, the 5-minute timer and sensor faults do not switch it off.
  if (mode == '1') {
    pumpStart = millis();       // manual runtime does not count toward auto timeout
    setPump(true);
    return;
  }
  if (mode == '0') {
    setPump(false);
    return;
  }

  // Auto mode only: hysteresis between pump_on_level and pump_off_level, plus safety lockouts.
  if (pumpOn && millis() - pumpStart >= MAX_PUMP_MS) timeoutFault = true;

  int onLevel = (int)pumpOnLevel;
  int offLevel = (int)pumpOffLevel;

  bool want = pumpOn;
  if (sensorFault || timeoutFault) want = false;       // pump off on any fault
  else if (level <= onLevel)  want = true;
  else if (level >= offLevel) want = false;
  setPump(want);
}

void shareStatus() {
  Status s = {level, (int)(distanceCm * 10 + 0.5), pumpOn, mode,
              sensorFault ? 1 : (timeoutFault ? 2 : 0)};
  xQueueOverwrite(statusQueue, &s);
  Serial.printf("Level %d %%, %.1f cm, pump %s, mode %c, fault %d\n",
                s.level, distanceCm, s.pump ? "on" : "off", s.mode, s.fault);
}

/* Server communication (runs on core 0 so slow Wi-Fi never delays pump safety) */

long lastCommandId = 0;

// AquaSense replies {"ok":true,"command":{"id":7,"action":"on"},"tank":{"height_cm":65,...}}
bool handleReply(const String &reply) {
  JsonDocument doc;
  if (deserializeJson(doc, reply)) return false;      // not valid JSON
  if (!doc["tank"].is<JsonObject>()) return false;    // tank data not available

  // Apply the tank settings fetched from the database.
  float height = doc["tank"]["height_cm"] | 0.0f;
  float breadth = doc["tank"]["breadth_cm"] | 0.0f;
  float width = doc["tank"]["width_cm"] | 0.0f;
  float capacity = doc["tank"]["capacity_liters"] | 0.0f;
  float fullDistance = doc["tank"]["full_distance_cm"] | 0.0f;
  int onLevel = doc["tank"]["pump_on_level"] | -1;
  int offLevel = doc["tank"]["pump_off_level"] | -1;

  if (height <= 0 || breadth <= 0 || width <= 0 || capacity <= 0 ||
      fullDistance <= 0 || fullDistance >= height ||
      onLevel < 0 || onLevel >= 100 || offLevel <= onLevel || offLevel > 100) {
    return false;
  }

  tankHeightCm = height;
  tankBreadthCm = breadth;
  tankWidthCm = width;
  tankCapacityLiters = capacity;
  fullDistanceCm = fullDistance;
  pumpOnLevel = onLevel;
  pumpOffLevel = offLevel;
  tankSettingsReady = true;

  long id = doc["command"]["id"] | 0L;
  if (id == 0 || id == lastCommandId) return true;   // settings are valid; no new command

  String action = doc["command"]["action"] | "";
  char c;
  if      (action == "on")   c = '1';
  else if (action == "off")  c = '0';
  else if (action == "auto") c = 'A';
  else return true;

  if (xQueueSend(commandQueue, &c, 0)) lastCommandId = id;   // confirmed in next POST via ack
  return true;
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

bool fetchTankSettings() {
  auto fetch = [](WiFiClient &client) -> bool {
    HTTPClient http;
    http.setConnectTimeout(3000);
    http.setTimeout(3000);
    if (!http.begin(client, API_URL)) return false;
    http.addHeader("X-Device-Key", DEVICE_KEY);
    int code = http.GET();
    bool ok = false;
    if (code == 200) ok = handleReply(http.getString());
    else Serial.printf("Tank settings reply %d\n", code);
    http.end();
    return ok;
  };

  if (strncmp(API_URL, "https://", 8) == 0) {
    WiFiClientSecure client;
    client.setInsecure();
    return fetch(client);
  } else {
    WiFiClient client;
    return fetch(client);
  }
}

void webTask(void *) {
  Status s;
  unsigned long lastSettingsFetch = 0;
  for (;;) {
    // 1. Wait for Wi-Fi before doing anything with the server.
    if (WiFi.status() != WL_CONNECTED) {
      tankSettingsReady = false;
      Serial.println("Waiting for Wi-Fi");
      delay(1000);
      continue;
    }

    // 2. Connect to the server and fetch tank details first.
    if (!tankSettingsReady || millis() - lastSettingsFetch >= 30000UL) {
      bool wasReady = tankSettingsReady;
      bool ok = fetchTankSettings();
      lastSettingsFetch = millis();
      if (!ok) {
        tankSettingsReady = false;
        Serial.println("Waiting for tank data from server");
        delay(2000);
        continue;
      }
      if (!wasReady) {
        Status drop;
        while (xQueueReceive(statusQueue, &drop, 0)) {}   // discard stale pre-connect readings
      }
      Serial.println("Tank data loaded from server");
    }

    // 3. Send readings only after valid tank details are available.
    if (xQueuePeek(statusQueue, &s, 0)) {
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

/* Startup */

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

  enableLoopWDT();               // restart (with pump off) if loop() ever hangs
}

void loop() {
  readCommands();

  // Do not read the sensor or queue readings until Wi-Fi is connected and tank data is loaded.
  // A manual-on pump keeps running even if Wi-Fi or tank settings are temporarily unavailable.
  if (!tankSettingsReady) {
    setPump(mode == '1');
    lastCycle = millis();
    delay(10);
    return;
  }

  if (millis() - lastCycle >= 1000) {      // read sensor and run pump logic once every second
    lastCycle = millis();
    updateLevel();
    controlPump();
    shareStatus();
  }
  delay(10);
}
