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
<<<<<<< HEAD
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="admin-landing.css?v=6">
</head>
<body>
<div class="app-shell" id="appShell">
  <aside class="sidebar" id="adminSidebar" aria-label="Admin navigation">
    <div class="sidebar-brand">
      <div class="logo" aria-hidden="true"><svg width="16" height="18" viewBox="0 0 16 18"><path d="M8 0C8 0 0 8 0 12a8 8 0 0016 0C16 8 8 0 8 0z" fill="#fff"/></svg></div>
      <div class="brand"><b>AquaSense</b><span>Admin Console</span></div>
    </div>
    <p class="sidebar-label">WORKSPACE</p>
    <nav class="sidebar-nav">
      <a class="nav-link active" href="#dashboardView" data-section="dashboardView" aria-current="page"><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-6v-7h-4v7H4a1 1 0 0 1-1-1z"/></svg><span>Dashboard</span></a>
      <a class="nav-link" href="#tanksView" data-section="tanksView"><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M7 8h10M7 12h10M7 16h6"/></svg><span>Tank Management</span></a>
      <a class="nav-link" href="#assignmentsView" data-section="assignmentsView"><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg><span>Tank Assignments</span></a>
      <a class="nav-link" href="#monitoringView" data-section="monitoringView"><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><span>Live Monitoring</span></a>
      <a class="nav-link" href="#simulationView" data-section="simulationView"><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 3h6M10 3v6l-5 9a2 2 0 0 0 1.8 3h10.4A2 2 0 0 0 19 18l-5-9V3"/><path d="M7.5 15h9"/></svg><span>Water Simulation</span></a>
      <a class="nav-link" href="#reportsSection" data-section="reportsSection"><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h7M9 17h7"/></svg><span>Reports &amp; Analytics</span></a>
      <a class="nav-link" href="#teamView" data-section="teamView"><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg><span>Team Management</span></a>
    </nav>
    <div class="sidebar-bottom">
      <div class="sidebar-help"><strong>Admin workspace</strong><span>Manage tanks, assignments, monitoring and reports.</span></div>
      <button class="sidebar-logout" id="sidebarLogout" type="button"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5v-2H5V6h5Zm7 3-1.4 1.4 2.6 2.6H9v2h9.2l-2.6 2.6L17 17l5-5Z"/></svg>Log out</button>
    </div>
  </aside>
  <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

  <main class="main-content" id="mainContent">
    <header class="topbar">
      <div class="topbar-left">
        <button class="sidebar-toggle" id="sidebarToggle" type="button" aria-label="Close sidebar" aria-expanded="true" title="Close or open sidebar"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
        <div class="topbar-heading"><span class="eyebrow">ADMIN WORKSPACE</span><strong id="pageTitle">Dashboard</strong></div>
      </div>
      <div class="topbar-actions">
        <div class="notification-wrap">
          <button class="alert-button" id="alertButton" type="button" aria-expanded="false" aria-controls="notificationPanel"><svg class="alert-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg><span>Alert</span><span class="alert-count" id="unreadAlertCount" hidden>0</span></button>
          <section class="notification-panel" id="notificationPanel" hidden aria-label="Notifications">
            <div class="notification-panel-head">
              <div><h2>Notifications</h2><p id="notificationSummary">Loading alerts...</p></div>
              <button type="button" class="notification-close" id="refreshNotificationsBtn" title="Refresh notifications" aria-label="Refresh notifications">&#8635;</button>
            </div>
            <div id="notificationList"><div class="notification-empty">Loading notifications...</div></div>
          </section>
        </div>
        <button class="pill white logout-button" id="admin-pill" type="button" title="Log out">Logout</button>
      </div>
    </header>

    <section class="page-view active" id="dashboardView">
      <section class="card hero">
        <div class="hero-content">
          <h1 id="adminGreeting">Welcome back, Administrator</h1>
          <p>Overview of your water monitoring system.</p>
        </div>
        <div class="total">
          <div class="num">45,360 L</div>
          <small>53% of 85,000 L capacity</small>
        </div>
        <svg class="wave" viewBox="0 0 1100 80" preserveAspectRatio="none" aria-hidden="true"><path d="M0 22C150 0 250 6 400 28S650 30 780 8 1000 14 1100 28V80H0Z" fill="#d1ecfa"/><path d="M0 34C150 14 250 20 400 38S650 40 780 20 1000 24 1100 38V80H0Z" fill="#9fc3f5"/></svg>
      </section>

      <section class="stat-grid">
        <article class="card stat-card">
          <span class="stat-label">Active alerts</span>
          <strong class="stat-value">2</strong>
          <span class="water-status status-low">1 critical</span>
        </article>
        <article class="card stat-card">
          <span class="stat-label">Water quality</span>
          <strong class="stat-value">Good</strong>
          <p class="stat-sub">pH 7.2, 1.4 NTU, 24 &deg;C</p>
        </article>
        <article class="card stat-card">
          <span class="stat-label">Leak watch</span>
          <strong class="stat-value">1 suspect</strong>
          <p class="stat-sub">Main Sump, night flow</p>
        </article>
      </section>

      <section class="lower">
        <article class="card">
          <h3>System Overview</h3>
          <p class="card-copy">Use the sidebar to manage tanks, assignments, live readings, simulations and reports.</p>
          <div class="overview-list">
            <div class="overview-item"><span>Total volume</span><strong>45,360 L</strong></div>
            <div class="overview-item"><span>Tank capacity</span><strong>85,000 L</strong></div>
            <div class="overview-item"><span>Tanks and sites</span><strong>6 tanks, 2 sites</strong></div>
            <div class="overview-item"><span>Current fill level</span><strong>53%</strong></div>
          </div>
        </article>
        <div class="side">
          <article class="card">
            <h3>AI insight</h3>
            <p class="insight">South Cistern may reach 15% in about 2 days at current use. Schedule a refill.</p>
            <button class="btn primary" type="button">Schedule refill</button>
          </article>
          <article class="card">
            <h3>Thresholds</h3>
            <div class="threshold"><span>Low alert</span><b>25%</b></div>
            <div class="bar"><i style="width:25%"></i></div>
            <div class="threshold"><span>Full alert</span><b>90%</b></div>
            <div class="bar"><i style="width:90%"></i></div>
          </article>
        </div>
      </section>
    </section>

    <section class="page-view" id="tanksView" hidden>
      <section class="section-heading">
        <div><span class="eyebrow">ADMIN WORKSPACE</span><h2>Tank Management</h2><p class="section-copy">Register, update and manage your water tanks.</p></div>
        <div class="section-actions">
          <button class="btn" type="button">Export CSV</button>
          <button class="btn primary" id="addTankBtn" type="button">Add Tank</button>
        </div>
      </section>
      <section class="tanks admin-tanks" id="tanks"><p class="loading-message">Loading tanks...</p></section>
    </section>

    <section class="page-view" id="assignmentsView" hidden>
      <section class="section-heading">
        <div><span class="eyebrow">TANK ACCESS</span><h2>Tank Assignments</h2><p class="section-copy">Assign registered tanks to user accounts and review current assignments.</p></div>
      </section>
      <section class="card action-card">
        <div><h3>Manage tank access</h3><p>Choose which user can monitor each tank.</p></div>
        <button class="btn primary" id="assignTankBtn" type="button">Manage Assignments</button>
      </section>
      <section class="card info-card">
        <h3>How assignments work</h3>
        <p>Open Manage Assignments to create or remove a tank-to-user assignment. Existing assignments are listed in the assignment window.</p>
      </section>
    </section>

    <section class="page-view" id="monitoringView" hidden>
      <section class="section-heading">
        <div><span class="eyebrow">LIVE MONITORING</span><h2>Live Monitoring</h2><p class="section-copy">Review the latest water-level readings received from your tanks.</p></div>
        <span class="live-indicator"><i></i> Live updates</span>
      </section>
      <section class="tanks" id="waterReadings"><p class="loading-message">Loading readings...</p></section>
    </section>

    <section class="page-view" id="simulationView" hidden>
      <section class="section-heading">
        <div><span class="eyebrow">TESTING TOOL</span><h2>Water Level Simulation</h2><p class="section-copy">Generate sample readings to test the AquaSense monitoring system.</p></div>
      </section>
      <section class="card simulation-card">
        <form id="simulationForm" class="admin-form">
          <label for="simulationTank">Select Tank
            <select id="simulationTank" required>
              <option value="">Choose a tank</option>
            </select>
          </label>
          <label for="simulationLevel">Water Level (%)
            <input type="number" id="simulationLevel" min="0" max="100" step="1" value="75" required>
          </label>
          <button type="submit" class="btn primary">Save Water Reading</button>
        </form>
        <p id="simulationMessage" class="report-status" role="status"></p>
      </section>
    </section>

    <section class="page-view" id="reportsSection" hidden>
      <section class="card reports-section" id="reports">
        <div class="reports-heading">
          <div><span class="eyebrow">ALL TANK DATA</span><h2>Water Monitoring Reports</h2><p>Analyze historical water-level readings from your tanks.</p></div>
          <span class="report-lock">Admin reports</span>
        </div>
        <div class="report-filters">
          <label for="reportTank">Tank<select id="reportTank"><option value="">All tanks</option></select></label>
          <label for="reportStartDate">Start date<input type="date" id="reportStartDate"></label>
          <label for="reportEndDate">End date<input type="date" id="reportEndDate"></label>
          <button type="button" class="btn primary generate-report" id="generateReportBtn">Generate Report</button>
        </div>
        <p class="report-status" id="reportMessage" role="status"></p>
        <div class="report-summary">
          <article class="report-stat"><span>Total readings</span><strong id="totalReadings">0</strong></article>
          <article class="report-stat"><span>Average water level</span><strong id="averageLevel">0%</strong></article>
          <article class="report-stat"><span>Highest level</span><strong id="highestLevel">0%</strong></article>
          <article class="report-stat"><span>Lowest level</span><strong id="lowestLevel">0%</strong></article>
          <article class="report-stat"><span>Average volume</span><strong id="averageVolume">0 L</strong></article>
        </div>
        <div class="report-chart-block">
          <h3>Water Level History</h3>
          <div class="report-chart-wrap"><canvas id="waterLevelChart" aria-label="Water level history chart"></canvas></div>
        </div>
        <div class="report-table-head"><h3>Reading History</h3></div>
        <div class="report-table-wrap">
          <table class="report-table">
            <thead>
              <tr><th>Tank</th><th>Water level</th><th>Volume</th><th>Source</th><th>Date &amp; time</th></tr>
            </thead>
            <tbody id="reportTableBody">
              <tr><td colspan="5" class="report-empty">Generate a report to view readings.</td></tr>
            </tbody>
          </table>
        </div>
      </section>
    </section>

    <section class="page-view" id="teamView" hidden>
      <section class="section-heading">
        <div><span class="eyebrow">ADMIN WORKSPACE</span><h2>Team Management</h2><p class="section-copy">View the team area for your AquaSense dashboard.</p></div>
      </section>
      <section class="card team">
        <b>Team</b>
        <div class="member"><i></i>Asha, Admin</div>
        <div class="member"><i></i>Priya, User</div>
        <div class="member"><i></i>Dev, User</div>
        <button class="btn" type="button">Invite user</button>
      </section>
    </section>
  </main>
