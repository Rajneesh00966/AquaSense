/* ACCESS CONTROL */
  (function () {
    const signedInAdmin = sessionStorage.getItem("aquasense-admin");

    // Any admin account created in signup.html may enter this page.
    if (!signedInAdmin) {
      window.location.replace("login.html");
      return;
    }

    // Logging out clears the admin session and returns to the login page.
    document.getElementById("admin-pill").addEventListener("click", function () {
      sessionStorage.removeItem("aquasense-admin");
      window.location.href = "login.html";
    });
  })();

  /* DATA: edit this list to change the tanks */
  const tanks = [
    { id: 'TNK-01', name: 'North Rooftop', pct: 50, vol: '7,500 / 15,000 L', level: 'Medium' },
    { id: 'TNK-02', name: 'South Cistern', pct: 22, vol: '4,400 / 20,000 L', level: 'Low' },
    { id: 'TNK-03', name: 'East Reserve',  pct: 74, vol: '8,880 / 12,000 L', level: 'Medium' },
    { id: 'TNK-05', name: 'Main Sump',     pct: 8,  vol: '800 / 10,000 L',   level: 'Critical' },
  ];

  /* RENDER: build one card per tank */
  document.getElementById('tanks').innerHTML = tanks.map(t => `
    <article class="card tank-card">
      <div class="tank"><div class="water" style="--level:${t.pct}%"></div></div>
      <div class="tank-info">
        <div class="tank-top">
          <small>${t.id}</small>
          <span class="badge ${t.level.toLowerCase()}">${t.level}</span>
        </div>
        <h3>${t.name}</h3>
        <div class="pct">${t.pct}%</div>
        <div class="vol">${t.vol}</div>
        <div class="actions">
          <button class="btn">Edit</button>
          <button class="btn danger">Remove</button>
        </div>
      </div>
    </article>`).join('');
