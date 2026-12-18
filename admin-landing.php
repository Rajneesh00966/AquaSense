
<!-- USER TANK ASSIGNMENT MODAL -->
<div class="tank-modal" id="assignmentModal">
    <div class="tank-modal-content">

        <div class="modal-header">
            <h2>Assign Tank to User</h2>
            <button type="button" id="closeAssignmentModal">&times;</button>
        </div>

        <form id="assignmentForm">

            <div class="form-group">
                <label>Select Tank</label>
                <select id="assignmentTank" required>
                    <option value="">Choose a tank</option>
                </select>
            </div>

            <div class="form-group">
                <label>Select User</label>
                <select id="assignmentUser" required>
                    <option value="">Choose a user</option>
                </select>
            </div>

            <div class="modal-actions">
                <button type="button" id="cancelAssignmentBtn">
                    Cancel
                </button>

                <button type="submit" id="saveAssignmentBtn">
                    Assign Tank
                </button>
            </div>

        </form>

        <hr>

        <h3>Current Assignments</h3>
        <div id="assignmentList">
            Loading assignments...
        </div>

    </div>
</div>

<?php
session_start();

if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    header('Location: login.html');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>AquaSense - Admin Console</title>

<!-- Fonts: Manrope for headings/numbers, Inter for body text -->
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Manrope:wght@700;800&display=swap" rel="stylesheet">

<link rel="stylesheet" href="admin-landing.css">
</head>

<body>

<!-- HEADER: logo, menu, logout button, alerts -->
<header>
  <div class="logo">
    <svg width="16" height="18" viewBox="0 0 16 18"><path d="M8 0C8 0 0 8 0 12a8 8 0 0016 0C16 8 8 0 8 0z" fill="#fff"/></svg>
  </div>
  <div class="brand"><b>AquaSense</b><span>Admin Console</span></div>
  <nav>
    <a class="active" href="#">Live Tanks</a>
    <a href="#">Water Quality</a>
    <a href="#">Reports</a>
    <a href="#">Users</a>
  </nav>
  <div class="spacer"></div>
  <!-- Log out clears the saved session and returns to the login page -->
  <button class="pill" id="admin-pill" type="button" title="Log out">Logout</button>
  <button class="pill white">Alerts (3)</button>
</header>

<!-- TOP STATS: volume, alerts, quality, leaks -->
<section class="stats">
  <article class="card stat volume">
    <div>
      <div class="label">Total volume</div>
      <div class="big">45,360 L</div>
      <div class="sub">of 85,000 L capacity<br>6 tanks, 2 sites</div>
    </div>
    <div class="donut"><span>53%</span></div>
  </article>

  <article class="card stat">
    <div class="label">Active alerts</div>
    <div class="big">2</div>
    <span class="badge critical">1 critical</span>
  </article>

  <article class="card stat">
    <div class="label">Water quality</div>
    <div class="big">Good</div>
    <div class="sub">pH 7.2, 1.4 NTU, 24 °C</div>
  </article>

  <article class="card stat">
    <div class="label">Leak watch</div>
    <div class="big">1 suspect</div>
    <div class="sub">Main Sump, night flow</div>
  </article>
</section>

<section class="main">

  <!-- LEFT: tanks + team -->
  <div>
    <div class="section-head">
      <h2>Live tanks</h2>
      <div>
        <button class="btn">Export CSV</button>
        <button class="btn primary" id="addTankBtn">Add Tank</button>
        <button class="btn" id="assignTankBtn">Assign Tank</button>
      </div>
    </div>

    <!-- Tank cards (filled in by JavaScript below) -->
    <div class="tank-grid" id="tanks"></div>

    <!-- Team members -->
    <div class="card team">
      <b>Team</b>
      <div class="member"><i></i>Asha, Admin</div>
      <div class="member"><i></i>Priya, User</div>
      <div class="member"><i></i>Dev, User</div>
      <button class="btn">Invite user</button>
    </div>
  </div>

<section class="dashboard-section">
    <h2>Water Level Simulation</h2>
    <p>Generate sample readings to test the AquaSense monitoring system.</p>

    <form id="simulationForm">
        <div class="form-group">
            <label for="simulationTank">Select Tank</label>
            <select id="simulationTank" required>
                <option value="">Choose a tank</option>
            </select>
        </div>

        <div class="form-group">
            <label for="simulationLevel">Water Level (%)</label>
            <input
                type="number"
                id="simulationLevel"
                min="0"
                max="100"
                step="1"
                value="75"
                required
            >
        </div>

        <button type="submit" class="btn primary">
            Save Water Reading
        </button>
    </form>

    <p id="simulationMessage"></p>
</section>

<section class="dashboard-section">
    <h2>Latest Water Readings</h2>
    <div id="waterReadings">
        Loading readings...
    </div>
</section>

  <!-- RIGHT: insight, thresholds, notifications -->
  <aside>
    <!-- AI suggestion with a refill action -->
    <div class="card panel">
      <h3>AI insight</h3>
      <div class="insight">South Cistern may reach 15% in about 2 days at current use. Schedule a refill.</div>
      <button class="btn primary full">Schedule refill</button>
    </div>

    <!-- Alert levels (low and full) -->
    <div class="card panel">
      <h3>Thresholds</h3>
      <div class="threshold"><span>Low alert</span><b>25%</b></div>
      <div class="bar"><i style="width:25%"></i></div>
      <div class="threshold" style="margin-top:16px"><span>Full alert</span><b>90%</b></div>
      <div class="bar"><i style="width:90%"></i></div>
    </div>

    <!-- Recent notifications -->
    <div class="card panel">
      <h3>Notifications</h3>
      <div class="note red">Main Sump dropped to 8%.</div>
      <div class="note yellow">South Cistern is at 22%.</div>
    </div>
  </aside>
</section>


<!-- ADD TANK MODAL -->
<div class="tank-modal" id="tankModal">

    <div class="tank-modal-content">

        <div class="modal-header">
            <h2 id="tankModalTitle">Add New Tank</h2>
            <button type="button" id="closeTankModal">&times;</button>
        </div>

        <form id="addTankForm">

            <div class="form-group">
                <label>Tank Code</label>
                <input type="text" name="tank_code"
                    placeholder="Example: TANK-001" required>
            </div>

            <div class="form-group">
                <label>Tank Name</label>
                <input type="text" name="tank_name"
                    placeholder="Example: North Rooftop" required>
            </div>

            <div class="form-group">
                <label>Capacity (Liters)</label>
                <input type="number" name="capacity_liters"
                    placeholder="Example: 15000"
                    min="1" step="0.01" required>
            </div>

            <div class="form-group">
                <label>Location</label>
                <input type="text" name="location"
                    placeholder="Example: Building A, Rooftop" required>
            </div>

            <div class="form-group">
                <label>Description (Optional)</label>
                <textarea name="description"
                    placeholder="Enter tank description"></textarea>
            </div>

            <div class="modal-actions">
                <button type="button" id="cancelTankBtn">Cancel</button>
                <button type="submit" id="saveTankBtn">Save Tank</button>
            </div>

        </form>

    </div>
</div>


<script src="admin-landing.js"></script>
</body>
</html>