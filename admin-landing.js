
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

<<<<<<< HEAD
    function logOut() {
        sessionStorage.removeItem("aquasense-admin");
        sessionStorage.removeItem("aquasense-user");
        sessionStorage.removeItem("aquasense-name");

        window.location.href = "login.html";
    }

    document.getElementById("admin-pill")?.addEventListener("click", logOut);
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
=======
    const logoutButton = document.getElementById("admin-pill");

    if (logoutButton) {
        logoutButton.addEventListener("click", function () {
            sessionStorage.removeItem("aquasense-admin");
            sessionStorage.removeItem("aquasense-user");
            sessionStorage.removeItem("aquasense-name");

            window.location.href = "login.html";
        });
    }

>>>>>>> b257b91743b68cd41a6a1d92b16edc322520f8d3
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

<<<<<<< HEAD
// Format liters for tank cards
function formatLiters(value) {

    const amount = Number(value);

    if (!Number.isFinite(amount)) return "0 L";

    return amount.toLocaleString(undefined, { maximumFractionDigits: 1 }) + " L";

}

=======
>>>>>>> b257b91743b68cd41a6a1d92b16edc322520f8d3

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
<<<<<<< HEAD
            <p class="loading-message error-message">Unable to load tanks. Please refresh the page.</p>
=======
            <p>Unable to load tanks. Please refresh the page.</p>
>>>>>>> b257b91743b68cd41a6a1d92b16edc322520f8d3
        `;

    }

}


// Render tank cards

function renderTanks(tanks) {
  tankRecords = tanks;

    if (!tanks || tanks.length === 0) {

        tanksContainer.innerHTML = `
<<<<<<< HEAD
            <p class="loading-message">No tanks registered yet. Click Add Tank to create one.</p>
=======
            <p>No tanks registered yet. Click Add Tank to create one.</p>
>>>>>>> b257b91743b68cd41a6a1d92b16edc322520f8d3
        `;

        return;
    }

<<<<<<< HEAD
    tanksContainer.innerHTML = tanks.map(tank => {

        const active = Number(tank.is_active) === 1;

        return `
        <article class="card tank-card">

            <div class="tank-visual" aria-hidden="true">
                <div class="tank">
                    <div class="water" style="--level:${active ? 100 : 0}%"></div>
                </div>
=======
    tanksContainer.innerHTML = tanks.map(tank => `

        <article class="card tank-card">

            <div class="tank">
                <div class="water" style="--level:0%"></div>
>>>>>>> b257b91743b68cd41a6a1d92b16edc322520f8d3
            </div>

            <div class="tank-info">

<<<<<<< HEAD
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
                    <p><strong>Location:</strong> ${escapeHTML(tank.location || "Not specified")}</p>
                    <p><strong>Description:</strong> ${escapeHTML(tank.description || "No description")}</p>
                </div>

                <div class="tank-actions">

                    <button type="button" class="btn" onclick="editTank(${Number(tank.id)})">
                        Edit
                    </button>

                    <button type="button" class="btn danger" onclick="deleteTank(${Number(tank.id)})">
=======
                <div class="tank-top">
                    <small>${escapeHTML(tank.tank_code)}</small>

                    <span class="badge">
                        ${Number(tank.is_active) === 1 ? "Active" : "Inactive"}
                    </span>
                </div>

                <h3>${escapeHTML(tank.tank_name)}</h3>

                <div class="pct">--%</div>

                <div class="vol">
                    Capacity: ${Number(tank.capacity_liters).toLocaleString()} L
                </div>

                <p>${escapeHTML(tank.location)}</p>

                <div class="actions">

                    <button class="btn" onclick="editTank(${Number(tank.id)})">
                        Edit
                    </button>

                    <button class="btn danger" onclick="deleteTank(${Number(tank.id)})">
>>>>>>> b257b91743b68cd41a6a1d92b16edc322520f8d3
                        Remove
                    </button>

                </div>

            </div>

        </article>
<<<<<<< HEAD
    `;

    }).join("");
