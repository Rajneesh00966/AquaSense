
/* =====================================
   AQUASENSE ADMIN DASHBOARD
===================================== */


/* ACCESS CONTROL */
(function () {

    const signedInAdmin = sessionStorage.getItem("aquasense-admin");

    if (!signedInAdmin) {
        window.location.replace("login.html");
        return;
    }

    function logOut() {
        sessionStorage.removeItem("aquasense-admin");
        sessionStorage.removeItem("aquasense-user");
        sessionStorage.removeItem("aquasense-name");

        let redirected = false;
        const goLogin = () => {
            if (!redirected) {
                redirected = true;
                window.location.href = "login.html";
            }
        };
        setTimeout(goLogin, 1500);
        fetch("api/logout.php", { method: "POST", credentials: "same-origin" }).then(goLogin, goLogin);
    }

    document.getElementById("sidebarLogout")?.addEventListener("click", logOut);

})();


/* DASHBOARD GREETING */
(function () {
    const greeting = document.getElementById("adminGreeting");
    const name = sessionStorage.getItem("aquasense-name");

    if (!greeting || !name) return;

    const hour = new Date().getHours();
    const part = hour < 12 ? "Good morning" : hour < 17 ? "Good afternoon" : "Good evening";
    greeting.textContent = `${part}, ${name}`;
})();


/* =====================================
   TANK MANAGEMENT
===================================== */
let tankRecords = [];
let editingTankId = null;

const tanksContainer = document.getElementById("tanks");


// Escape HTML values for security
function escapeHTML(value) {

    return String(value ?? "").replace(/[&<>"']/g, char => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#039;"
    })[char]);

}

// Format liters for tank cards
function formatLiters(value) {

    const amount = Number(value);

    if (!Number.isFinite(amount)) return "0 L";

    return amount.toLocaleString(undefined, { maximumFractionDigits: 1 }) + " L";

}


// Fetch tanks from MySQL
async function loadTanks() {

    try {

        const response = await fetch("api/tanks.php", {
            credentials: "same-origin"
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || "Unable to load tanks.");
        }

        renderTanks(result.data);

    } catch (error) {

        console.error("Tank loading error:", error);

        tanksContainer.innerHTML = `
            <p class="loading-message error-message">Unable to load tanks. Please refresh the page.</p>
        `;

    }

}


// Render tank cards

function renderTanks(tanks) {
  tankRecords = tanks;

    if (!tanks || tanks.length === 0) {

        tanksContainer.innerHTML = `
            <p class="loading-message">No tanks registered yet. Click Add Tank to create one.</p>
        `;

        return;
    }

    tanksContainer.innerHTML = tanks.map(tank => {

        const active = Number(tank.is_active) === 1;
        const height = Number(tank.height_cm);
        const breadth = Number(tank.breadth_cm);
        const width = Number(tank.width_cm);
        const hasDimensions = [height, breadth, width].every(v => Number.isFinite(v) && v > 0);
        const dimensions = hasDimensions
            ? `${height} × ${breadth} × ${width} cm (H × B × W)`
            : "Not specified";
        const deviceLabel = tank.device_key
            ? `${tank.device_name || "ESP32"} (${tank.device_key})`
            : "Not linked";
        const pumpOn = Number(tank.pump_on_level ?? 20);
        const pumpOff = Number(tank.pump_off_level ?? 90);

        return `
        <article class="card tank-card">

            <div class="tank-visual" aria-hidden="true">
                <div class="tank">
                    <div class="water" style="--level:${active ? 100 : 0}%"></div>
                </div>
            </div>

            <div class="tank-info">

                <div class="tank-card-header">
                    <div class="tank-title">
                        <h3>${escapeHTML(tank.tank_name)}</h3>
                        <p>${escapeHTML(tank.tank_code)}</p>
                    </div>

                    <span class="water-status ${active ? "status-normal" : "status-waiting"}">
                        ${active ? "Active" : "Inactive"}
                    </span>
                </div>

                <div class="user-water-level">${formatLiters(tank.capacity_liters)}</div>
                <p class="tank-capacity-note">Tank capacity</p>

                <div class="tank-details">
                    <p><strong>Dimensions:</strong> ${escapeHTML(dimensions)}</p>
                    <p><strong>IoT Device:</strong> ${escapeHTML(deviceLabel)}</p>
                    <p><strong>Pump Rule:</strong> On ≤ ${pumpOn}% · Off ≥ ${pumpOff}%</p>
                    <p><strong>Location:</strong> ${escapeHTML(tank.location || "Not specified")}</p>
                    <p><strong>Description:</strong> ${escapeHTML(tank.description || "No description")}</p>
                </div>

                <div class="tank-actions">

                    <button type="button" class="btn" onclick="editTank(${Number(tank.id)})">
                        Edit
                    </button>

                    <button type="button" class="btn danger" onclick="deleteTank(${Number(tank.id)})">
                        Remove
                    </button>

                </div>

            </div>

        </article>
    `;

    }).join("");

}


