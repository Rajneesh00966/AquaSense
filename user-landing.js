/* ACCESS CONTROL: only a user returned by api/login.php may see this page */
if (!sessionStorage.getItem("aquasense-user")) {
  window.location.replace("login.html");
} else {

  const signedInName = sessionStorage.getItem("aquasense-name");

  if (signedInName) {
    document.getElementById("user-greeting").textContent = "Good afternoon, " + signedInName;
  }

/* LOG OUT */

  document.getElementById("user-pill").addEventListener("click", function () {
    sessionStorage.removeItem("aquasense-user");
    sessionStorage.removeItem("aquasense-admin");
    sessionStorage.removeItem("aquasense-name");
    window.location.href = "login.html";
  });

/* TANK DATA */

const tanks = [
  {
    name: 'North Rooftop',
    pct: 50,
    current: 7500,
    capacity: 15000,
    level: 'Medium'
  },
  {
    name: 'East Reserve',
    pct: 74,
    current: 8880,
    capacity: 12000,
    level: 'Medium'
  },
  {
    name: 'Main Sump',
    pct: 8,
    current: 800,
    capacity: 10000,
    level: 'Critical'
  }
];

/* RENDER TANKS */

const tanksContainer = document.getElementById('tanks');

tanksContainer.innerHTML = tanks.map(t => `
  <article class="card tank-card">

    <div class="tank" aria-label="${t.pct}% full">
      <div class="water" style="--level:${t.pct}%"></div>
    </div>

    <div class="tank-info">

      <div class="tank-top">
        <h3>${t.name}</h3>
        <span class="badge ${t.level.toLowerCase()}">
          ${t.level}
        </span>
      </div>

      <div class="pct">${t.pct}%</div>

      <div class="vol">
        ${t.current.toLocaleString()} /
        ${t.capacity.toLocaleString()} L
      </div>

      ${
        t.level === 'Critical'
        ? '<button class="btn primary" data-action="refill">Request refill</button>'
        : '<button class="btn" data-action="details">View details</button>'
      }

    </div>

  </article>
`).join('');

/* LIVE CLOCK */

const clock = document.getElementById('clock');

function updateClock() {
  clock.textContent = new Date().toLocaleTimeString('en-GB');
}

updateClock();
setInterval(updateClock, 1000);

/* BUTTON INTERACTIONS */

tanksContainer.addEventListener('click', event => {
  const button = event.target.closest('button');

  if (!button) return;

  const card = button.closest('.tank-card');
  const tankName = card.querySelector('h3').textContent;

  if (button.dataset.action === 'refill') {
    alert(`Refill request initiated for ${tankName}. Connect this button to your refill request API.`);
  } else {
    alert(`Tank details for ${tankName}. Connect this button to your tank details view.`);
  }
});

document.getElementById('savingTips').addEventListener('click', () => {
  alert('Saving tip: Check for leaks, avoid unnecessary water usage, and monitor tank levels regularly.');
});

document.getElementById('reportIssue').addEventListener('click', () => {
  const issue = prompt('Describe the leak or issue:');

  if (issue && issue.trim()) {
    alert('Issue recorded locally. Connect this action to your backend to submit reports.');
  }
});

}

/* =====================================
   AQUASENSE USER TANK MANAGEMENT
===================================== */


const userTanksContainer = document.getElementById("tanks");

function escapeUserHTML(value) {
    return String(value ?? "").replace(/[&<>"']/g, character => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#039;"
    })[character]);
}

async function loadUserTanks() {
    try {
        const response = await fetch("api/readings.php", {
            credentials: "same-origin"
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || "Unable to load tank readings.");
        }

        renderUserTanks(result.data);

    } catch (error) {
        userTanksContainer.innerHTML =
            `<p>${escapeUserHTML(error.message)}</p>`;
    }
}

