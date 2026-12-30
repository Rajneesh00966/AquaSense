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
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="admin-landing.css?v=13">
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
              <div class="notification-head-actions">
                <button type="button" class="mark-read-button" id="markAllNotificationsBtn">Mark all as read</button>
                <button type="button" class="notification-close" id="refreshNotificationsBtn" title="Refresh notifications" aria-label="Refresh notifications">&#8635;</button>
              </div>
            </div>
            <div id="notificationList"><div class="notification-empty">Loading notifications...</div></div>
          </section>
        </div>
        <div class="profile-wrap">
          <button class="profile-button" id="profileToggle" type="button" aria-expanded="false" aria-controls="profileMenu" aria-label="Open profile menu">
            <span class="profile-avatar" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span>
            <span class="profile-name" id="profileButtonName">Account</span>
            <svg class="profile-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
          </button>
          <div class="profile-menu" id="profileMenu" hidden aria-label="Profile menu">
            <div class="profile-menu-head">
              <span class="profile-avatar large" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span>
              <div class="profile-menu-info"><strong id="profileMenuName">Loading...</strong><span id="profileMenuEmail"></span><span class="profile-role" id="profileMenuRole"></span></div>
            </div>
            <button class="profile-menu-item" id="editProfileBtn" type="button"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>Edit profile</button>
            <button class="profile-menu-item danger" id="profileMenuLogout" type="button"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5v-2H5V6h5Zm7 3-1.4 1.4 2.6 2.6H9v2h9.2l-2.6 2.6L17 17l5-5Z"/></svg>Log out</button>
          </div>
        </div>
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
      <section class="card pump-panel" aria-label="ESP32 pump control">
        <div class="pump-panel-head">
          <div><h3>ESP32 Pump Control</h3><p>Live state from the physical device. An online ESP32 collects new commands within about 2 seconds.</p></div>
          <div class="pump-panel-controls">
            <label class="pump-tank-picker" for="deviceTank"><span>Tank / Device</span>
              <select id="deviceTank"><option value="">Latest connected device</option></select>
            </label>
            <span class="water-status status-waiting" id="deviceOnlineBadge">Checking...</span>
          </div>
        </div>
        <div class="pump-stats">
          <div><span>Water level</span><strong id="deviceLevel">--</strong></div>
          <div><span>Distance to water</span><strong id="deviceDistance">--</strong></div>
          <div><span>Pump</span><strong id="devicePump">--</strong></div>
          <div><span>Mode</span><strong id="deviceMode">--</strong></div>
        </div>
        <p class="pump-alert" id="deviceAlert" role="status" hidden></p>
        <div class="pump-controls">
          <button type="button" class="btn" data-pump-action="auto" disabled>Auto</button>
          <button type="button" class="btn" data-pump-action="on" disabled>Turn on</button>
          <button type="button" class="btn primary" data-pump-action="off" disabled>Turn off</button>
        </div>
        <p class="pump-command-status" id="pumpCommandStatus" aria-live="polite"></p>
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
        <label for="tankHeight">Height (cm)</label>
        <input type="number" id="tankHeight" name="height_cm" placeholder="Example: 65" min="1" step="0.01" required>
      </div>
      <div class="form-group">
        <label for="tankBreadth">Breadth (cm)</label>
        <input type="number" id="tankBreadth" name="breadth_cm" placeholder="Example: 40" min="1" step="0.01" required>
      </div>
      <div class="form-group">
        <label for="tankWidth">Width (cm)</label>
        <input type="number" id="tankWidth" name="width_cm" placeholder="Example: 50" min="1" step="0.01" required>
      </div>
      <div class="form-group">
        <label for="tankCapacity">Capacity (Liters)</label>
        <input type="number" id="tankCapacity" name="capacity_liters" placeholder="Auto from H × B × W" min="1" step="0.01" required>
      </div>
      <div class="form-group">
        <label for="tankPumpOn">Pump ON Level (%)</label>
        <input type="number" id="tankPumpOn" name="pump_on_level" min="0" max="99" step="1" value="20" required>
      </div>
      <div class="form-group">
        <label for="tankPumpOff">Pump OFF Level (%)</label>
        <input type="number" id="tankPumpOff" name="pump_off_level" min="1" max="100" step="1" value="90" required>
      </div>
      <div class="form-group">
        <label for="tankLocation">Location</label>
        <input type="text" id="tankLocation" name="location" placeholder="Example: Building A, Rooftop" required>
      </div>
      <div class="form-group">
        <label for="tankDescription">Description (Optional)</label>
        <textarea id="tankDescription" name="description" placeholder="Enter tank description"></textarea>
      </div>
      <div class="form-group">
        <label for="tankDeviceKey">IoT Device Key (Optional)</label>
        <input type="text" id="tankDeviceKey" name="device_key" maxlength="128" placeholder="Example: aquasense-device-key">
      </div>
      <div class="form-group">
        <label for="tankDeviceName">IoT Device Name (Optional)</label>
        <input type="text" id="tankDeviceName" name="device_name" maxlength="100" placeholder="Example: Rooftop ESP32">
      </div>
      <div class="modal-actions">
        <button type="button" class="btn" id="cancelTankBtn">Cancel</button>
        <button type="submit" class="btn primary" id="saveTankBtn">Save Tank</button>
      </div>
    </form>
  </div>
</div>

<!-- Profile edit modal -->
<div class="profile-modal" id="profileModal" role="dialog" aria-modal="true" aria-labelledby="profileModalTitle">
  <div class="profile-modal-content">
    <div class="modal-header">
      <h2 id="profileModalTitle">Edit Profile</h2>
      <button type="button" class="modal-close" id="closeProfileModal" aria-label="Close">&times;</button>
    </div>
    <form id="profileForm" class="profile-form">
      <div class="form-group"><label for="profileFullName">Full name</label><input type="text" id="profileFullName" name="full_name" maxlength="100" required></div>
      <div class="form-group"><label for="profileEmail">Email address</label><input type="email" id="profileEmail" name="email" maxlength="255" required></div>
      <div class="form-group"><label for="profileRole">Role</label><input type="text" id="profileRole" disabled></div>
      <hr class="modal-divider">
      <h3 class="modal-subtitle">Change password (optional)</h3>
      <div class="form-group"><label for="profileCurrentPassword">Current password</label><input type="password" id="profileCurrentPassword" autocomplete="current-password"></div>
      <div class="form-group"><label for="profileNewPassword">New password</label><input type="password" id="profileNewPassword" autocomplete="new-password" minlength="8"></div>
      <div class="form-group"><label for="profileConfirmPassword">Confirm new password</label><input type="password" id="profileConfirmPassword" autocomplete="new-password" minlength="8"></div>
      <p class="profile-status" id="profileStatus" role="status"></p>
      <div class="modal-actions">
        <button type="button" class="btn" id="cancelProfileBtn">Cancel</button>
        <button type="submit" class="btn primary" id="saveProfileBtn">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<script src="assets/js/chart.umd.min.js"></script>
<script src="assets/js/profile-menu.js?v=3"></script>
<script src="admin-landing.js?v=14"></script>
</body>
</html>