// Edit existing tank
function editTank(id) {

    const tank = tankRecords.find(t => Number(t.id) === Number(id));

    if (!tank) {
        alert("Tank not found.");
        return;
    }

    editingTankId = Number(id);

    document.getElementById("tankModalTitle").textContent = "Edit Tank";

    const form = document.getElementById("addTankForm");

    form.elements["tank_code"].value = tank.tank_code;
    form.elements["tank_name"].value = tank.tank_name;
    form.elements["height_cm"].value = tank.height_cm ?? "";
    form.elements["breadth_cm"].value = tank.breadth_cm ?? "";
    form.elements["width_cm"].value = tank.width_cm ?? "";
    form.elements["capacity_liters"].value = tank.capacity_liters;
    form.elements["pump_on_level"].value = tank.pump_on_level ?? 20;
    form.elements["pump_off_level"].value = tank.pump_off_level ?? 90;
    form.elements["location"].value = tank.location;
    form.elements["description"].value = tank.description || "";
    form.elements["device_key"].value = tank.device_key || "";
    form.elements["device_name"].value = tank.device_name || "";

    tankModal.classList.add("active");
}


// Delete tank
async function deleteTank(id) {

    if (!confirm("Are you sure you want to delete this tank?")) {
        return;
    }

    try {

        const response = await fetch("api/tanks.php", {

            method: "DELETE",

            credentials: "same-origin",

            headers: {
                "Content-Type": "application/json"
            },

            body: JSON.stringify({ id })

        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || "Unable to delete tank.");
        }

        alert(result.message);

        await loadTanks();

    } catch (error) {

        alert(error.message);

        console.error(error);

    }

}


/* =====================================
   ADD TANK MODAL
===================================== */

const tankModal = document.getElementById("tankModal");
const addTankBtn = document.getElementById("addTankBtn");
const closeTankBtn = document.getElementById("closeTankModal");
const cancelTankBtn = document.getElementById("cancelTankBtn");
const addTankForm = document.getElementById("addTankForm");
const saveTankBtn = document.getElementById("saveTankBtn");
const tankHeightInput = document.getElementById("tankHeight");
const tankBreadthInput = document.getElementById("tankBreadth");
const tankWidthInput = document.getElementById("tankWidth");
const tankCapacityInput = document.getElementById("tankCapacity");

// Keep capacity aligned with the tank dimensions: volume = H x B x W in cm / 1000.
function syncTankCapacity() {
    const height = parseFloat(tankHeightInput?.value);
    const breadth = parseFloat(tankBreadthInput?.value);
    const width = parseFloat(tankWidthInput?.value);

    if (height > 0 && breadth > 0 && width > 0 && tankCapacityInput) {
        tankCapacityInput.value = ((height * breadth * width) / 1000).toFixed(2);
    }
}

[tankHeightInput, tankBreadthInput, tankWidthInput].forEach(input => {
    input?.addEventListener("input", syncTankCapacity);
});


// Open modal
if (addTankBtn && tankModal) {

   addTankBtn.addEventListener("click", () => {

    editingTankId = null;

    addTankForm.reset();

    document.getElementById("tankModalTitle").textContent = "Add New Tank";

    tankModal.classList.add("active");

});

}


// Close modal
function closeTankModal() {

    tankModal.classList.remove("active");

    editingTankId = null;

    addTankForm.reset();

    document.getElementById("tankModalTitle").textContent = "Add New Tank";

}

if (closeTankBtn) {
    closeTankBtn.addEventListener("click", closeTankModal);
}

if (cancelTankBtn) {
    cancelTankBtn.addEventListener("click", closeTankModal);
}


// Save new tank
if (addTankForm) {

    
addTankForm.addEventListener("submit", async function (event) {

    event.preventDefault();

    const formData = new FormData(addTankForm);

    const tankData = {
        tank_code: formData.get("tank_code"),
        tank_name: formData.get("tank_name"),
        height_cm: formData.get("height_cm"),
        breadth_cm: formData.get("breadth_cm"),
        width_cm: formData.get("width_cm"),
        capacity_liters: formData.get("capacity_liters"),
        pump_on_level: formData.get("pump_on_level"),
        pump_off_level: formData.get("pump_off_level"),
        location: formData.get("location"),
        description: formData.get("description"),
        device_key: formData.get("device_key") || "",
        device_name: formData.get("device_name") || ""
    };

    const isEditing = editingTankId !== null;

    if (isEditing) {
        tankData.id = editingTankId;
    }

    saveTankBtn.disabled = true;
    saveTankBtn.textContent = "Saving...";

    try {

        const response = await fetch("api/tanks.php", {
            method: isEditing ? "PUT" : "POST",
            credentials: "same-origin",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify(tankData)
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || "Unable to save tank.");
        }

        alert(isEditing
            ? "Tank updated successfully!"
            : "Tank added successfully!"
        );

        closeTankModal();
        addTankForm.reset();

        editingTankId = null;

        document.getElementById("tankModalTitle").textContent = "Add New Tank";

        await loadTanks();

    } catch (error) {

        alert(error.message);
        console.error(error);

    } finally {

        saveTankBtn.disabled = false;
        saveTankBtn.textContent = "Save Tank";

    }

});


}


/* =====================================
   INITIALIZE DASHBOARD
===================================== */

loadTanks();

/* =====================================
   USER TANK ASSIGNMENT
===================================== */

const assignmentModal = document.getElementById("assignmentModal");
const assignTankBtn = document.getElementById("assignTankBtn");
const closeAssignmentBtn = document.getElementById("closeAssignmentModal");
const cancelAssignmentBtn = document.getElementById("cancelAssignmentBtn");
const assignmentForm = document.getElementById("assignmentForm");