=======

    `).join("");
>>>>>>> b257b91743b68cd41a6a1d92b16edc322520f8d3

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
    form.elements["capacity_liters"].value = tank.capacity_liters;
    form.elements["location"].value = tank.location;
    form.elements["description"].value = tank.description || "";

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
        capacity_liters: formData.get("capacity_liters"),
        location: formData.get("location"),
        description: formData.get("description")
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

// Load latest readings
async function loadWaterReadings() {
    try {
        const response = await fetch("api/readings.php", {
            credentials: "same-origin"
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || "Could not load readings.");
        }

        if (!result.data.length) {
<<<<<<< HEAD
            waterReadings.innerHTML = '<p class="loading-message">No tanks available.</p>';
=======
            waterReadings.innerHTML = "<p>No tanks available.</p>";
>>>>>>> b257b91743b68cd41a6a1d92b16edc322520f8d3
            return;
        }

        waterReadings.innerHTML = result.data.map(tank => {
<<<<<<< HEAD
            const level = tank.water_level_percent === null || tank.water_level_percent === undefined
                ? null
                : Number(tank.water_level_percent);

            const volume = tank.water_volume_liters === null || tank.water_volume_liters === undefined
                ? null
                : Number(tank.water_volume_liters);

            const levelPercent = level === null ? 0 : Math.min(100, Math.max(0, level));

            let status = "Waiting for Reading";
            let statusClass = "status-waiting";

            if (level !== null) {
                if (level <= 20) {
                    status = "Low Water";
                    statusClass = "status-low";
                } else if (level >= 90) {
                    status = "Tank Almost Full";
                    statusClass = "status-full";
                } else {
                    status = "Normal";
                    statusClass = "status-normal";
                }
            }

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
                                ${tank.recorded_at
                                    ? escapeHTML(tank.recorded_at)
                                    : "No reading yet"}
                            </p>
                        </div>
                    </div>
                </article>
=======
            const level = tank.water_level_percent === null
                ? null
                : Number(tank.water_level_percent);

            const volume = tank.water_volume_liters === null
                ? null
                : Number(tank.water_volume_liters);

            let status = "No Reading Yet";

            if (level !== null) {
                if (level <= 20) status = "Low Water";
                else if (level >= 90) status = "Tank Almost Full";
                else status = "Normal";
            }

            return `
                <div class="reading-card">
                    <h3>${escapeHTML(tank.tank_name)}</h3>
                    <p>${escapeHTML(tank.tank_code)}</p>

                    <div class="reading-level">
                        ${level === null ? "--" : level + "%"}
                    </div>

                    <p>
                        Water Volume:
                        ${volume === null ? "--" : volume.toLocaleString() + " L"}
                    </p>

                    <p>Status: <strong>${status}</strong></p>

                    <p>
                        Last Updated:
                        ${tank.recorded_at
                            ? escapeHTML(tank.recorded_at)
                            : "No reading yet"}
                    </p>
                </div>
