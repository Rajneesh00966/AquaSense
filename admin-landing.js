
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

    const logoutButton = document.getElementById("admin-pill");

    if (logoutButton) {
        logoutButton.addEventListener("click", function () {
            sessionStorage.removeItem("aquasense-admin");
            sessionStorage.removeItem("aquasense-user");
            sessionStorage.removeItem("aquasense-name");

            window.location.href = "login.html";
        });
    }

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
            <p>Unable to load tanks. Please refresh the page.</p>
        `;

    }

}


// Render tank cards

function renderTanks(tanks) {
  tankRecords = tanks;

    if (!tanks || tanks.length === 0) {

        tanksContainer.innerHTML = `
            <p>No tanks registered yet. Click Add Tank to create one.</p>
        `;

        return;
    }

    tanksContainer.innerHTML = tanks.map(tank => `

        <article class="card tank-card">

            <div class="tank">
                <div class="water" style="--level:0%"></div>
            </div>

            <div class="tank-info">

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
                        Remove
                    </button>

                </div>

            </div>

        </article>

    `).join("");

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

closeAssignmentBtn.addEventListener("click", closeAssignmentModal);

cancelAssignmentBtn.addEventListener("click", closeAssignmentModal);


// Save assignment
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
            waterReadings.innerHTML = "<p>No tanks available.</p>";
            return;
        }

        waterReadings.innerHTML = result.data.map(tank => {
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
            `;
        }).join("");

    } catch (error) {
        waterReadings.innerHTML =
            `<p>${escapeHTML(error.message)}</p>`;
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