const assignmentTank = document.getElementById("assignmentTank");
const assignmentUser = document.getElementById("assignmentUser");
const assignmentList = document.getElementById("assignmentList");


// Load assignment data
async function loadAssignments() {

    try {

        const response = await fetch("api/assignments.php", {
            credentials: "same-origin"
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message);
        }

        const { users, tanks, assignments } = result.data;

        assignmentTank.innerHTML =
            '<option value="">Choose a tank</option>' +
            tanks.map(tank => `
                <option value="${Number(tank.id)}">
                    ${escapeHTML(tank.tank_name)} (${escapeHTML(tank.tank_code)})
                </option>
            `).join("");

        assignmentUser.innerHTML =
            '<option value="">Choose a user</option>' +
            users.map(user => `
                <option value="${Number(user.id)}">
                    ${escapeHTML(user.full_name)} (${escapeHTML(user.email)})
                </option>
            `).join("");

        renderAssignments(assignments);

    } catch (error) {

        console.error("Assignment loading error:", error);

        assignmentList.textContent = "Unable to load assignments.";

    }

}


// Display current assignments
function renderAssignments(assignments) {

    if (!assignments.length) {

        assignmentList.innerHTML = `
            <p>No tanks have been assigned yet.</p>
        `;

        return;
    }

    assignmentList.innerHTML = assignments.map(item => `

        <div class="assignment-item">

            <div>
                <strong>${escapeHTML(item.tank_name)}</strong>

                <p>
                    Assigned to: ${escapeHTML(item.full_name)}
                    (${escapeHTML(item.email)})
                </p>
            </div>

            <button
                type="button"
                onclick="removeAssignment(${Number(item.assignment_id)})">
                Remove
            </button>

        </div>

    `).join("");

}


// Open assignment modal
if (assignTankBtn) {

    assignTankBtn.addEventListener("click", async () => {

        assignmentModal.classList.add("active");

        await loadAssignments();

    });

}


// Close assignment modal
function closeAssignmentModal() {

    assignmentModal.classList.remove("active");

    assignmentForm.reset();

}

if (closeAssignmentBtn) {
    closeAssignmentBtn.addEventListener("click", closeAssignmentModal);
}

if (cancelAssignmentBtn) {
    cancelAssignmentBtn.addEventListener("click", closeAssignmentModal);
}

if (assignmentForm) {
    assignmentForm.addEventListener("submit", async function(event) {

    event.preventDefault();

    const tankId = assignmentTank.value;
    const userId = assignmentUser.value;

    if (!tankId || !userId) {
        alert("Please select both a tank and a user.");
        return;
    }

    const saveButton = document.getElementById("saveAssignmentBtn");

    saveButton.disabled = true;
    saveButton.textContent = "Assigning...";

    try {

        const response = await fetch("api/assignments.php", {

            method: "POST",

            credentials: "same-origin",

            headers: {
                "Content-Type": "application/json"
            },

            body: JSON.stringify({
                tank_id: Number(tankId),
                user_id: Number(userId)
            })

        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message);
        }

        alert(result.message);

        assignmentForm.reset();

        await loadAssignments();

    } catch (error) {

        alert(error.message);

        console.error(error);

    } finally {

        saveButton.disabled = false;
        saveButton.textContent = "Assign Tank";

    }
    
});

}
// Remove assignment
async function removeAssignment(assignmentId) {

    if (!confirm("Remove this tank assignment?")) {
        return;
    }

    try {

        const response = await fetch("api/assignments.php", {

            method: "DELETE",

            credentials: "same-origin",

            headers: {
                "Content-Type": "application/json"
            },

            body: JSON.stringify({
                assignment_id: assignmentId
            })

        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message);
        }

        alert(result.message);

        await loadAssignments();

    } catch (error) {

        alert(error.message);

    }

}

const simulationForm = document.getElementById("simulationForm");
const simulationTank = document.getElementById("simulationTank");
const simulationLevel = document.getElementById("simulationLevel");
const simulationMessage = document.getElementById("simulationMessage");
const waterReadings = document.getElementById("waterReadings");

// Load tanks into the simulation dropdown
async function loadSimulationTanks() {
    try {
        const response = await fetch("api/tanks.php", {
            credentials: "same-origin"
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || "Could not load tanks.");
        }

        simulationTank.innerHTML =
            '<option value="">Choose a tank</option>';

        result.data.forEach(tank => {
            simulationTank.innerHTML += `
                <option value="${tank.id}">
                    ${escapeHTML(tank.tank_name)}
                    (${escapeHTML(tank.tank_code)})
                </option>
            `;
        });

    } catch (error) {
        simulationMessage.textContent = error.message;
    }
}

// Per-tank auto/manual pump control
const tankPumpPending = new Set();
const tankPumpNotices = new Map();

