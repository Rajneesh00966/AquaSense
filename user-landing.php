
<?php
session_start();

if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'user'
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
<title>AquaSense - My Water</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@700;800&display=swap" rel="stylesheet">

<link rel="stylesheet" href="user-landing.css">
</head>

<body>

<header>

  <div class="logo">
    <svg width="16" height="18" viewBox="0 0 16 18">
      <path d="M8 0C8 0 0 8 0 12a8 8 0 0016 0C16 8 8 0 8 0z" fill="#fff"/>
    </svg>
  </div>

  <div class="brand">
    <b>AquaSense</b>
    <span>My Water</span>
  </div>

  <nav>
    <a class="active" href="#">My Tanks</a>
    <a href="#usage">Usage</a>
    <a href="#alerts">Alerts</a>
  </nav>

  <div class="spacer"></div>

  <button class="pill" id="user-pill" type="button" title="Log out">Logout</button>
  <button class="pill white">Alerts (2)</button>

</header>

<!-- HERO -->

<section class="card hero">

  <div class="hero-content">
    <h1 id="user-greeting">Good afternoon, Rajneesh</h1>

    <p>
      3 tanks assigned to you.
      Updated <span id="clock">--:--:--</span>.
    </p>
  </div>

  <div class="total">
    <div class="num">20,780 L</div>
    <small>Available, about 6 days left</small>
  </div>

  <svg class="wave" viewBox="0 0 1100 80" preserveAspectRatio="none" aria-hidden="true">
    <path
      d="M0 22C150 0 250 6 400 28S650 30 780 8 1000 14 1100 28V80H0Z"
      fill="#d1ecfa"
    />

    <path
      d="M0 34C150 14 250 20 400 38S650 40 780 20 1000 24 1100 38V80H0Z"
      fill="#9fc3f5"
    />
  </svg>

</section>

<!-- TANKS -->

<section class="tanks" id="tanks"></section>

<!-- NOTIFICATIONS -->
<section class="dashboard-section">
    <h2>Notifications</h2>

    <div id="notificationSummary"></div>

    <div id="notificationList">
        Loading notifications...
    </div>
</section>


<!-- LOWER DASHBOARD -->

<section class="lower">

  <article class="card usage" id="usage">

    <div class="usage-head">
      <h3>Usage this week</h3>
      <span>Read only</span>
    </div>

    <svg viewBox="0 0 580 190" preserveAspectRatio="none" aria-label="Weekly water usage chart">
      <path
        d="M40 58L130 44 220 80 310 48 400 90 490 72 580 96V170H40Z"
        fill="#cce9fa"
      />

      <path
        d="M40 58L130 44 220 80 310 48 400 90 490 72 580 96"
        fill="none"
        stroke="#0584c9"
        stroke-width="2.5"
        stroke-linejoin="round"
      />
    </svg>

  </article>

  <div class="side">

    <article class="card goal">

      <h3>Daily goal</h3>

      <p>1,240 of 1,500 L used</p>

      <div class="bar">
        <i style="width:82.67%"></i>
      </div>

      <button class="btn primary" id="savingTips">
        Saving tips
      </button>

    </article>

    <article class="card alerts" id="alerts">

      <h3>Alerts</h3>

      <div class="note red">
        Main Sump is almost empty.
      </div>

      <div class="note yellow">
        South Cistern is low at 22%.
      </div>

      <button class="btn" id="reportIssue">
        Report a leak or issue
      </button>

    </article>

  </div>

</section>

<script src="user-landing.js"></script>

</body>
</html>
