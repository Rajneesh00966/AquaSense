<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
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
<link rel="stylesheet" href="admin-landing.css">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar" id="adminSidebar">
        <div class="sidebar-brand">
            <div class="logo" aria-hidden="true"><svg width="16" height="18" viewBox="0 0 16 18"><path d="M8 0C8 0 0 8 0 12a8 8 0 0016 0C16 8 8 0 8 0z" fill="#fff"/></svg></div>
            <div class="brand"><b>AquaSense</b><span>Admin Console</span></div>
            <button class="sidebar-close" id="sidebarCloseBtn" type="button" aria-label="Close sidebar" title="Close sidebar">&times;</button>
        </div>
        <p class="sidebar-label">WORKSPACE</p>
        <nav class="sidebar-nav" aria-label="Admin navigation">
            <a class="nav-link active" href="#dashboardView" data-section="dashboardView"><span class="nav-icon">⌂</span>Dashboard</a>
            <a class="nav-link" href="#tanksView" data-section="tanksView"><span class="nav-icon">▤</span>Tank Management</a>
            <a class="nav-link" href="#assignmentsView" data-section="assignmentsView"><span class="nav-icon">⇄</span>Tank Assignments</a>
            <a class="nav-link" href="#monitoringView" data-section="monitoringView"><span class="nav-icon">◉</span>Live Monitoring</a>
            <a class="nav-link" href="#simulationView" data-section="simulationView"><span class="nav-icon">⌁</span>Water Simulation</a>
            <a class="nav-link" href="#reportsSection" data-section="reportsSection"><span class="nav-icon">▥</span>Reports &amp; Analytics</a>
            <a class="nav-link" href="#teamView" data-section="teamView"><span class="nav-icon">♧</span>Team Management</a>
        </nav>
        <div class="sidebar-bottom">
            <div class="sidebar-status"><span></span>System dashboard</div>
            <button class="logout-button" id="admin-pill" type="button"><span>↪</span>Logout</button>
        </div>
    </aside>

    <div class="workspace">
        <header class="topbar">
            <div class="topbar-heading">
                <button class="mobile-menu" id="mobileMenuBtn" type="button" aria-label="Toggle navigation" aria-expanded="true" title="Toggle sidebar">☰</button>
                <div><p>ADMIN WORKSPACE</p><h1 id="pageTitle">Dashboard</h1></div>
            </div>
            <div class="topbar-actions">
                <div class="alert-wrap">
                    <button class="alert-button" id="alertButton" type="button" aria-expanded="false" aria-controls="notificationPanel">
                        <span class="alert-bell" aria-hidden="true">🔔</span><span>Alert</span>
                        <span class="alert-count" id="unreadAlertCount" hidden>0</span>
                    </button>
                    <div class="notification-panel" id="notificationPanel" hidden>
                        <div class="notification-header">
                            <div><h2>Notifications</h2><p id="notificationSummary">Loading alerts...</p></div>
                            <button type="button" id="refreshNotificationsBtn" title="Refresh notifications" aria-label="Refresh notifications">↻</button>
                        </div>
                        <div class="notification-list" id="notificationList"><p class="notification-empty">Loading notifications...</p></div>
                        <p class="notification-footnote">Admin alerts are view-only.</p>
                    </div>
                </div>
            </div>
        </header>

        <main class="content-area">
            <section class="page-section active" id="dashboardView">
                <div class="page-intro"><p>Overview of your water monitoring system.</p></div>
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
                <div class="dashboard-overview-grid">
                    <div class="card overview-card"><h2>System Overview</h2><p>Use the sidebar to manage tanks, assignments, live readings, simulations and reports.</p></div>
                    <div class="overview-side-panels"><!-- AI suggestion with a refill action -->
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
    </div></div>
                </div>
            </section>

            <section class="page-section" id="tanksView">
                <div class="page-intro"><h2>Tank Management</h2><p>Register, update and manage your water tanks.</p></div>
                <div class="section-head">
      <h2>Live tanks</h2>
      <div>
        <button class="btn">Export CSV</button>
        <button class="btn primary" id="addTankBtn">Add Tank</button>
      </div>
    </div>

    <!-- Tank cards (filled in by JavaScript below) -->
    <div class="tank-grid" id="tanks"></div>
            </section>

            <section class="page-section" id="assignmentsView">
                <div class="page-intro"><h2>Tank Assignments</h2><p>Assign registered tanks to user accounts and review current assignments.</p></div>
                <div class="card action-card"><div><h3>Manage tank access</h3><p>Choose which user can monitor each tank.</p></div><button class="btn primary" id="assignTankBtn" type="button">Manage Assignments</button></div>
                <div class="card assignment-info-card"><h3>How assignments work</h3><p>Open Manage Assignments to create or remove a tank-to-user assignment. Existing assignments are listed in the assignment window.</p></div>
            </section>

            <section class="page-section" id="monitoringView">
                <div class="page-intro"><h2>Live Monitoring</h2><p>Review the latest water-level readings received from your tanks.</p></div>
                <section class="dashboard-section">
    <h2>Latest Water Readings</h2>
    <div id="waterReadings">
        Loading readings...
    </div>