function tankPumpControlHTML(tank) {
    const tankId = tank.id;
    const key = String(tankId);
    const hasDevice = Boolean(tank.device_key);
    const online = Number(tank.online) === 1;
    const mode = ['auto', 'on', 'off'].includes(String(tank.mode)) ? String(tank.mode) : 'auto';
    const pump = Number(tank.pump) === 1;
    const pending = tankPumpPending.has(key);
    const disabled = !online || pending;
    const notice = tankPumpNotices.get(key);
    let message = '';
    let messageError = false;
    if (!hasDevice) message = 'No IoT device linked to this tank.';
    else if (!online) message = 'Device offline. Controls unavailable.';
    if (notice) {
        message = notice.text;
        messageError = Boolean(notice.error);
    }
    const state = online && hasDevice
        ? `Mode: ${mode === 'auto' ? 'Auto' : 'Manual'} · Pump: ${pump ? 'On' : 'Off'}`
        : 'Mode: -- · Pump: --';
    const actionButton = (action, label) => `<button type="button" class="btn${online && mode === action ? ' active' : ''}" data-tank-pump-action="${action}" data-tank-id="${escapeHTML(tankId)}" ${disabled ? 'disabled' : ''}>${label}</button>`;
    return `<div class="tank-pump-box">
        <div class="tank-pump-status"><span>${escapeHTML(state)}</span></div>
        <div class="tank-pump-controls">
            ${actionButton('auto', 'Auto')}
            ${actionButton('on', 'Manual On')}
            ${actionButton('off', 'Manual Off')}
        </div>
        <p class="tank-pump-message${messageError ? ' error-message' : ''}">${escapeHTML(message)}</p>
    </div>`;
}

async function sendTankPumpCommand(tankId, action, button) {
    const key = String(tankId);
    if (tankPumpPending.has(key)) return;
    tankPumpPending.add(key);
    tankPumpNotices.set(key, { text: 'Sending command...', error: false });
    button.closest('.tank-card')?.querySelectorAll('[data-tank-pump-action]').forEach(item => { item.disabled = true; });
    const message = button.closest('.tank-card')?.querySelector('.tank-pump-message');
    if (message) {
        message.textContent = 'Sending command...';
        message.classList.remove('error-message');
    }
    let successText = '';
    try {
        const response = await fetch('api/command.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ tank_id: Number(tankId), action })
        });
        const result = await response.json();
        if (!response.ok || !result.ok) throw new Error(result.error || result.message || 'Could not send command.');
        successText = action === 'auto' ? 'Auto mode command sent. Waiting for ESP32...'
            : action === 'on' ? 'Manual pump ON command sent. Waiting for ESP32...'
            : 'Manual pump OFF command sent. Waiting for ESP32...';
        tankPumpNotices.set(key, { text: successText, error: false });
        setTimeout(() => {
            const currentNotice = tankPumpNotices.get(key);
            if (currentNotice && currentNotice.text === successText) {
                tankPumpNotices.delete(key);
                loadWaterReadings();
            }
        }, 6000);
    } catch (error) {
        tankPumpNotices.set(key, { text: error.message || 'Could not send command.', error: true });
    } finally {
        tankPumpPending.delete(key);
        await loadWaterReadings();
        if (typeof window.refreshDeviceStatus === 'function') window.refreshDeviceStatus();
    }
}

document.addEventListener('click', event => {
    const button = event.target instanceof Element ? event.target.closest('[data-tank-pump-action]') : null;
    if (!button) return;
    sendTankPumpCommand(button.dataset.tankId, button.dataset.tankPumpAction, button);
});

// Load latest readings
async function loadWaterReadings() {
    try {
        const response = await fetch("api/readings.php", {
            credentials: "same-origin",
            cache: "no-store"
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || "Could not load readings.");
        }

        if (!result.data.length) {
            waterReadings.innerHTML = '<p class="loading-message">No tanks available.</p>';
            return;
        }

        waterReadings.innerHTML = result.data.map(tank => {
            const capacity = Number(tank.capacity_liters) || 0;
            const online = Number(tank.online) === 1;
            const hasLiveLevel = online && tank.live_level !== null && tank.live_level !== undefined && tank.live_level !== ''
                && Number.isFinite(Number(tank.live_level));
            const rawPercent = hasLiveLevel ? tank.live_level : tank.water_level_percent;
            const level = rawPercent === null || rawPercent === undefined || rawPercent === ''
                ? null
                : Number(rawPercent);
            let volume = tank.water_volume_liters === null || tank.water_volume_liters === undefined
                ? null
                : Number(tank.water_volume_liters);
            if (hasLiveLevel && capacity > 0 && level !== null) volume = capacity * Math.min(100, Math.max(0, level)) / 100;

            const levelPercent = level === null ? 0 : Math.min(100, Math.max(0, level));
            const pumpOn = Number(tank.pump_on_level ?? 20);
            const pumpOff = Number(tank.pump_off_level ?? 90);

            let status = "Waiting for Reading";
            let statusClass = "status-waiting";

            if (level !== null) {
                if (level <= pumpOn) {
                    status = "Low Water";
                    statusClass = "status-low";
                } else if (level >= pumpOff) {
                    status = "Tank Almost Full";
                    statusClass = "status-full";
                } else {
                    status = "Normal";
                    statusClass = "status-normal";
                }
            }

            const lastUpdated = online && tank.live_last_seen ? tank.live_last_seen : tank.recorded_at;

            return `
                <article class="card tank-card">
                    <div class="tank-visual" aria-hidden="true">
                        <div class="tank">
                            <div class="water" style="--level:${levelPercent}%"></div>
                        </div>
                    </div>

                    <div class="tank-info">
                        <div class="tank-card-header">
                            <div class="tank-title">
                                <h3>${escapeHTML(tank.tank_name)}</h3>
                                <p>${escapeHTML(tank.tank_code)}</p>
                            </div>

                            <span class="water-status ${statusClass}">${status}</span>
                        </div>

                        <div class="user-water-level">
                            ${level === null ? "--%" : level.toFixed(1) + "%"}
                        </div>

                        <div class="user-water-progress">
                            <div class="user-water-progress-fill" style="width:${levelPercent}%"></div>
                        </div>

                        <div class="tank-details">
                            <p>
                                <strong>Water Volume:</strong>
                                ${volume === null ? "--" : volume.toLocaleString(undefined, { maximumFractionDigits: 1 }) + " L"}
                            </p>

                            <p>
                                <strong>Tank Capacity:</strong>
                                ${formatLiters(tank.capacity_liters)}
                            </p>

                            <p>
                                <strong>Location:</strong>
                                ${escapeHTML(tank.location || "Not specified")}
                            </p>

                            <p>
                                <strong>Last Updated:</strong>
                                ${lastUpdated
                                    ? escapeHTML(lastUpdated)
                                    : "No reading yet"}
                            </p>
                        </div>

                        ${tankPumpControlHTML(tank)}
                    </div>
                </article>
            `;
        }).join("");

    } catch (error) {
        waterReadings.innerHTML =
            `<p class="loading-message error-message">${escapeHTML(error.message)}</p>`;
    }
}

