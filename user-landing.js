/* ACCESS CONTROL: only a user returned by api/login.php may see this page */
if (!sessionStorage.getItem("aquasense-user")) {
  window.location.replace("login.html");
} else {

  const signedInName = sessionStorage.getItem("aquasense-name");

  if (signedInName) {
    document.getElementById("user-greeting").textContent = "Good afternoon, " + signedInName;
  }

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
