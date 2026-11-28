<?php require_once __DIR__ . '/partials/icons.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title>Careers – BoardNest | Become a Field Agent</title>
  <meta name="description" content="Join BoardNest as a Field Agent. Audit student accommodations, earn competitive payouts, and help make student housing safer across Sri Lanka.">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Outfit:wght@700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="../assets/css/field_agent.css">

</head>
<body class="fa-dashboard-body">

  <!-- Navbar — same as dashboard -->
  <header class="navbar-custom">
    <a href="../../index.html" class="navbar-brand-custom">BoardNest</a>
    <div class="careers-page-nav-links">
      <a href="../../index.html" class="careers-page-nav-link">Home</a>
    </div>
  </header>

  <main class="fa-careers-main">

    <!-- Hero Banner — same gradient as dashboard hero-banner-card -->
    <div class="hero-banner-card fa-careers-hero">
      <div class="careers-page-badge">
        <span class="careers-page-badge-dot"></span>
        NOW RECRUITING FIELD AGENTS
      </div>
      <h1 id="careers-heading" class="careers-page-hero-h1">
        Audit Student Homes.<br>Earn on Your Terms.
      </h1>
      <p class="careers-page-hero-sub">Keep Campus Communities Safe.</p>
      <p class="careers-page-hero-desc">
        Transform how students find housing. Become an official BoardNest Field Agent
        to perform live property audits, verify safety standards, and earn competitive
        payouts on your own schedule.
      </p>
      <a href="register.php" class="careers-page-hero-cta">
        Apply to be a Field Agent &rarr;
      </a>
    </div>

    <!-- Stats Row -->
    <div class="metrics-stats-grid careers-stats-grid">
      <div class="metric-card-box careers-stat-card">
        <div class="metric-card-number careers-stat-number">500+</div>
        <div class="metric-card-title careers-stat-label">Active Agents</div>
      </div>
      <div class="metric-card-box careers-stat-card">
        <div class="metric-card-number careers-stat-number">10k+</div>
        <div class="metric-card-title careers-stat-label">Properties Verified</div>
      </div>
      <div class="metric-card-box careers-stat-card">
        <div class="metric-card-number careers-stat-number">50+</div>
        <div class="metric-card-title careers-stat-label">Cities Covered</div>
      </div>
      <div class="metric-card-box careers-stat-card">
        <div class="metric-card-number careers-stat-number">4.9/5</div>
        <div class="metric-card-title careers-stat-label">Agent Satisfaction</div>
      </div>
    </div>

    <!-- Why Become a Field Agent -->
    <h2 class="careers-page-section-heading">Why Become a Field Agent?</h2>
    <p class="careers-page-section-sub">Empower yourself with flexible work that makes a real difference in the student community.</p>

    <div class="careers-page-cards-grid">

      <!-- Card 1 -->
      <div class="step-card">
        <div class="step-header">
          <div class="step-icon-badge"><?php echo fa_icon('clock', '', 20, '#6366f1'); ?></div>
          <div>
            <p class="step-title">Flexible Schedule</p>
            <p class="step-desc">Work on your own terms</p>
          </div>
        </div>
        <p class="fa-careers-card-text">
          Take on verification tasks and audits at times that suit you. You are in total control of your time, fitting audits around your life.
        </p>
      </div>

      <!-- Card 2 -->
      <div class="step-card step-card--warm">
        <div class="step-header">
          <div class="step-icon-badge"><?php echo fa_icon('dollar', '', 20, '#f59e0b'); ?></div>
          <div>
            <p class="step-title">Earn per Audit</p>
            <p class="step-desc">Transparent weekly payouts</p>
          </div>
        </div>
        <p class="fa-careers-card-text">
          Get paid for every physical property verification and dispute resolution report you submit. Transparent pricing, weekly payouts.
        </p>
      </div>

      <!-- Card 3 -->
      <div class="step-card">
        <div class="step-header">
          <div class="step-icon-badge"><?php echo fa_icon('shield', '', 20, '#10b981'); ?></div>
          <div>
            <p class="step-title">Community Impact</p>
            <p class="step-desc">Be the trusted local agent</p>
          </div>
        </div>
        <p class="fa-careers-card-text">
          Ensure student housing is safe and secure. Be the trusted local agent for university students navigating new cities.
        </p>
      </div>

    </div>

    <!-- CTA Block -->
    <div class="hero-banner-card careers-page-cta-block">
      <div>
        <h2 class="careers-page-cta-h2">Ready to Join the Network?</h2>
        <p class="careers-page-cta-p">Start your journey today and become a vital part of making student housing safer and more reliable.</p>
      </div>
      <a href="register.php" class="careers-page-cta-btn">
        Apply to be a Field Agent &rarr;
      </a>
    </div>

  </main>

  <!-- Footer -->
  <footer class="careers-page-footer">
    <div class="careers-page-footer-brand">
      <span class="navbar-brand-custom">BoardNest</span>
      <a href="mailto:hello@boardnest.com">hello@boardnest.com</a>
      <a href="tel:+94254337895">+94 25 433 78 95</a>
      <p>&copy; 2026 BoardNest. All rights reserved.</p>
    </div>
    <div class="careers-page-footer-links">
      <div>
        <h3>Legal</h3>
        <a href="#">Terms of Service</a>
        <a href="#">Privacy Policy</a>
        <a href="#">Data Processing</a>
        <a href="#">Cookies</a>
      </div>
      <div>
        <h3>Platform</h3>
        <a href="../../index.html#explore">Explore</a>
        <a href="#">Careers</a>
        <a href="#">Plans &amp; Pricing</a>
      </div>
    </div>
  </footer>

</body>
</html>