// Save a simulated reading
simulationForm.addEventListener("submit", async function(event) {
    event.preventDefault();

    simulationMessage.textContent = "Saving reading...";

    try {
                const response = await fetch("api/readings.php", {
            method: "POST",
            credentials: "same-origin",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify({
                tank_id: simulationTank.value,
                water_level_percent: simulationLevel.value
            })
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || "Could not save reading.");
        }

        simulationMessage.textContent =
            "Water reading saved successfully!";

        await loadWaterReadings();

    } catch (error) {
        simulationMessage.textContent = error.message;
    }
});

// Initial loading and polling
loadSimulationTanks();
loadWaterReadings();
setInterval(loadWaterReadings, 3000);

/* AQUASENSE REPORTS MODULE */

const reportTank = document.getElementById("reportTank");
const reportStartDate = document.getElementById("reportStartDate");
const reportEndDate = document.getElementById("reportEndDate");
const generateReportBtn = document.getElementById("generateReportBtn");
const reportMessage = document.getElementById("reportMessage");
const reportTableBody = document.getElementById("reportTableBody");

let waterLevelChart = null;

// Set default date range to the last 7 days
function setDefaultReportDates() {
    const today = new Date();

    const end = today.toLocaleDateString("en-CA");
    const startDate = new Date(today);
    startDate.setDate(startDate.getDate() - 6);

    reportStartDate.value = startDate.toLocaleDateString("en-CA");
    reportEndDate.value = end;
}

// Load tanks into report dropdown
async function loadReportTanks() {
    try {
        const response = await fetch("api/tanks.php", {
            credentials: "same-origin"
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || "Unable to load tanks.");
        }

        reportTank.innerHTML = '<option value="">All Tanks</option>';

        result.data.forEach(tank => {
            reportTank.innerHTML += `
                <option value="${Number(tank.id)}">
                    ${escapeHTML(tank.tank_name)}
                    (${escapeHTML(tank.tank_code)})
                </option>
            `;
        });

    } catch (error) {
        reportMessage.textContent = error.message;
    }
}

// Generate report
async function generateWaterReport() {
    const start = reportStartDate.value;
    const end = reportEndDate.value;
    const tankId = reportTank.value;

    if (!start || !end) {
        reportMessage.textContent = "Please select both dates.";
        return;
    }

    if (start > end) {
        reportMessage.textContent =
            "Start date cannot be after end date.";
        return;
    }

    reportMessage.textContent = "Generating report...";
    generateReportBtn.disabled = true;

    try {
        const params = new URLSearchParams({
            start_date: start,
            end_date: end
        });

        if (tankId) {
            params.append("tank_id", tankId);
        }

        const response = await fetch(
            `api/reports.php?${params.toString()}`,
            { credentials: "same-origin" }
        );

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || "Unable to generate report.");
        }

        displayReportSummary(result.data.summary);
        displayReportChart(result.data.readings);
        displayReportTable(result.data.readings);

        reportMessage.textContent =
            `${result.data.summary.total_readings} reading(s) found.`;

    } catch (error) {
        reportMessage.textContent = error.message;

    } finally {
        generateReportBtn.disabled = false;
    }
}

// Display summary cards
function displayReportSummary(summary) {
    document.getElementById("totalReadings").textContent =
        summary.total_readings;

    document.getElementById("averageLevel").textContent =
        Number(summary.average_level).toFixed(1) + "%";

    document.getElementById("highestLevel").textContent =
        Number(summary.highest_level).toFixed(1) + "%";

    document.getElementById("lowestLevel").textContent =
        Number(summary.lowest_level).toFixed(1) + "%";

    document.getElementById("averageVolume").textContent =
        Number(summary.average_volume).toLocaleString() + " L";
}

