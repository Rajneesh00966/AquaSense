/* AquaSense user dashboard - navigation, tanks, notifications and personal reports. */
(() => {
  'use strict';

  if (!sessionStorage.getItem('aquasense-user')) {
    window.location.replace('login.html');
    return;
  }

  const $ = (id) => document.getElementById(id);
  const appShell = $('appShell');
  const sidebarToggle = $('sidebarToggle');
  const sidebarBackdrop = $('sidebarBackdrop');
  const alertToggle = $('alertToggle');
  const notificationPanel = $('notificationPanel');
  const notificationList = $('notificationList');
  const notificationSummary = $('notificationSummary');
  const alertCount = $('alertCount');
  const tanksContainer = $('tanks');
  const dashboardTanks = $('dashboardTanks');
  const dashboardAlerts = $('dashboardAlerts');
  const totalWaterElement = $('totalWater');
  let currentTanks = [];
  let currentReportRows = [];
  let reportChart = null;
  let dashboardChart = null;

  const escapeHTML = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
  })[char]);
  const number = (value) => Number.isFinite(Number(value)) ? Number(value) : 0;
  const formatLiters = (value) => `${number(value).toLocaleString(undefined, { maximumFractionDigits: 1 })} L`;
  const setText = (id, value) => { const el = $(id); if (el) el.textContent = value; };

  /* Greeting and clock */
  const name = sessionStorage.getItem('aquasense-name');
  if (name && $('user-greeting')) {
    const hour = new Date().getHours();
    $('user-greeting').textContent = `${hour < 12 ? 'Good morning' : hour < 17 ? 'Good afternoon' : 'Good evening'}, ${name}`;
  }
  const updateClock = () => { if ($('clock')) $('clock').textContent = new Date().toLocaleTimeString('en-GB'); };
  updateClock();
  setInterval(updateClock, 1000);

  /* Logout */
  function logOut() {
    sessionStorage.removeItem('aquasense-user');
    sessionStorage.removeItem('aquasense-admin');
    sessionStorage.removeItem('aquasense-name');
    let redirected = false;
    const goLogin = () => { if (!redirected) { redirected = true; window.location.href = 'login.html'; } };
    setTimeout(goLogin, 1500);
    fetch('api/logout.php', { method: 'POST', credentials: 'same-origin' }).then(goLogin, goLogin);
  }
  $('sidebarLogout')?.addEventListener('click', logOut);

  /* One button toggles the sidebar both ways on desktop and mobile. */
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
  setSidebar(!isMobile());
  /* Hash-based page navigation: each sidebar item opens its own view. */
  const pageLinks = [...document.querySelectorAll('.sidebar-nav .nav-link[data-view]')];
  const pageViews = [...document.querySelectorAll('.page-view[id]')];
  const topbarTitle = document.querySelector('.topbar-heading strong');

  function showPage(viewId, updateHash = false) {
    const target = pageViews.find((view) => view.id === viewId) || pageViews.find((view) => view.id === 'dashboardView');
    if (!target) return;
    pageViews.forEach((view) => {
      const active = view === target;
      view.hidden = !active;
      view.classList.toggle('active', active);
    });
    pageLinks.forEach((link) => link.classList.toggle('active', link.dataset.view === target.id));
    if (topbarTitle) topbarTitle.textContent = target.dataset.pageTitle || 'My Dashboard';
    if (updateHash && window.location.hash !== `#${target.id}`) {
      window.location.hash = target.id;
    }
    if (isMobile()) setSidebar(false);
    setNotificationPanel(false);
    if (target.id === 'reportsView' && reportChart) requestAnimationFrame(() => reportChart.resize());
    if (target.id === 'dashboardView' && dashboardChart) requestAnimationFrame(() => dashboardChart.resize());
    window.scrollTo({ top: 0, behavior: 'auto' });
  }

  function routeFromHash() {
    const requested = window.location.hash.replace(/^#/, '');
    showPage(requested || 'dashboardView', !requested);
  }

  pageLinks.forEach((link) => {
    link.addEventListener('click', (event) => {
      event.preventDefault();
      showPage(link.dataset.view, true);
    });
  });
  window.addEventListener('hashchange', routeFromHash);
  routeFromHash();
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

  /* Load current user's assigned tanks. The API applies assignment-level access control. */
  async function loadUserTanks() {
    if (!tanksContainer) return;
    try {
      const response = await fetch('api/readings.php', { credentials: 'same-origin', cache: 'no-store' });
      const result = await response.json();
      if (!response.ok || !result.success) throw new Error(result.message || 'Unable to load tank readings.');
      currentTanks = Array.isArray(result.data) ? result.data : [];
      renderUserTanks(currentTanks);
      populateReportTankFilter(currentTanks);
    } catch (error) {
      const message = `<p class="loading-message error-message">${escapeHTML(error.message)}</p>`;
      tanksContainer.innerHTML = message;
      if (dashboardTanks) dashboardTanks.innerHTML = message;
      if (totalWaterElement) totalWaterElement.textContent = '-- L';
      setText('dashTankCount', '--');
      setText('dashTankSub', 'Could not load tanks');
      setText('dashAverage', '--');
      setDashboardStatus('--', 'status-waiting');
    }
  }

  function setDashboardStatus(label, statusClass) {
    const status = $('dashStatus');
    if (!status) return;
    status.textContent = label;
    status.className = `water-status ${statusClass}`;
  }

  function tankCardDetails(tank) {
    const rawVolume = tank.water_volume_liters ?? tank.current_volume_liters ?? tank.volume_liters ?? tank.water_volume ?? null;
    const volumeNumber = rawVolume === null || rawVolume === '' ? null : Number(rawVolume);
    const volume = volumeNumber !== null && Number.isFinite(volumeNumber) ? Math.max(0, volumeNumber) : null;
    const capacity = number(tank.capacity_liters);
    const rawPercent = tank.water_level_percent;
    const hasPercent = rawPercent !== null && rawPercent !== '' && Number.isFinite(Number(rawPercent));
    const hasReading = hasPercent || volume !== null;
    const level = hasPercent ? Math.min(100, Math.max(0, Number(rawPercent))) : (capacity > 0 && volume !== null ? Math.min(100, Math.max(0, volume / capacity * 100)) : 0);
    let status = 'Waiting for Reading';
    let statusClass = 'status-waiting';
    if (hasReading) {
      if (level <= 20) { status = 'Low Water'; statusClass = 'status-low'; }
      else if (level >= 90) { status = 'Tank Almost Full'; statusClass = 'status-full'; }
      else { status = 'Normal'; statusClass = 'status-normal'; }
    }
    const html = `<article class="card tank-card">
      <div class="tank-visual" aria-hidden="true"><div class="tank"><div class="water" style="--level:${level}%"></div></div></div>
      <div class="tank-info"><div class="tank-card-header"><div class="tank-title"><h3>${escapeHTML(tank.tank_name)}</h3><p>${escapeHTML(tank.tank_code)}</p></div><span class="water-status ${statusClass}">${status}</span></div>
        <div class="user-water-level">${hasReading ? `${level.toFixed(1)}%` : '--%'}</div>
        <div class="user-water-progress"><div class="user-water-progress-fill" style="width:${level}%"></div></div>
        <div class="tank-details"><p><strong>Water Volume:</strong> ${volume === null ? '--' : formatLiters(volume)}</p><p><strong>Tank Capacity:</strong> ${formatLiters(capacity)}</p><p><strong>Location:</strong> ${escapeHTML(tank.location || 'Not specified')}</p><p><strong>Last Updated:</strong> ${tank.recorded_at ? escapeHTML(tank.recorded_at) : 'No reading available'}</p></div>
      </div></article>`;
    return { html, level, volume, hasReading };
  }

  function renderUserTanks(tanks) {
    if (!tanks.length) {
      const message = '<p class="loading-message">No tanks have been assigned to your account yet.</p>';
      tanksContainer.innerHTML = message;
      if (dashboardTanks) dashboardTanks.innerHTML = message;
      if (totalWaterElement) totalWaterElement.textContent = '0 L';
      setText('dashTankCount', '0');
      setText('dashTankSub', 'No active assignments');
      setText('dashAverage', '--');
      setDashboardStatus('Waiting for Reading', 'status-waiting');
      return;
    }
    const details = tanks.map(tankCardDetails);
    const totalLiters = details.reduce((sum, card) => sum + (card.volume ?? 0), 0);
    const measured = details.filter((card) => card.hasReading);
    const average = measured.length
      ? measured.reduce((sum, card) => sum + card.level, 0) / measured.length
      : null;

    tanksContainer.innerHTML = details.map((card) => card.html).join('');
    if (dashboardTanks) dashboardTanks.innerHTML = details.slice(0, 2).map((card) => card.html).join('');
    if (totalWaterElement) totalWaterElement.textContent = formatLiters(totalLiters);

    setText('dashTankCount', String(tanks.length));
    setText('dashTankSub', `${measured.length} of ${tanks.length} reporting a level`);
    setText('dashAverage', average === null ? '--' : `${average.toFixed(1)}%`);
    if (average === null) setDashboardStatus('Waiting for Reading', 'status-waiting');
    else if (average <= 20) setDashboardStatus('Low Water', 'status-low');
    else if (average >= 90) setDashboardStatus('Tank Almost Full', 'status-full');
    else setDashboardStatus('Normal', 'status-normal');
  }
  loadUserTanks();
  setInterval(loadUserTanks, 10000);

  /* Alert dropdown */
  function setNotificationPanel(open) {
    if (!notificationPanel || !alertToggle) return;
    notificationPanel.hidden = !open;
    alertToggle.setAttribute('aria-expanded', String(open));
  }
  alertToggle?.addEventListener('click', (event) => {
    event.preventDefault();
    event.stopPropagation();
    const open = notificationPanel?.hidden ?? true;
    setNotificationPanel(open);
    if (open) loadNotifications();
  });
  $('notificationClose')?.addEventListener('click', () => setNotificationPanel(false));
  notificationPanel?.addEventListener('click', (event) => event.stopPropagation());
  document.addEventListener('click', (event) => {
    if (!event.target.closest('.notification-wrap')) setNotificationPanel(false);
  });
  document.addEventListener('keydown', (event) => { if (event.key === 'Escape') setNotificationPanel(false); });

  $('markAllNotificationsBtn')?.addEventListener('click', async (event) => {
    event.stopPropagation();
    const button = $('markAllNotificationsBtn');
    button.disabled = true;
    button.textContent = 'Updating...';
    try {
      const response = await fetch('api/notifications.php', { method: 'PUT', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ mark_all: true }) });
      const result = await response.json();
      if (!response.ok || !result.success) throw new Error(result.message || 'Unable to mark notifications as read.');
      await loadNotifications();
    } catch (error) {
      window.alert(error.message);
    } finally {
      button.textContent = 'Mark all as read';
      button.disabled = false;
    }
  });

  async function loadNotifications() {
    if (!notificationList) return;
    try {
      const response = await fetch('api/notifications.php', { credentials: 'same-origin', cache: 'no-store' });
      const result = await response.json();
      if (!response.ok || !result.success) throw new Error(result.message || 'Unable to load notifications.');
      renderNotifications(Array.isArray(result.data) ? result.data : []);
    } catch (error) {
      notificationList.innerHTML = `<div class="notification-empty error-message">${escapeHTML(error.message)}</div>`;
      if (notificationSummary) notificationSummary.textContent = 'Could not load notifications';
    }
  }
  function renderDashboardAlerts(items) {
    if (!dashboardAlerts) return;
    const recent = items.slice(0, 3);
    if (!recent.length) {
      dashboardAlerts.innerHTML = '<p class="dash-muted">You are all caught up - no alerts right now.</p>';
      return;
    }
    dashboardAlerts.innerHTML = recent.map((item) => {
      const unread = Number(item.is_read) === 0;
      return `<article class="dash-alert-item ${unread ? 'unread' : ''}">
        <h4>${escapeHTML(item.title || 'AquaSense Alert')}</h4>
        <p>${escapeHTML(item.message)}</p>
        <div class="dash-alert-meta"><span>${escapeHTML(item.tank_name || 'Tank')}</span><time>${escapeHTML(item.created_at || '')}</time></div>
      </article>`;
    }).join('');
  }

  function renderNotifications(items) {
    const unread = items.filter((item) => Number(item.is_read) === 0).length;
    const markAllButton = $('markAllNotificationsBtn');
    if (notificationSummary) notificationSummary.textContent = `${unread} unread notification${unread === 1 ? '' : 's'}`;
    if (alertCount) { alertCount.textContent = unread > 99 ? '99+' : String(unread); alertCount.hidden = unread === 0; }
    if (markAllButton) { markAllButton.hidden = items.length === 0; markAllButton.disabled = unread === 0; }
    setText('dashUnread', String(unread));
    renderDashboardAlerts(items);
    if (!items.length) { notificationList.innerHTML = '<div class="notification-empty">You have no notifications.</div>'; return; }
    notificationList.innerHTML = items.map((item) => {
      const isUnread = Number(item.is_read) === 0;
      const id = Number(item.id);
      return `<article class="notification-card ${isUnread ? 'unread' : ''}"><div class="notification-card-top"><h3>${escapeHTML(item.title || 'AquaSense Alert')}</h3><span class="notification-state">${isUnread ? 'Unread' : 'Read'}</span></div><p>${escapeHTML(item.message)}</p><div class="notification-meta"><span>${escapeHTML(item.tank_name || 'Tank')}</span><time>${escapeHTML(item.created_at || '')}</time></div>${isUnread && Number.isInteger(id) && id > 0 ? `<button type="button" class="mark-read-button" data-notification-id="${id}">Mark as read</button>` : ''}</article>`;
    }).join('');
  }
  notificationList?.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-notification-id]');
    if (!button) return;
    button.disabled = true;
    button.textContent = 'Updating...';
    try {
      const response = await fetch('api/notifications.php', { method: 'PUT', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ notification_id: Number(button.dataset.notificationId) }) });
      const result = await response.json();
      if (!response.ok || !result.success) throw new Error(result.message || 'Unable to mark notification as read.');
      await loadNotifications();
    } catch (error) { button.disabled = false; button.textContent = 'Mark as read'; window.alert(error.message); }
  });
  loadNotifications();
  setInterval(loadNotifications, 10000);

  /* User reports: the existing reports API filters records to the logged-in user's assignments. */
  const reportForm = $('reportForm');
  const reportStatus = $('reportStatus');
  const reportRows = $('reportRows');
  const exportButton = $('exportReport');
  const reportTankSelect = $('reportTank');
  const startDateInput = $('reportStartDate');
  const endDateInput = $('reportEndDate');
  const today = new Date();
  const dateValue = (date) => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
  endDateInput.value = dateValue(today);
  const weekAgo = new Date(today); weekAgo.setDate(today.getDate() - 6);
  startDateInput.value = dateValue(weekAgo);

  function populateReportTankFilter(tanks) {
    if (!reportTankSelect) return;
    const previous = reportTankSelect.value;
    const options = tanks.map((tank) => {
      const id = tank.tank_id ?? tank.id;
      if (id === undefined || id === null || id === '') return '';
      return `<option value="${escapeHTML(id)}">${escapeHTML(tank.tank_name || tank.tank_code || `Tank ${id}`)}</option>`;
    }).filter(Boolean).join('');
    reportTankSelect.innerHTML = '<option value="">All my tanks</option>' + options;
    if ([...reportTankSelect.options].some((option) => option.value === previous)) reportTankSelect.value = previous;
  }

  function getSummaryValue(summary, keys) {
    for (const key of keys) if (summary && summary[key] !== undefined && summary[key] !== null) return summary[key];
    return null;
  }
  function displayStat(id, value, suffix = '') {
    const element = $(id);
    if (!element) return;
    element.textContent = value === null || value === undefined || value === '' ? '--' : `${Number.isFinite(Number(value)) ? Number(value).toLocaleString(undefined, { maximumFractionDigits: 2 }) : value}${suffix}`;
  }
  function renderReport(data) {
    const summary = data.summary || {};
    const rows = Array.isArray(data.readings) ? data.readings : (Array.isArray(data.data) ? data.data : []);
    currentReportRows = rows;
    displayStat('reportTotal', getSummaryValue(summary, ['total_readings', 'total', 'count']) ?? rows.length);
    displayStat('reportAverage', getSummaryValue(summary, ['average_level', 'avg_level', 'average_water_level', 'average_percent']), '%');
    displayStat('reportHighest', getSummaryValue(summary, ['highest_level', 'max_level', 'highest_water_level']), '%');
    displayStat('reportLowest', getSummaryValue(summary, ['lowest_level', 'min_level', 'lowest_water_level']), '%');
    displayStat('reportVolume', getSummaryValue(summary, ['average_volume', 'average_volume_liters', 'avg_volume']), ' L');
    if (!rows.length) {
      reportRows.innerHTML = '<tr><td colspan="5" class="report-empty">No readings were found for this tank and date range.</td></tr>';
    } else {
      reportRows.innerHTML = rows.map((row) => `<tr><td>${escapeHTML(row.tank_name || row.tank_code || 'Tank')}</td><td>${row.water_level_percent === null || row.water_level_percent === undefined ? '--' : `${escapeHTML(row.water_level_percent)}%`}</td><td>${row.water_volume_liters === null || row.water_volume_liters === undefined ? '--' : `${escapeHTML(row.water_volume_liters)} L`}</td><td>${escapeHTML(row.source || '--')}</td><td>${escapeHTML(row.recorded_at || row.created_at || '--')}</td></tr>`).join('');
    }
    renderReportChart(rows);
    exportButton.disabled = rows.length === 0;
    reportStatus.textContent = rows.length ? `Report generated successfully: ${rows.length} reading(s) found.` : 'Report generated, but no readings matched the selected filters.';
    reportStatus.classList.remove('error-message');
  }

  function renderChart(canvasId, fallbackId, rows, existingChart) {
    const canvas = $(canvasId);
    const fallback = $(fallbackId);
    if (!canvas || typeof window.Chart === 'undefined') {
      if (fallback) fallback.hidden = false;
      return existingChart;
    }
    const usable = rows.filter((row) => row.water_level_percent !== null && row.water_level_percent !== undefined && Number.isFinite(Number(row.water_level_percent)));
    if (existingChart) { existingChart.destroy(); existingChart = null; }
    if (!usable.length) { if (fallback) { fallback.hidden = false; fallback.textContent = 'No water-level values are available to plot for this period.'; } return null; }
    if (fallback) fallback.hidden = true;
    return new window.Chart(canvas.getContext('2d'), {
      type: 'line',
      data: {
        labels: usable.map((row) => row.recorded_at || row.created_at || ''),
        datasets: [{ label: 'Water level (%)', data: usable.map((row) => Number(row.water_level_percent)), borderColor: '#0284c7', backgroundColor: 'rgba(2,132,199,.12)', borderWidth: 2, fill: true, tension: .28, pointRadius: 3 }]
      },
      options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, suggestedMax: 100, max: 100, title: { display: true, text: 'Water level (%)' } }, x: { ticks: { maxTicksLimit: 7, maxRotation: 0 } } }, plugins: { legend: { display: true } } }
    });
  }

  function renderReportChart(rows) {
    reportChart = renderChart('reportChart', 'reportChartFallback', rows, reportChart);
  }

  reportForm?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const startDate = startDateInput.value;
    const endDate = endDateInput.value;
    if (!startDate || !endDate) { reportStatus.textContent = 'Please select both start and end dates.'; reportStatus.classList.add('error-message'); return; }
    if (startDate > endDate) { reportStatus.textContent = 'Start date cannot be later than end date.'; reportStatus.classList.add('error-message'); return; }
    const button = $('generateReport');
    button.disabled = true;
    button.textContent = 'Generating...';
    reportStatus.textContent = 'Loading your tank readings...';
    reportStatus.classList.remove('error-message');
    const params = new URLSearchParams({ start_date: startDate, end_date: endDate });
    if (reportTankSelect.value) params.set('tank_id', reportTankSelect.value);
    try {
      const response = await fetch(`api/reports.php?${params.toString()}`, { credentials: 'same-origin', cache: 'no-store' });
      const result = await response.json();
      if (!response.ok || !result.success) throw new Error(result.message || 'Unable to generate report.');
      const payload = result.data || {};
      renderReport(payload);
    } catch (error) {
      currentReportRows = [];
      exportButton.disabled = true;
      reportRows.innerHTML = `<tr><td colspan="5" class="report-empty error-message">${escapeHTML(error.message)}</td></tr>`;
      reportStatus.textContent = error.message;
      reportStatus.classList.add('error-message');
      ['reportTotal', 'reportAverage', 'reportHighest', 'reportLowest', 'reportVolume'].forEach((id) => { $(id).textContent = '--'; });
      if (reportChart) { reportChart.destroy(); reportChart = null; }
      if ($('reportChartFallback')) $('reportChartFallback').hidden = false;
    } finally {
      button.disabled = false;
      button.textContent = 'Generate Report';
    }
  });

  exportButton?.addEventListener('click', () => {
    if (!currentReportRows.length) return;
    const columns = [
      ['Tank', (row) => row.tank_name || row.tank_code || 'Tank'],
      ['Tank Code', (row) => row.tank_code || ''],
      ['Water Level (%)', (row) => row.water_level_percent ?? ''],
      ['Water Volume (L)', (row) => row.water_volume_liters ?? ''],
      ['Source', (row) => row.source || ''],
      ['Recorded At', (row) => row.recorded_at || row.created_at || '']
    ];
    const csvCell = (value) => `"${String(value ?? '').replace(/"/g, '""')}"`;
    const csv = [columns.map(([heading]) => csvCell(heading)).join(','), ...currentReportRows.map((row) => columns.map(([, getter]) => csvCell(getter(row))).join(','))].join('\r\n');
    const blob = new Blob([ '\uFEFF' + csv ], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `aquasense-tank-report-${startDateInput.value}-to-${endDateInput.value}.csv`;
    document.body.appendChild(link); link.click(); link.remove(); URL.revokeObjectURL(url);
  });

  /* Dashboard trend chart and tips */
  async function loadDashboardTrend() {
    const canvas = $('dashboardChart');
    if (!canvas || typeof window.Chart === 'undefined') {
      if ($('dashboardChartFallback')) $('dashboardChartFallback').hidden = false;
      return;
    }
    const today = new Date();
    const weekAgo = new Date(today);
    weekAgo.setDate(today.getDate() - 6);
    const params = new URLSearchParams({ start_date: dateValue(weekAgo), end_date: dateValue(today) });
    try {
      const response = await fetch(`api/reports.php?${params.toString()}`, { credentials: 'same-origin', cache: 'no-store' });
      const result = await response.json();
      if (!response.ok || !result.success) throw new Error(result.message || 'Unable to load trend.');
      const payload = result.data || {};
      const rows = Array.isArray(payload.readings) ? payload.readings : (Array.isArray(payload.data) ? payload.data : []);
      dashboardChart = renderChart('dashboardChart', 'dashboardChartFallback', rows, dashboardChart);
      if (dashboardChart) requestAnimationFrame(() => dashboardChart.resize());
    } catch (error) {
      if (dashboardChart) { dashboardChart.destroy(); dashboardChart = null; }
      const fallback = $('dashboardChartFallback');
      if (fallback) { fallback.hidden = false; fallback.textContent = 'Unable to load the water-level trend right now.'; }
    }
  }
  loadDashboardTrend();
  setInterval(loadDashboardTrend, 60000);

  const dashboardTips = [
    'Fix leaking taps and pipes to avoid wasting treated water.',
    'Turn off the tap while brushing your teeth or washing dishes.',
    'Avoid overfilling your tank - close the supply once it is full.',
    'Check your tank level regularly to catch problems early.',
    'Use a broom instead of a hose to clean driveways and walkways.'
  ];
  let dashboardTipIndex = 0;
  $('dashboardTipBtn')?.addEventListener('click', () => {
    dashboardTipIndex = (dashboardTipIndex + 1) % dashboardTips.length;
    setText('dashboardTip', dashboardTips[dashboardTipIndex]);
  });

  $('savingTips')?.addEventListener('click', () => window.alert('Water-saving tips:\n\n• Fix leaking taps and pipes.\n• Turn off taps when not in use.\n• Avoid overflowing your water tank.\n• Check your tank level regularly.'));
  $('reportIssue')?.addEventListener('click', () => {
    const issue = window.prompt('Describe the leak or issue:');
    if (issue && issue.trim()) window.alert('Please share this issue with your AquaSense administrator. The issue form is not connected to a reporting API yet.');
  });
})();