function renderUserTanks(tanks) {
    if (!tanks || tanks.length === 0) {
        userTanksContainer.innerHTML =
            "<p>No tanks have been assigned to your account yet.</p>";
        return;
    }

    userTanksContainer.innerHTML = tanks.map(tank => {
        const hasReading = tank.water_level_percent !== null;

        const level = hasReading
            ? Math.min(100, Math.max(0, Number(tank.water_level_percent)))
            : 0;

        const volume = hasReading
            ? Number(tank.water_volume_liters)
            : null;

        let status = "Waiting for Reading";
        let statusClass = "status-waiting";

        if (hasReading) {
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
                <div class="tank-card-header">
                    <div>
                        <h3>${escapeUserHTML(tank.tank_name)}</h3>
                        <p>${escapeUserHTML(tank.tank_code)}</p>
                    </div>

                    <span class="water-status ${statusClass}">
                        ${status}
                    </span>
                </div>

                <div class="user-water-level">
                    ${hasReading ? level.toFixed(1) + "%" : "--%"}
                </div>

                <div class="user-water-progress">
                    <div
                        class="user-water-progress-fill"
                        style="width: ${level}%"
                    ></div>
                </div>

                <div class="tank-details">
                    <p>
                        <strong>Water Volume:</strong>
                        ${volume === null ? "--" : volume.toLocaleString() + " L"}
                    </p>

                    <p>
                        <strong>Tank Capacity:</strong>
                        ${Number(tank.capacity_liters).toLocaleString()} L
                    </p>

                    <p>
                        <strong>Location:</strong>
                        ${escapeUserHTML(tank.location)}
                    </p>

                    <p>
                        <strong>Last Updated:</strong>
                        ${tank.recorded_at
                            ? escapeUserHTML(tank.recorded_at)
                            : "No reading available"}
                    </p>
                </div>
            </article>
        `;
    }).join("");
}

// Load readings when the page opens
loadUserTanks();
setInterval(loadUserTanks, 10000);


const notificationList = document.getElementById("notificationList");
const notificationSummary = document.getElementById("notificationSummary");

async function loadNotifications() {
    if (!notificationList) return;

    try {
        const response = await fetch("api/notifications.php", {
            credentials: "same-origin"
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || "Unable to load notifications.");
        }

        renderNotifications(result.data);

    } catch (error) {
        notificationList.textContent = error.message;
    }
}

function renderNotifications(notifications) {
    const unreadCount = notifications.filter(
        notification => Number(notification.is_read) === 0
    ).length;

    if (notificationSummary) {
        notificationSummary.textContent =
            `${unreadCount} unread notification(s)`;
    }

    if (notifications.length === 0) {
        notificationList.innerHTML =
            '<div class="notification-empty">You have no notifications.</div>';
        return;
    }

    notificationList.innerHTML = notifications.map(notification => {
        const isUnread = Number(notification.is_read) === 0;

        return `
            <article class="notification-card ${isUnread ? "unread" : ""}">
                <h3>${escapeUserHTML(notification.title)}</h3>

                <p>${escapeUserHTML(notification.message)}</p>

                <p>
                    <strong>Tank:</strong>
                    ${escapeUserHTML(notification.tank_name)}
                </p>

                <p>
                    <strong>Date:</strong>
                    ${escapeUserHTML(notification.created_at)}
                </p>

                <p>${isUnread ? "Unread" : "Read"}</p>

                ${isUnread ? `
                    <button
                        type="button"
                        onclick="markNotificationRead(${Number(notification.id)})"
                    >
                        Mark as Read
                    </button>
                ` : ""}
            </article>
        `;
    }).join("");
}

async function markNotificationRead(notificationId) {
    try {
        const response = await fetch("api/notifications.php", {
            method: "PUT",
            credentials: "same-origin",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify({
                notification_id: notificationId
            })
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || "Unable to update notification.");
        }

        await loadNotifications();

    } catch (error) {
        alert(error.message);
    }
}

// Initial loading
loadNotifications();

// Refresh notifications every 10 seconds
setInterval(loadNotifications, 10000);