>>>>>>> b257b91743b68cd41a6a1d92b16edc322520f8d3
            `;
        }).join("");

    } catch (error) {
        waterReadings.innerHTML =
<<<<<<< HEAD
            `<p class="loading-message error-message">${escapeHTML(error.message)}</p>`;
=======
            `<p>${escapeHTML(error.message)}</p>`;
>>>>>>> b257b91743b68cd41a6a1d92b16edc322520f8d3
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

// Initial loading
loadSimulationTanks();
loadWaterReadings();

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

<<<<<<< HEAD
                borderColor: "#0284c7",
                backgroundColor: "rgba(2, 132, 199, 0.12)",

                borderWidth: 2,
                fill: true,
                tension: 0.28,

                pointRadius: 3,
                pointHoverRadius: 5
=======
                borderColor: "#2196F3",
                backgroundColor: "rgba(33, 150, 243, 0.12)",

                borderWidth: 3,
                fill: true,
                tension: 0.35,

                pointRadius: 4,
                pointHoverRadius: 7
>>>>>>> b257b91743b68cd41a6a1d92b16edc322520f8d3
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

<<<<<<< HEAD
/* SIDEBAR NAVIGATION */
(function () {
    const navLinks = [...document.querySelectorAll('.sidebar-nav .nav-link[data-section]')];
    const pageViews = [...document.querySelectorAll('.page-view[id]')];
    const pageTitle = document.getElementById('pageTitle');
    const appShell = document.getElementById('appShell');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarBackdrop = document.getElementById('sidebarBackdrop');
=======
/* =====================================
   SIDEBAR NAVIGATION
===================================== */
(function () {
    const navLinks = document.querySelectorAll('.nav-link[data-section]');
    const pageSections = document.querySelectorAll('.page-section');
    const pageTitle = document.getElementById('pageTitle');
    const sidebar = document.getElementById('adminSidebar');
    const appShell = document.querySelector('.app-shell');
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');
>>>>>>> b257b91743b68cd41a6a1d92b16edc322520f8d3

    const sectionTitles = {
        dashboardView: 'Dashboard',
        tanksView: 'Tank Management',
        assignmentsView: 'Tank Assignments',
        monitoringView: 'Live Monitoring',
        simulationView: 'Water Simulation',
        reportsSection: 'Reports & Analytics',
        teamView: 'Team Management'
    };

<<<<<<< HEAD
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
=======
    function showSection(sectionId) {
        if (!sectionTitles[sectionId]) return;

        pageSections.forEach(section => {
            section.classList.toggle('active', section.id === sectionId);
        });

        navLinks.forEach(link => {
            const active = link.dataset.section === sectionId;
>>>>>>> b257b91743b68cd41a6a1d92b16edc322520f8d3
            link.classList.toggle('active', active);
            if (active) link.setAttribute('aria-current', 'page');
            else link.removeAttribute('aria-current');
        });

<<<<<<< HEAD
        if (pageTitle) pageTitle.textContent = sectionTitles[target.id];
        if (updateHash && window.location.hash !== '#' + target.id) {
            history.replaceState(null, '', '#' + target.id);
        }
        if (isMobile()) setSidebar(false);
        closeNotifications();
        window.scrollTo({ top: 0, behavior: 'auto' });

        if (target.id === 'reportsSection' && typeof generateWaterReport === 'function') {
=======
        if (pageTitle) pageTitle.textContent = sectionTitles[sectionId];
        if (window.matchMedia('(max-width: 760px)').matches && appShell) {
            appShell.classList.add('sidebar-collapsed');
            if (mobileMenuBtn) mobileMenuBtn.setAttribute('aria-expanded', 'false');
        }

        if (sectionId === 'reportsSection' && typeof generateWaterReport === 'function') {
>>>>>>> b257b91743b68cd41a6a1d92b16edc322520f8d3
            generateWaterReport();
        }
    }

    navLinks.forEach(link => {
        link.addEventListener('click', event => {
            event.preventDefault();
<<<<<<< HEAD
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
=======
            showSection(link.dataset.section);
            history.replaceState(null, '', '#' + link.dataset.section);
        });
    });

    function setSidebarOpen(isOpen) {
        if (!appShell) return;
        appShell.classList.toggle('sidebar-collapsed', !isOpen);
        if (mobileMenuBtn) mobileMenuBtn.setAttribute('aria-expanded', String(isOpen));
    }

    if (mobileMenuBtn && appShell) {
        mobileMenuBtn.addEventListener('click', () => {
            const isCollapsed = appShell.classList.contains('sidebar-collapsed');
            setSidebarOpen(isCollapsed);
        });
    }

    if (sidebarCloseBtn) {
        sidebarCloseBtn.addEventListener('click', () => setSidebarOpen(false));
    }

    // Start expanded on desktop and closed on small screens.
    if (window.matchMedia('(max-width: 760px)').matches) {
        setSidebarOpen(false);
    } else {
        setSidebarOpen(true);
    }

    const initialSection = window.location.hash.replace('#', '');
    if (sectionTitles[initialSection]) showSection(initialSection);
>>>>>>> b257b91743b68cd41a6a1d92b16edc322520f8d3
})();

/* =====================================
   ADMIN ALERT / NOTIFICATION PANEL
   GET is supported for admins by api/notifications.php.
   The current API does not allow admins to mark alerts read.
===================================== */
(function () {
    const alertButton = document.getElementById('alertButton');
    const notificationPanel = document.getElementById('notificationPanel');
    const notificationList = document.getElementById('notificationList');
    const notificationSummary = document.getElementById('notificationSummary');
    const unreadCount = document.getElementById('unreadAlertCount');
    const refreshButton = document.getElementById('refreshNotificationsBtn');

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
<<<<<<< HEAD
            notificationList.innerHTML = '<div class="notification-empty">No notifications yet.</div>';
=======
            notificationList.innerHTML = '<p class="notification-empty">No notifications yet.</p>';
>>>>>>> b257b91743b68cd41a6a1d92b16edc322520f8d3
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
<<<<<<< HEAD
                <article class="notification-card ${isRead ? '' : 'unread'}">
                    <div class="notification-card-top">
                        <h3>${title}</h3>
                        <span class="notification-state">${isRead ? 'Read' : 'Unread'}</span>
=======
                <article class="notification-item">
                    <div class="notification-item-top">
                        <h3>${title}</h3>
                        <span class="notification-status ${isRead ? '' : 'unread'}">${isRead ? 'Read' : 'Unread'}</span>
>>>>>>> b257b91743b68cd41a6a1d92b16edc322520f8d3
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
<<<<<<< HEAD
        notificationList.innerHTML = '<div class="notification-empty">Loading notifications...</div>';
=======
        notificationList.innerHTML = '<p class="notification-empty">Loading notifications...</p>';
>>>>>>> b257b91743b68cd41a6a1d92b16edc322520f8d3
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
<<<<<<< HEAD
            notificationList.innerHTML = `<div class="notification-empty">${escapeHTML(error.message)}</div>`;
=======
            notificationList.innerHTML = `<p class="notification-empty">${escapeHTML(error.message)}</p>`;
>>>>>>> b257b91743b68cd41a6a1d92b16edc322520f8d3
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

    document.addEventListener('click', event => {
<<<<<<< HEAD
        if (!notificationPanel.hidden && !event.target.closest('.notification-wrap')) {
=======
        if (!notificationPanel.hidden && !event.target.closest('.alert-wrap')) {
>>>>>>> b257b91743b68cd41a6a1d92b16edc322520f8d3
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