</section>
            </section>

            <section class="page-section" id="simulationView">
                <div class="page-intro"><h2>Water Level Simulation</h2><p>Generate sample readings to test the AquaSense monitoring system.</p></div>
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
            </section>

            <section class="page-section" id="reportsSection"><!-- WATER MONITORING REPORTS -->
<div class="dashboard-section">

    <h2>Water Monitoring Reports</h2>
    <p>Analyze historical water-level readings from your tanks.</p>

    <!-- Report Filters -->
    <div class="report-filters">

        <div class="form-group">
            <label for="reportTank">Select Tank</label>
            <select id="reportTank">
                <option value="">All Tanks</option>
            </select>
        </div>

        <div class="form-group">
            <label for="reportStartDate">Start Date</label>
            <input type="date" id="reportStartDate">
        </div>

        <div class="form-group">
            <label for="reportEndDate">End Date</label>
            <input type="date" id="reportEndDate">
        </div>

        <button type="button" class="btn primary" id="generateReportBtn">
            Generate Report
        </button>

    </div>

    <p id="reportMessage"></p>

    <!-- Summary Cards -->
    <div class="report-summary">

        <div class="report-card">
            <h3>Total Readings</h3>
            <p id="totalReadings">0</p>
        </div>

        <div class="report-card">
            <h3>Average Water Level</h3>
            <p id="averageLevel">0%</p>
        </div>

        <div class="report-card">
            <h3>Highest Level</h3>
            <p id="highestLevel">0%</p>
        </div>

        <div class="report-card">
            <h3>Lowest Level</h3>
            <p id="lowestLevel">0%</p>
        </div>

        <div class="report-card">
            <h3>Average Volume</h3>
            <p id="averageVolume">0 L</p>
        </div>

    </div>

    <!-- Water Level Chart -->
    <div class="report-chart-container">
        <h3>Water Level History</h3>
        <canvas id="waterLevelChart"></canvas>
    </div>

    <!-- Reading History -->
    <div class="report-history">
        <h3>Reading History</h3>

        <div class="report-table-wrapper">
            <table class="report-table">

                <thead>
                    <tr>
                        <th>Tank</th>
                        <th>Water Level</th>
                        <th>Volume</th>
                        <th>Source</th>
                        <th>Date & Time</th>
                    </tr>
                </thead>

                <tbody id="reportTableBody">
                    <tr>
                        <td colspan="5">Generate a report to view readings.</td>
                    </tr>
                </tbody>

            </table>
        </div>
    </div>

</div></section>

            <section class="page-section" id="teamView">
                <div class="page-intro"><h2>Team Management</h2><p>View the team area for your AquaSense dashboard.</p></div>
                <!-- Team members -->
    <div class="card team">
      <b>Team</b>
      <div class="member"><i></i>Asha, Admin</div>
      <div class="member"><i></i>Priya, User</div>
      <div class="member"><i></i>Dev, User</div>
      <button class="btn">Invite user</button>
    </div>
            </section>
        </main>
    </div>
</div>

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
                <button type="button" id="cancelAssignmentBtn">Cancel</button>
                <button type="submit" id="saveAssignmentBtn">Assign Tank</button>
            </div>

        </form>

        <hr>

        <h3>Current Assignments</h3>
        <div id="assignmentList">Loading assignments...</div>

    </div>
</div>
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
<script src="assets/js/chart.umd.min.js"></script>
<script src="admin-landing.js"></script>
</body>
</html>