// Draw water level chart
function displayReportChart(readings) {
    const canvas = document.getElementById("waterLevelChart");

    if (waterLevelChart) {
        waterLevelChart.destroy();
    }

    waterLevelChart = new Chart(canvas, {
        type: "line",

        data: {
            labels: readings.map(reading => reading.recorded_at),

            datasets: [{
                label: "Water Level (%)",

                data: readings.map(reading =>
                    Number(reading.water_level_percent)
                ),

                borderColor: "#0284c7",
                backgroundColor: "rgba(2, 132, 199, 0.12)",

                borderWidth: 2,
                fill: true,
                tension: 0.28,

                pointRadius: 3,
                pointHoverRadius: 5
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            scales: {
                y: {
                    min: 0,
                    max: 100,

                    title: {
                        display: true,
                        text: "Water Level (%)"
                    }
                },

                x: {
                    title: {
                        display: true,
                        text: "Recorded Date and Time"
                    }
                }
            },

            plugins: {
                legend: {
                    display: true
                }
            }
        }
    });
}

// Display reading history table
function displayReportTable(readings) {
    if (readings.length === 0) {
        reportTableBody.innerHTML = `
            <tr>
                <td colspan="5">No readings found for this period.</td>
            </tr>
        `;
        return;
    }

    reportTableBody.innerHTML = readings.map(reading => `
        <tr>
            <td>${escapeHTML(reading.tank_name)}</td>

            <td>
                ${Number(reading.water_level_percent).toFixed(1)}%
            </td>

            <td>
                ${Number(reading.water_volume_liters).toLocaleString()} L
            </td>

            <td>${escapeHTML(reading.source)}</td>

            <td>${escapeHTML(reading.recorded_at)}</td>
        </tr>
    `).join("");
}

// Button event
generateReportBtn.addEventListener("click", generateWaterReport);

// Initial loading
setDefaultReportDates();
loadReportTanks();
generateWaterReport();

/* SIDEBAR NAVIGATION */
(function () {
    const navLinks = [...document.querySelectorAll('.sidebar-nav .nav-link[data-section]')];
    const pageViews = [...document.querySelectorAll('.page-view[id]')];
    const pageTitle = document.getElementById('pageTitle');
    const appShell = document.getElementById('appShell');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarBackdrop = document.getElementById('sidebarBackdrop');

    const sectionTitles = {
        dashboardView: 'Dashboard',
        tanksView: 'Tank Management',
        assignmentsView: 'Tank Assignments',
        monitoringView: 'Live Monitoring',
        simulationView: 'Water Simulation',
        reportsSection: 'Reports & Analytics'
    };

    const isMobile = () => window.matchMedia('(max-width: 760px)').matches;

    function sidebarIsOpen() {
        return isMobile()
            ? appShell.classList.contains('sidebar-mobile-open')
            : !appShell.classList.contains('sidebar-collapsed');
    }

    function setSidebar(open) {
        appShell.classList.toggle('sidebar-mobile-open', open && isMobile());
        appShell.classList.toggle('sidebar-collapsed', !open && !isMobile());
        sidebarToggle?.setAttribute('aria-expanded', String(open));
        sidebarToggle?.setAttribute('aria-label', open ? 'Close sidebar' : 'Open sidebar');
        sidebarToggle?.setAttribute('title', open ? 'Close sidebar' : 'Open sidebar');
    }

    sidebarToggle?.addEventListener('click', () => setSidebar(!sidebarIsOpen()));
    sidebarBackdrop?.addEventListener('click', () => setSidebar(false));

    function closeNotifications() {
        const panel = document.getElementById('notificationPanel');
        const button = document.getElementById('alertButton');
        if (panel && !panel.hidden) {
            panel.hidden = true;
            button?.setAttribute('aria-expanded', 'false');
        }
    }

    function showView(viewId, updateHash = false) {
        if (!sectionTitles[viewId]) viewId = 'dashboardView';

        const target = pageViews.find(view => view.id === viewId)
            || pageViews.find(view => view.id === 'dashboardView');
        if (!target) return;

        pageViews.forEach(view => {
            const active = view === target;
            view.hidden = !active;
            view.classList.toggle('active', active);
        });

        navLinks.forEach(link => {
            const active = link.dataset.section === target.id;
            link.classList.toggle('active', active);
            if (active) link.setAttribute('aria-current', 'page');
            else link.removeAttribute('aria-current');
        });

        if (pageTitle) pageTitle.textContent = sectionTitles[target.id];
        if (updateHash && window.location.hash !== '#' + target.id) {
            history.replaceState(null, '', '#' + target.id);
        }
        if (isMobile()) setSidebar(false);
        closeNotifications();
        window.scrollTo({ top: 0, behavior: 'auto' });

        if (target.id === 'reportsSection' && typeof generateWaterReport === 'function') {
            generateWaterReport();
        }
        if (target.id === 'monitoringView') {
            if (typeof window.refreshDeviceStatus === 'function') window.refreshDeviceStatus();
            if (typeof loadWaterReadings === 'function') loadWaterReadings();
        }
    }

    navLinks.forEach(link => {
        link.addEventListener('click', event => {
            event.preventDefault();
            showView(link.dataset.section, true);
        });
    });

    window.addEventListener('hashchange', () => {
        const requested = window.location.hash.replace('#', '');
        if (sectionTitles[requested]) showView(requested);
    });

    window.addEventListener('resize', () => {
        if (isMobile()) {
            appShell.classList.remove('sidebar-collapsed');
            appShell.classList.remove('sidebar-mobile-open');
            sidebarToggle?.setAttribute('aria-expanded', 'false');
            sidebarToggle?.setAttribute('aria-label', 'Open sidebar');
        } else {
            appShell.classList.remove('sidebar-mobile-open');
            sidebarToggle?.setAttribute('aria-expanded', String(!appShell.classList.contains('sidebar-collapsed')));
        }
    });

    setSidebar(!isMobile());

    const initialSection = window.location.hash.replace('#', '');
    showView(sectionTitles[initialSection] ? initialSection : 'dashboardView');
})();

/* =====================================
   ADMIN ALERT / NOTIFICATION PANEL
===================================== */
(function () {
    const alertButton = document.getElementById('alertButton');
    const notificationPanel = document.getElementById('notificationPanel');
    const notificationList = document.getElementById('notificationList');
    const notificationSummary = document.getElementById('notificationSummary');
    const unreadCount = document.getElementById('unreadAlertCount');
    const refreshButton = document.getElementById('refreshNotificationsBtn');
    const markAllButton = document.getElementById('markAllNotificationsBtn');

    if (!alertButton || !notificationPanel || !notificationList) return;

    let notificationCache = [];

    function formatNotificationDate(value) {
        if (!value) return 'Date unavailable';
        const date = new Date(String(value).replace(' ', 'T'));
        if (Number.isNaN(date.getTime())) return String(value);
        return date.toLocaleString();
    }

    function renderNotifications(items) {
        notificationCache = Array.isArray(items) ? items : [];
        const unread = notificationCache.filter(item => Number(item.is_read) === 0).length;

        if (unreadCount) {
            unreadCount.textContent = unread > 99 ? '99+' : String(unread);
            unreadCount.hidden = unread === 0;
        }

        if (notificationSummary) {
            notificationSummary.textContent = `${notificationCache.length} total · ${unread} unread`;
        }

        if (notificationCache.length === 0) {
            notificationList.innerHTML = '<div class="notification-empty">No notifications yet.</div>';
            return;
        }

        notificationList.innerHTML = notificationCache.map(item => {
            const isRead = Number(item.is_read) === 1;
            const title = escapeHTML(item.title || item.alert_type || 'Water tank alert');
            const message = escapeHTML(item.message || 'No additional details.');
            const tank = [item.tank_name, item.tank_code].filter(Boolean).map(escapeHTML).join(' · ');
            const user = item.full_name ? `<span>User: ${escapeHTML(item.full_name)}</span>` : '';
            const date = escapeHTML(formatNotificationDate(item.created_at));
            const type = escapeHTML(String(item.alert_type || 'Alert').replaceAll('_', ' '));

            return `
                <article class="notification-card ${isRead ? '' : 'unread'}">
                    <div class="notification-card-top">
                        <h3>${title}</h3>
                        <span class="notification-state">${isRead ? 'Read' : 'Unread'}</span>
                    </div>
                    <p>${message}</p>
                    <div class="notification-meta">
                        <span>${tank || 'Tank details unavailable'}</span>
                        ${user}
                        <span>${type}</span>
                        <span>${date}</span>
                    </div>
                </article>
            `;
        }).join('');
    }

    async function loadNotifications() {
        notificationList.innerHTML = '<div class="notification-empty">Loading notifications...</div>';
        if (refreshButton) refreshButton.disabled = true;

        try {
            const response = await fetch('api/notifications.php', {
                method: 'GET',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' }
            });
            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Unable to load notifications.');
            }

            renderNotifications(result.data);
        } catch (error) {
            notificationList.innerHTML = `<div class="notification-empty">${escapeHTML(error.message)}</div>`;
            if (notificationSummary) notificationSummary.textContent = 'Could not load alerts';
            console.error('Notification loading error:', error);
        } finally {
            if (refreshButton) refreshButton.disabled = false;
        }
    }

    function setPanelOpen(open) {
        notificationPanel.hidden = !open;
        alertButton.setAttribute('aria-expanded', String(open));
        if (open) loadNotifications();
    }

    alertButton.addEventListener('click', event => {
        event.stopPropagation();
        setPanelOpen(notificationPanel.hidden);
    });

    if (refreshButton) {
        refreshButton.addEventListener('click', event => {
            event.stopPropagation();
            loadNotifications();
        });
    }

    notificationList.addEventListener('click', async event => {
        const button = event.target.closest('[data-notification-id]');
        if (!button) return;
        button.disabled = true;
        button.textContent = 'Updating...';
        try {
            const response = await fetch('api/notifications.php', {
                method: 'PUT',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ notification_id: Number(button.dataset.notificationId) })
            });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || 'Unable to mark notification as read.');
            await loadNotifications();
        } catch (error) {
            button.disabled = false;
            button.textContent = 'Mark as read';
            window.alert(error.message);
        }
    });

    if (markAllButton) {
        markAllButton.addEventListener('click', async event => {
            event.stopPropagation();
            markAllButton.disabled = true;
            markAllButton.textContent = 'Updating...';
            try {
                const response = await fetch('api/notifications.php', {
                    method: 'PUT',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ mark_all: true })
                });
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.message || 'Unable to mark notifications as read.');
                await loadNotifications();
            } catch (error) {
                window.alert(error.message);
            } finally {
                markAllButton.textContent = 'Mark all as read';
                markAllButton.disabled = false;
            }
        });
    }

    document.addEventListener('click', event => {
        if (!notificationPanel.hidden && !event.target.closest('.notification-wrap')) {
            setPanelOpen(false);
        }
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !notificationPanel.hidden) setPanelOpen(false);
    });

    // Load the unread count on page load; refresh it periodically while the page is open.
    loadNotifications();
    window.setInterval(() => {
        if (notificationPanel.hidden) loadNotifications();
    }, 30000);
})();


