const $ = id => document.getElementById(id);
const FAULTS = {1: 'Sensor fault: the motor has been stopped.',
                2: 'Motor time limit reached. Check the water supply, then press a button.'};
const MODES = {auto: 'Auto', on: 'Manual on', off: 'Off'};
let history = [], waitingFor = null, timer;

// ---------- API ----------
async function api(name, body) {
  const options = body && {method: 'POST', headers: {'Content-Type': 'application/json'},
                           body: JSON.stringify(body)};
  const reply = await fetch('api/' + name, options);
  const data = await reply.json();
  if (!reply.ok) throw Object.assign(new Error(data.error), {status: reply.status});
  return data;
}

function showLogin() {
  clearInterval(timer);
  $('app').hidden = true;
  $('login').hidden = false;
}

// ---------- Live values, every 2 seconds ----------
async function refresh(withHistory) {
  try {
    const d = await api('status.php' + (withHistory ? '?hours=' + $('hours').value : ''));
    show(d);
    if (d.history) { history = d.history; drawChart(); }
    return true;
  } catch (e) {
    if (e.status === 401) showLogin();
    else setAlert('Cannot reach the server.');
    return false;
  }
}

function setAlert(text) {
  $('alert').textContent = text || '';
  $('alert').hidden = !text;
}

function show(d) {
  $('online').textContent = d.online ? 'Online' : 'Offline';
  $('online').className = d.online ? 'yes' : '';
  $('water').style.height = d.level + '%';
  $('level').textContent = d.level + '%';
  $('distance').textContent = d.distance_cm.toFixed(1) + ' cm';
  $('pump').textContent = !d.online ? 'Unknown' : d.pump ? 'Running' : 'Stopped';
  $('mode').textContent = MODES[d.mode];
  setAlert(d.seconds_ago === null ? 'No data received from the tank yet.'
         : !d.online ? 'The tank is offline. These are the last values received.'
         : FAULTS[d.fault]);
  document.querySelectorAll('[data-action]').forEach(b => {
    // "Turn off" is never locked while the tank is online
    b.disabled = !d.online || (waitingFor !== null && b.dataset.action !== 'off');
    b.classList.toggle('active', b.dataset.action === d.mode);
  });
  if (waitingFor !== null && d.command && (d.command.id > waitingFor ||
      (d.command.id === waitingFor && d.command.status !== 'pending'))) {
    const done = d.command.id === waitingFor && d.command.status === 'done';
    $('command').textContent = done ? 'Command received by the tank.'
                                    : 'The tank did not receive the command.';
    waitingFor = null;
    refresh();
  }
}

// ---------- Motor buttons ----------
document.querySelectorAll('[data-action]').forEach(button => {
  button.onclick = async () => {
    document.querySelectorAll('[data-action]').forEach(b => b.disabled = true);
    $('command').textContent = 'Sending…';
    try {
      waitingFor = (await api('command.php', {action: button.dataset.action})).id;
    } catch (e) {
      $('command').textContent = e.message;
      if (e.status === 401) showLogin(); else refresh();
    }
  };
});

// ---------- History chart and table ----------
const clock = t => new Date(t * 1000).toLocaleTimeString([], {hour: '2-digit', minute: '2-digit'});

function drawChart() {
  $('rows').innerHTML = history.slice().reverse().map(r =>
    `<tr><td>${clock(r.time)}</td><td>${r.level}%</td>
     <td>${r.pump ? 'Running' : 'Stopped'}</td></tr>`).join('');
  if (history.length < 2) {
    $('chart').innerHTML =
      '<p class="muted">Not enough readings yet. One is saved every minute.</p>';
    return;
  }
  const W = $('chart').clientWidth || 800, H = 260, left = 40, right = 14, top = 12, bottom = 30;
  const end = Date.now() / 1000, start = end - $('hours').value * 3600;
  const x = t => left + (t - start) / (end - start) * (W - left - right);
  const y = v => top + (100 - v) / 100 * (H - top - bottom);
  const text = 'font-size="13" fill="#51616b"';
  let svg = '', path = '';
  for (const v of [0, 25, 50, 75, 100])
    svg += `<line x1="${left}" x2="${W - right}" y1="${y(v)}" y2="${y(v)}" stroke="#dde4e8"/>` +
           `<text x="${left - 8}" y="${y(v) + 4}" text-anchor="end" ${text}>${v}</text>`;
  const ticks = W < 500 ? 2 : 4;
  for (let i = 0; i <= ticks; i++) {
    const t = start + i * (end - start) / ticks;
    const anchor = i === 0 ? 'start' : i === ticks ? 'end' : 'middle';
    svg += `<text x="${x(t)}" y="${H - 8}" text-anchor="${anchor}" ${text}>${clock(t)}</text>`;
  }
  history.forEach((r, i) => {                 // leave a gap if data stopped for 3 minutes
    const gap = i === 0 || r.time - history[i - 1].time > 180;
    path += `${gap ? 'M' : 'L'}${x(r.time).toFixed(1)} ${y(r.level).toFixed(1)}`;
  });
  svg += `<path d="${path}" fill="none" stroke="#1f6fc4" stroke-width="2"
           stroke-linejoin="round" stroke-linecap="round"/>` +
         `<g id="mark"><line y1="${top}" y2="${H - bottom}" stroke="#7b8b95"/>` +
         `<circle r="5" fill="#1f6fc4" stroke="#fff" stroke-width="2"/></g>`;
  $('chart').innerHTML =
    `<svg viewBox="0 0 ${W} ${H}" role="img" aria-label="Water level over time">${svg}</svg>
     <div id="tip" hidden></div>`;

  const box = $('chart').firstElementChild, mark = $('mark'), tip = $('tip');
  mark.style.display = 'none';
  box.onpointermove = e => {
    const r = box.getBoundingClientRect(), px = (e.clientX - r.left) / r.width * W;
    const p = history.reduce((a, b) => Math.abs(x(b.time) - px) < Math.abs(x(a.time) - px) ? b : a);
    mark.style.display = '';
    mark.firstChild.setAttribute('x1', x(p.time));
    mark.firstChild.setAttribute('x2', x(p.time));
    mark.lastChild.setAttribute('cx', x(p.time));
    mark.lastChild.setAttribute('cy', y(p.level));
    tip.hidden = false;
    tip.textContent = `${clock(p.time)}: ${p.level}%, motor ${p.pump ? 'running' : 'stopped'}`;
    const at = x(p.time) / W * r.width;
    tip.style.left = Math.max(0, Math.min(at + 10, r.width - tip.offsetWidth)) + 'px';
  };
  box.onpointerleave = () => { mark.style.display = 'none'; tip.hidden = true; };
}
$('hours').onchange = () => refresh(true);
window.onresize = () => { if (!$('app').hidden) drawChart(); };

// ---------- Login and start ----------
$('login').onsubmit = async e => {
  e.preventDefault();
  $('login-error').textContent = '';
  try {
    await api('login.php', {password: $('password').value});
    $('password').value = '';
    start();
  } catch (err) { $('login-error').textContent = err.message; }
};
$('logout').onclick = async () => { await api('logout.php', {}); showLogin(); };

async function start() {
  if (!await refresh(true) && !$('login').hidden) return;
  $('login').hidden = true;
  $('app').hidden = false;
  drawChart();
  clearInterval(timer);
  let count = 0;
  timer = setInterval(() => refresh(++count % 30 === 0), 2000);   // chart: once a minute
}
start();
