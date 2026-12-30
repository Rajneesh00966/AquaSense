<?php
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'user') {
    header('Location: login.html');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>AquaSense - My Dashboard</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="user-landing.css?v=10">
</head>
<body>
<div class="app-shell" id="appShell">
  <aside class="sidebar" id="userSidebar" aria-label="Main navigation">
    <div class="sidebar-brand">
      <div class="logo" aria-hidden="true"><svg width="16" height="18" viewBox="0 0 16 18"><path d="M8 0C8 0 0 8 0 12a8 8 0 0016 0C16 8 8 0 8 0z" fill="#fff"/></svg></div>
      <div class="brand"><b>AquaSense</b><span>My Water</span></div>
    </div>
    <p class="sidebar-label">MENU</p>
    <nav class="sidebar-nav">
      <a class="nav-link active" href="#dashboardView" data-view="dashboardView"><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-6v-7h-4v7H4a1 1 0 0 1-1-1z"/></svg><span>Dashboard</span></a>
      <a class="nav-link" href="#tanksView" data-view="tanksView"><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M7 8h10M7 12h10M7 16h6"/></svg><span>My Tanks</span></a>
      <a class="nav-link" href="#usageView" data-view="usageView"><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19V5h2v14Zm5 0V9h2v10Zm5 0V3h2v16Zm5 0v-7h2v7Z"/></svg><span>Water Usage</span></a>
      <a class="nav-link" href="#reportsView" data-view="reportsView"><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h7M9 17h7"/></svg><span>Reports</span></a>
      <a class="nav-link" href="#alertsView" data-view="alertsView"><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22a2.5 2.5 0 0 0 2.45-2h-4.9A2.5 2.5 0 0 0 12 22Zm7-5-1.5-2V10a5.5 5.5 0 0 0-4.5-5.4V4a1 1 0 0 0-2 0v.6A5.5 5.5 0 0 0 6.5 10v5L5 17v1h14Z"/></svg><span>Alerts</span></a>
    </nav>
    <div class="sidebar-bottom">
      <div class="sidebar-help"><strong>Stay water-aware</strong><span>Monitor your tank levels and alerts regularly.</span></div>
      <button class="sidebar-logout" id="sidebarLogout" type="button"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5v-2H5V6h5Zm7 3-1.4 1.4 2.6 2.6H9v2h9.2l-2.6 2.6L17 17l5-5Z"/></svg>Log out</button>
    </div>
  </aside>
  <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

  <main class="main-content" id="mainContent">
    <header class="topbar">
      <div class="topbar-left">
        <button class="sidebar-toggle" id="sidebarToggle" type="button" aria-label="Close sidebar" aria-expanded="true" title="Close or open sidebar"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
        <div class="topbar-heading"><span class="eyebrow">AQUASENSE</span><strong>My Dashboard</strong></div>
      </div>
      <div class="topbar-actions">
        <div class="notification-wrap">
          <button class="alert-button" id="alertToggle" type="button" aria-expanded="false" aria-controls="notificationPanel"><svg class="alert-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg><span>Alert</span><span class="alert-count" id="alertCount" hidden>0</span></button>
          <section class="notification-panel" id="notificationPanel" hidden aria-label="Notifications">
            <div class="notification-panel-head"><div><h2>Notifications</h2><p id="notificationSummary">Loading notifications...</p></div><div class="notification-head-actions"><button type="button" class="mark-read-button" id="markAllNotificationsBtn">Mark all as read</button><button type="button" class="notification-close" id="notificationClose" aria-label="Close notifications">&times;</button></div></div>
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

    <section class="page-view active" id="dashboardView" data-page-title="My Dashboard">
    <section class="card hero">
      <div class="hero-content"><h1 id="user-greeting">Welcome to AquaSense</h1><p>Your assigned tank information. Updated <span id="clock">--:--:--</span>.</p></div>
      <div class="total"><div class="num" id="totalWater">-- L</div><small>Total available water</small></div>
      <svg class="wave" viewBox="0 0 1100 80" preserveAspectRatio="none" aria-hidden="true"><path d="M0 22C150 0 250 6 400 28S650 30 780 8 1000 14 1100 28V80H0Z" fill="#d1ecfa"/><path d="M0 34C150 14 250 20 400 38S650 40 780 20 1000 24 1100 38V80H0Z" fill="#9fc3f5"/></svg>
    </section>

    <section class="stat-grid">
      <article class="card stat-card">
        <span class="stat-label">Assigned tanks</span>
        <strong class="stat-value" id="dashTankCount">--</strong>
        <span class="stat-sub" id="dashTankSub">Loading tanks...</span>
      </article>
      <article class="card stat-card">
        <span class="stat-label">Average level</span>
        <strong class="stat-value" id="dashAverage">--</strong>
        <span class="water-status status-waiting" id="dashStatus">Loading</span>
      </article>
      <article class="card stat-card">
        <span class="stat-label">Unread alerts</span>
        <strong class="stat-value" id="dashUnread">--</strong>
        <a class="stat-link" href="#alertsView">View alerts &rarr;</a>
      </article>
    </section>

    <section class="section-heading">
      <div><span class="eyebrow">LIVE MONITORING</span><h2>My Tanks</h2></div>
      <a class="section-link" href="#tanksView">View all tanks &rarr;</a>
    </section>
    <section class="tanks" id="dashboardTanks"><p class="loading-message">Loading your assigned tanks...</p></section>

    <section class="lower">
      <article class="card">
        <div class="trend-head">
          <div><span class="eyebrow">LAST 7 DAYS</span><h3>Water Level Trend</h3></div>
          <a class="section-link" href="#reportsView">Full report &rarr;</a>
        </div>
        <div class="report-chart-wrap"><canvas id="dashboardChart" aria-label="Water level trend chart"></canvas><p id="dashboardChartFallback" class="report-chart-fallback">The chart will appear once readings are available.</p></div>
      </article>
      <div class="side">
        <article class="card">
          <div class="trend-head"><h3>Recent Alerts</h3><a class="section-link" href="#alertsView">View all &rarr;</a></div>
          <div id="dashboardAlerts" class="dash-alerts"><p class="dash-muted">Loading alerts...</p></div>
        </article>
        <article class="card goal">
          <h3>Water-saving tips</h3>
          <p id="dashboardTip">Fix leaking taps and pipes to avoid wasting treated water.</p>
          <button class="btn primary" id="dashboardTipBtn" type="button">Another tip</button>
        </article>
      </div>
    </section>
  </section>

  <section class="page-view" id="tanksView" data-page-title="My Tanks">
    <section class="section-heading" id="tanks-heading"><div><span class="eyebrow">LIVE MONITORING</span><h2>My Tanks</h2></div><span class="live-indicator"><i></i> Live updates</span></section>
    <section class="tanks" id="tanks"><p class="loading-message">Loading your assigned tanks...</p></section>
  </section>

  <section class="page-view" id="usageView" data-page-title="Water Usage">
      <article class="card usage" id="usage"><div class="usage-head"><h3>Water Usage</h3><span>Read only</span></div><div class="usage-placeholder"><svg viewBox="0 0 580 150" preserveAspectRatio="none" aria-hidden="true"><path d="M10 95L100 75 190 100 280 45 370 70 460 35 570 55V140H10Z" fill="#cce9fa"/><path d="M10 95L100 75 190 100 280 45 370 70 460 35 570 55" fill="none" stroke="#0584c9" stroke-width="3" stroke-linejoin="round"/></svg><p>Generate a report below to review recorded water-level history.</p></div></article>
  </section>

  <section class="page-view" id="alertsView" data-page-title="Alerts & Help">
      <div class="side">
        <article class="card goal"><h3>Water-saving tips</h3><p>Small changes can help reduce unnecessary water consumption.</p><button class="btn primary" id="savingTips" type="button">Show saving tips</button></article>
        <article class="card alerts" id="alerts"><h3>Need help?</h3><p class="help-copy">If you notice a leak or an issue with your tank, report it to your administrator.</p><button class="btn" id="reportIssue" type="button">Report a leak or issue</button></article>
      </div>
  </section>

  <section class="page-view" id="reportsView" data-page-title="Tank Reports">
    <section class="card reports-section" id="reports">
      <div class="reports-heading"><div><span class="eyebrow">YOUR TANK DATA</span><h2>Tank Reports</h2><p>Generate a report for your assigned tanks over a selected date range.</p></div><span class="report-lock">Personal tank data</span></div>
      <form id="reportForm" class="report-filters">
        <label>Tank<select id="reportTank" name="tank_id"><option value="">All my tanks</option></select></label>
        <label>Start date<input type="date" id="reportStartDate" name="start_date" required></label>
        <label>End date<input type="date" id="reportEndDate" name="end_date" required></label>
        <button class="btn primary generate-report" id="generateReport" type="submit">Generate Report</button>
      </form>
      <p class="report-status" id="reportStatus" role="status">Choose a date range and generate your report.</p>
      <div class="report-summary" id="reportSummary">
        <article class="report-stat"><span>Total readings</span><strong id="reportTotal">--</strong></article>
        <article class="report-stat"><span>Average water level</span><strong id="reportAverage">--</strong></article>
        <article class="report-stat"><span>Highest level</span><strong id="reportHighest">--</strong></article>
        <article class="report-stat"><span>Lowest level</span><strong id="reportLowest">--</strong></article>
        <article class="report-stat"><span>Average volume</span><strong id="reportVolume">--</strong></article>
      </div>
      <div class="report-chart-block"><h3>Water Level History</h3><div class="report-chart-wrap"><canvas id="reportChart" aria-label="Water level history chart"></canvas><p id="reportChartFallback" class="report-chart-fallback">The chart will appear after a report is generated and chart support is available.</p></div></div>
      <div class="report-table-head"><h3>Reading History</h3><button class="btn export-button" id="exportReport" type="button" disabled>Export CSV</button></div>
      <div class="report-table-wrap"><table class="report-table"><thead><tr><th>Tank</th><th>Water level</th><th>Volume</th><th>Source</th><th>Date &amp; time</th></tr></thead><tbody id="reportRows"><tr><td colspan="5" class="report-empty">No report generated yet.</td></tr></tbody></table></div>
    </section>
  </section>

  </main>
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
<script src="user-landing.js?v=11"></script>
</body>
</html>