/* ESP32 live status and pump control */
(function () {
    const badge = document.getElementById('deviceOnlineBadge');
    const levelEl = document.getElementById('deviceLevel');
    const distanceEl = document.getElementById('deviceDistance');
    const pumpEl = document.getElementById('devicePump');
    const modeEl = document.getElementById('deviceMode');
    const alertEl = document.getElementById('deviceAlert');
    const statusEl = document.getElementById('pumpCommandStatus');
    const tankSelect = document.getElementById('deviceTank');
    const buttons = [...document.querySelectorAll('[data-pump-action]')];

    if (!badge || !buttons.length) return;

    let isOnline = false;
    let sending = false;
    let pendingCommandId = null;

    function faultMessage(fault) {
        if (Number(fault) === 1) return 'Ultrasonic sensor fault: the pump is locked off until readings recover.';
        if (Number(fault) === 2) return 'Pump safety timeout reached (5 minutes): switch mode or send a command to reset.';
        return '';
    }

    function renderStatus(data) {
        isOnline = Boolean(data.online);
        badge.textContent = isOnline ? 'Online' : 'Offline';
        badge.classList.toggle('status-normal', isOnline);
        badge.classList.toggle('status-waiting', !isOnline);

        levelEl.textContent = isOnline ? data.level + '%' : '--';
        distanceEl.textContent = isOnline ? data.distance_cm + ' cm' : '--';
        pumpEl.textContent = isOnline ? (data.pump ? 'Running' : 'Off') : '--';
        modeEl.textContent = isOnline ? String(data.mode || 'auto').toUpperCase() : '--';

        const warning = isOnline ? faultMessage(data.fault) : '';
        alertEl.hidden = !warning;
        alertEl.textContent = warning;

        // While online the Turn off button always stays clickable for pump safety.
        buttons.forEach(btn => {
            btn.disabled = !isOnline || sending;
        });

        buttons.forEach(btn => {
            const action = btn.dataset.pumpAction;
            const active = isOnline && (action === 'auto' && data.mode === 'auto'
                || action === 'on' && data.mode === 'on'
                || action === 'off' && data.mode === 'off');
            btn.classList.toggle('active', active);
        });

        if (!isOnline) {
            statusEl.textContent = data.seconds_ago === null
                ? 'No data received from the ESP32 yet.'
                : 'Last signal ' + data.seconds_ago + 's ago. Start the ESP32 to send commands.';
        } else if (data.command) {
            const cmd = data.command;
            if (cmd.status === 'pending') {
                statusEl.textContent = 'Command #' + cmd.id + ' (' + cmd.action + ') waiting for the ESP32...';
            } else if (pendingCommandId && Number(cmd.id) === pendingCommandId) {
                statusEl.textContent = 'Command #' + cmd.id + ' (' + cmd.action + ') ' + cmd.status + '.';
            }
        }
    }

    async function loadDeviceTanks() {
        if (!tankSelect) return;
        try {
            const response = await fetch('api/tanks.php', { credentials: 'same-origin', cache: 'no-store' });
            const result = await response.json();
            if (!response.ok || !result.success) return;
            const tanks = (result.data || []).filter(tank => tank.device_key);
            tankSelect.innerHTML = '<option value="">Latest connected device</option>' +
                tanks.map(tank => `
                    <option value="${Number(tank.id)}">
                        ${escapeHTML(tank.tank_name)} (${escapeHTML(tank.device_name || tank.device_key)})
                    </option>
                `).join('');
        } catch (error) {
            console.error('Device tank loading error:', error);
        }
    }

    async function refreshDeviceStatus() {
        try {
            const tankId = tankSelect?.value;
            const url = tankId ? `api/status.php?tank_id=${encodeURIComponent(tankId)}` : 'api/status.php';
            const response = await fetch(url, { credentials: 'same-origin', cache: 'no-store' });
            const data = await response.json();
            if (!response.ok || !data.ok) throw new Error(data.error || 'Status unavailable');
            renderStatus(data);
        } catch (error) {
            badge.textContent = 'Offline';
            badge.classList.remove('status-normal');
            badge.classList.add('status-waiting');
            buttons.forEach(btn => { btn.disabled = true; });
        }
    }

    window.refreshDeviceStatus = refreshDeviceStatus;

    buttons.forEach(btn => {
        btn.addEventListener('click', async () => {
            if (sending) return;
            const action = btn.dataset.pumpAction;
            sending = true;
            buttons.forEach(b => { b.disabled = true; });
            statusEl.textContent = 'Sending ' + action + ' command...';

            try {
                const payload = { action };
                if (tankSelect?.value) payload.tank_id = Number(tankSelect.value);
                const response = await fetch('api/command.php', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await response.json();
                if (!response.ok || !data.ok) throw new Error(data.error || 'Command failed');
                pendingCommandId = data.id;
                statusEl.textContent = 'Command #' + data.id + ' (' + action + ') queued.';
                await refreshDeviceStatus();
            } catch (error) {
                statusEl.textContent = error.message || 'Could not send command.';
            } finally {
                sending = false;
                buttons.forEach(b => { b.disabled = !isOnline; });
            }
        });
    });

    tankSelect?.addEventListener('change', refreshDeviceStatus);
    loadDeviceTanks().finally(refreshDeviceStatus);
    setInterval(refreshDeviceStatus, 3000);
})();