</div>

<!-- Assign tank to user modal -->
<div class="tank-modal" id="assignmentModal" role="dialog" aria-modal="true" aria-labelledby="assignmentModalTitle">
  <div class="tank-modal-content">
    <div class="modal-header">
      <h2 id="assignmentModalTitle">Assign Tank to User</h2>
      <button type="button" class="modal-close" id="closeAssignmentModal" aria-label="Close">&times;</button>
    </div>
    <form id="assignmentForm" class="admin-form">
      <div class="form-group">
        <label for="assignmentTank">Select Tank</label>
        <select id="assignmentTank" required>
          <option value="">Choose a tank</option>
        </select>
      </div>
      <div class="form-group">
        <label for="assignmentUser">Select User</label>
        <select id="assignmentUser" required>
          <option value="">Choose a user</option>
        </select>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn" id="cancelAssignmentBtn">Cancel</button>
        <button type="submit" class="btn primary" id="saveAssignmentBtn">Assign Tank</button>
      </div>
    </form>
    <hr class="modal-divider">
    <h3 class="modal-subtitle">Current Assignments</h3>
    <div id="assignmentList" class="assignment-list"><p class="modal-empty">Loading assignments...</p></div>
  </div>
</div>

<!-- Add or edit tank modal -->
<div class="tank-modal" id="tankModal" role="dialog" aria-modal="true" aria-labelledby="tankModalTitle">
  <div class="tank-modal-content">
    <div class="modal-header">
      <h2 id="tankModalTitle">Add New Tank</h2>
      <button type="button" class="modal-close" id="closeTankModal" aria-label="Close">&times;</button>
    </div>
    <form id="addTankForm" class="admin-form">
      <div class="form-group">
        <label for="tankCode">Tank Code</label>
        <input type="text" id="tankCode" name="tank_code" placeholder="Example: TANK-001" required>
      </div>
      <div class="form-group">
        <label for="tankName">Tank Name</label>
        <input type="text" id="tankName" name="tank_name" placeholder="Example: North Rooftop" required>
      </div>
      <div class="form-group">
        <label for="tankCapacity">Capacity (Liters)</label>
        <input type="number" id="tankCapacity" name="capacity_liters" placeholder="Example: 15000" min="1" step="0.01" required>
      </div>
      <div class="form-group">
        <label for="tankLocation">Location</label>
        <input type="text" id="tankLocation" name="location" placeholder="Example: Building A, Rooftop" required>
      </div>
      <div class="form-group">
        <label for="tankDescription">Description (Optional)</label>
        <textarea id="tankDescription" name="description" placeholder="Enter tank description"></textarea>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn" id="cancelTankBtn">Cancel</button>
        <button type="submit" class="btn primary" id="saveTankBtn">Save Tank</button>
      </div>
    </form>
  </div>
</div>

<script src="assets/js/chart.umd.min.js"></script>
<script src="admin-landing.js?v=6"></script>
=======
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
>>>>>>> b257b91743b68cd41a6a1d92b16edc322520f8d3
</body>
</html>
