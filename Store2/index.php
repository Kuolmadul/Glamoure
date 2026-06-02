<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/include/helpers.php';

$page_title = 'GlamourStore';
require_once __DIR__ . '/include/header.php';
?>

<style>
  @import url('https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;1,400&family=DM+Sans:wght@300;400;500&display=swap');

  .gs-home {
    font-family: 'DM Sans', sans-serif;
    background: #0a0a0a;
    color: #f0ece4;
    overflow-x: hidden;
    display: flex;
    flex-direction: column;
    align-items: center;
  }

  .gs-home::before {
    content: '';
    position: fixed;
    inset: 0;
    background:
      radial-gradient(ellipse 70% 45% at 50% 0%, rgba(212,165,66,0.08) 0%, transparent 65%),
      radial-gradient(ellipse 35% 25% at 85% 75%, rgba(212,165,66,0.03) 0%, transparent 50%);
    pointer-events: none;
    z-index: 0;
  }

  .gs-inner {
    width: 100%;
    max-width: 860px;
    padding: 0 2rem;
    position: relative;
    z-index: 1;
  }

  /* ── Marquee ── */
  .gs-marquee-wrap {
    width: 100%;
    border-bottom: 0.5px solid rgba(212,165,66,0.12);
    border-top: 0.5px solid rgba(212,165,66,0.12);
    overflow: hidden;
    padding: 0.6rem 0;
    position: relative;
    z-index: 1;
    background: rgba(212,165,66,0.03);
  }

  .gs-marquee {
    display: flex;
    gap: 0;
    animation: gsScroll 22s linear infinite;
    white-space: nowrap;
  }

  .gs-marquee-inner {
    display: flex;
    gap: 0;
    flex-shrink: 0;
  }

  .gs-marquee span {
    font-size: 0.67rem;
    font-weight: 500;
    letter-spacing: 0.18em;
    text-transform: uppercase;
    color: rgba(212,165,66,0.55);
    padding: 0 2rem;
  }

  .gs-marquee span.dot {
    color: rgba(212,165,66,0.25);
    padding: 0;
    letter-spacing: 0;
  }

  @keyframes gsScroll {
    from { transform: translateX(0); }
    to   { transform: translateX(-50%); }
  }

  /* ── Hero ── */
  .gs-hero {
    padding: 5.5rem 0 4rem;
    text-align: center;
  }

  .gs-eyebrow {
    font-size: 0.67rem;
    font-weight: 500;
    letter-spacing: 0.22em;
    text-transform: uppercase;
    color: #D4A542;
    margin-bottom: 1.4rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.65rem;
  }
  .gs-eyebrow::before,
  .gs-eyebrow::after {
    content: '';
    width: 32px;
    height: 0.5px;
    background: rgba(212,165,66,0.5);
  }

  .gs-hero h1 {
    font-family: 'Playfair Display', serif;
    font-size: clamp(2.5rem, 6vw, 3.8rem);
    font-weight: 700;
    line-height: 1.06;
    margin: 0 auto 1.25rem;
    color: #f0ece4;
    max-width: 680px;
  }
  .gs-hero h1 em {
    font-style: italic;
    color: #D4A542;
  }

  .gs-hero-sub {
    font-size: 1rem;
    color: rgba(240,236,228,0.5);
    font-weight: 300;
    max-width: 480px;
    margin: 0 auto 2.75rem;
    line-height: 1.75;
  }

  .gs-cta-group {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.85rem;
    flex-wrap: wrap;
  }

  .gs-btn-primary {
    background: #D4A542;
    color: #0a0a0a;
    border: none;
    padding: 0.75rem 1.9rem;
    border-radius: 100px;
    font-size: 0.9rem;
    font-weight: 500;
    font-family: 'DM Sans', sans-serif;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    transition: background 0.2s, transform 0.15s;
  }
  .gs-btn-primary:hover { background: #e6b84a; transform: translateY(-1px); }

  .gs-btn-ghost {
    background: transparent;
    color: rgba(240,236,228,0.6);
    border: 0.5px solid rgba(240,236,228,0.18);
    padding: 0.75rem 1.9rem;
    border-radius: 100px;
    font-size: 0.9rem;
    font-weight: 400;
    font-family: 'DM Sans', sans-serif;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    transition: all 0.2s;
  }
  .gs-btn-ghost:hover { border-color: rgba(212,165,66,0.5); color: #f0ece4; }

  /* Logged-in welcome */
  .gs-welcome {
    display: inline-flex;
    align-items: center;
    gap: 0.6rem;
    background: rgba(212,165,66,0.07);
    border: 0.5px solid rgba(212,165,66,0.2);
    border-radius: 100px;
    padding: 0.5rem 1.25rem;
    font-size: 0.83rem;
    color: rgba(240,236,228,0.7);
    margin-bottom: 1.25rem;
  }
  .gs-welcome strong { color: #D4A542; font-weight: 500; }

  /* ── Stats ── */
  .gs-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1px;
    background: rgba(212,165,66,0.1);
    border: 0.5px solid rgba(212,165,66,0.1);
    border-radius: 14px;
    overflow: hidden;
    margin: 4rem 0;
  }

  .gs-stat {
    background: #0e0e0e;
    padding: 1.75rem 1.25rem;
    text-align: center;
    transition: background 0.2s;
  }
  .gs-stat:hover { background: #131313; }

  .gs-stat-number {
    font-family: 'Playfair Display', serif;
    font-size: 2.3rem;
    font-weight: 700;
    color: #D4A542;
    line-height: 1;
    margin-bottom: 0.45rem;
  }

  .gs-stat-label {
    font-size: 0.72rem;
    color: rgba(240,236,228,0.38);
    letter-spacing: 0.09em;
    text-transform: uppercase;
    font-weight: 400;
  }

  /* ── Section heading ── */
  .gs-section-title {
    text-align: center;
    margin-bottom: 2.25rem;
  }
  .gs-section-title h2 {
    font-family: 'Playfair Display', serif;
    font-size: 1.75rem;
    font-weight: 700;
    color: #f0ece4;
    margin: 0 0 0.5rem;
  }
  .gs-section-title p {
    font-size: 0.88rem;
    color: rgba(240,236,228,0.38);
    margin: 0;
    font-weight: 300;
  }

  /* ── Feature cards ── */
  .gs-features {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 1px;
    background: rgba(212,165,66,0.1);
    border: 0.5px solid rgba(212,165,66,0.1);
    border-radius: 14px;
    overflow: hidden;
    margin-bottom: 5rem;
  }

  .gs-feature {
    background: #0e0e0e;
    padding: 2rem 1.75rem;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    gap: 0.8rem;
    transition: background 0.2s;
  }
  .gs-feature:hover { background: #141414; }

  .gs-feature-icon {
    width: 46px;
    height: 46px;
    border-radius: 12px;
    background: rgba(212,165,66,0.07);
    border: 0.5px solid rgba(212,165,66,0.22);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #D4A542;
    margin-bottom: 0.25rem;
  }
  .gs-feature-icon svg { width: 20px; height: 20px; }

  .gs-feature-tag {
    font-size: 0.65rem;
    font-weight: 500;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: rgba(240,236,228,0.3);
  }

  .gs-feature h3 {
    font-size: 0.97rem;
    font-weight: 500;
    color: #f0ece4;
    margin: 0;
  }

  .gs-feature p {
    font-size: 0.84rem;
    line-height: 1.65;
    color: rgba(240,236,228,0.52);
    font-weight: 300;
    margin: 0;
  }

  /* ── How it works ── */
  .gs-steps-section {
    margin-bottom: 5rem;
  }

  .gs-steps {
    border: 0.5px solid rgba(212,165,66,0.1);
    border-radius: 14px;
    overflow: hidden;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
  }

  .gs-step {
    background: #0e0e0e;
    padding: 2.25rem 1.5rem;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    position: relative;
    transition: background 0.2s;
  }
  .gs-step:hover { background: #141414; }

  .gs-step:not(:last-child) {
    border-right: 0.5px solid rgba(212,165,66,0.08);
  }

  .gs-step-num {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    border: 0.5px solid rgba(212,165,66,0.35);
    background: rgba(212,165,66,0.06);
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: 'Playfair Display', serif;
    font-size: 0.95rem;
    font-weight: 700;
    color: #D4A542;
    margin-bottom: 1.1rem;
  }

  .gs-step h4 {
    font-size: 0.9rem;
    font-weight: 500;
    color: #f0ece4;
    margin: 0 0 0.4rem;
  }

  .gs-step p {
    font-size: 0.78rem;
    color: rgba(240,236,228,0.42);
    font-weight: 300;
    line-height: 1.6;
    margin: 0;
  }

  /* ── Bottom CTA ── */
  .gs-bottom-cta {
    margin-bottom: 5rem;
    border: 0.5px solid rgba(212,165,66,0.15);
    border-radius: 16px;
    background: linear-gradient(135deg, #111 0%, #0e0e0e 100%);
    padding: 3.5rem 2rem;
    text-align: center;
    position: relative;
    overflow: hidden;
  }

  .gs-bottom-cta::before {
    content: '';
    position: absolute;
    top: -40%;
    left: 50%;
    transform: translateX(-50%);
    width: 60%;
    height: 200%;
    background: radial-gradient(ellipse, rgba(212,165,66,0.06) 0%, transparent 65%);
    pointer-events: none;
  }

  .gs-bottom-cta h2 {
    font-family: 'Playfair Display', serif;
    font-size: clamp(1.6rem, 3.5vw, 2.2rem);
    font-weight: 700;
    color: #f0ece4;
    margin: 0 0 0.85rem;
    position: relative;
  }
  .gs-bottom-cta h2 em {
    font-style: italic;
    color: #D4A542;
  }

  .gs-bottom-cta p {
    font-size: 0.92rem;
    color: rgba(240,236,228,0.45);
    font-weight: 300;
    margin: 0 auto 2rem;
    max-width: 380px;
    line-height: 1.7;
    position: relative;
  }

  .gs-bottom-cta .gs-cta-group {
    position: relative;
  }

  /* ── Divider ── */
  .gs-divider {
    width: 100%;
    max-width: 860px;
    height: 0.5px;
    background: linear-gradient(90deg, transparent, rgba(212,165,66,0.18), transparent);
    position: relative;
    z-index: 1;
  }

  /* ── Footer ── */
  .gs-footer {
    width: 100%;
    max-width: 860px;
    padding: 1.5rem 2rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 1.25rem;
    position: relative;
    z-index: 1;
    flex-wrap: wrap;
  }

  .gs-footer p {
    font-size: 0.73rem;
    color: rgba(240,236,228,0.22);
    margin: 0;
    letter-spacing: 0.02em;
  }

  .gs-live-badge {
    display: flex;
    align-items: center;
    gap: 0.4rem;
    background: rgba(212,165,66,0.06);
    border: 0.5px solid rgba(212,165,66,0.14);
    border-radius: 100px;
    padding: 0.3rem 0.85rem;
    font-size: 0.67rem;
    color: rgba(212,165,66,0.65);
    letter-spacing: 0.07em;
  }

  .gs-live-dot {
    width: 5px;
    height: 5px;
    border-radius: 50%;
    background: #D4A542;
    animation: gsPulse 2s infinite;
  }

  @keyframes gsPulse {
    0%, 100% { opacity: 1; transform: scale(1); }
    50%       { opacity: 0.4; transform: scale(0.7); }
  }

  @media (max-width: 600px) {
    .gs-stats { grid-template-columns: 1fr; }
    .gs-steps { grid-template-columns: 1fr; }
    .gs-step:not(:last-child) { border-right: none; border-bottom: 0.5px solid rgba(212,165,66,0.08); }
  }
</style>

<div class="gs-home">

  <!-- Category marquee -->
  <div class="gs-marquee-wrap">
    <div class="gs-marquee">
      <div class="gs-marquee-inner">
        <span>Dresses</span><span class="dot">&bull;</span>
        <span>Tops</span><span class="dot">&bull;</span>
        <span>Trousers</span><span class="dot">&bull;</span>
        <span>Shoes</span><span class="dot">&bull;</span>
        <span>Handbags</span><span class="dot">&bull;</span>
        <span>Accessories</span><span class="dot">&bull;</span>
        <span>Knitwear</span><span class="dot">&bull;</span>
        <span>Activewear</span><span class="dot">&bull;</span>
        <span>Outerwear</span><span class="dot">&bull;</span>
        <span>Swimwear</span><span class="dot">&bull;</span>
        <span>Lingerie</span><span class="dot">&bull;</span>
        <span>Kids Fashion</span><span class="dot">&bull;</span>
        <span>Menswear</span><span class="dot">&bull;</span>
        <span>Jewellery</span><span class="dot">&bull;</span>
      </div>
      <!-- Duplicate for seamless loop -->
      <div class="gs-marquee-inner" aria-hidden="true">
        <span>Dresses</span><span class="dot">&bull;</span>
        <span>Tops</span><span class="dot">&bull;</span>
        <span>Trousers</span><span class="dot">&bull;</span>
        <span>Shoes</span><span class="dot">&bull;</span>
        <span>Handbags</span><span class="dot">&bull;</span>
        <span>Accessories</span><span class="dot">&bull;</span>
        <span>Knitwear</span><span class="dot">&bull;</span>
        <span>Activewear</span><span class="dot">&bull;</span>
        <span>Outerwear</span><span class="dot">&bull;</span>
        <span>Swimwear</span><span class="dot">&bull;</span>
        <span>Lingerie</span><span class="dot">&bull;</span>
        <span>Kids Fashion</span><span class="dot">&bull;</span>
        <span>Menswear</span><span class="dot">&bull;</span>
        <span>Jewellery</span><span class="dot">&bull;</span>
      </div>
    </div>
  </div>

  <!-- Hero -->
  <div class="gs-inner">
    <section class="gs-hero">

      <?php if (is_logged_in()): ?>
        <div class="gs-welcome">
          <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#D4A542" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          Welcome back &mdash; <strong>
            <?php if (current_role() === 'admin'): ?>Admin<?php elseif (current_role() === 'supplier'): ?>Supplier<?php else: ?>Retailer<?php endif; ?>
          </strong>
        </div>
      <?php endif; ?>

      <div class="gs-eyebrow">Wholesale Marketplace</div>

      <h1>Luxury bulk fashion,<br><em>built for speed.</em></h1>

      <p class="gs-hero-sub">
        Discover verified suppliers, build a bulk cart, and place wholesale
        orders &mdash; secure checkout via M-Pesa.
      </p>

      <div class="gs-cta-group">
        <?php if (is_logged_in()): ?>
          <?php if (current_role() === 'admin'): ?>
            <a class="gs-btn-primary" href="<?= html(BASE_URL) ?>/admin/dashboard.php">
              Go to Dashboard
              <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
            </a>
          <?php elseif (current_role() === 'supplier'): ?>
            <a class="gs-btn-primary" href="<?= html(BASE_URL) ?>/supplier/dashboard.php">
              Go to Dashboard
              <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
            </a>
          <?php else: ?>
            <a class="gs-btn-primary" href="<?= html(BASE_URL) ?>/retailer/dashboard.php">
              Go to Dashboard
              <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
            </a>
            <a class="gs-btn-ghost" href="<?= html(BASE_URL) ?>/suppliers.php">Browse suppliers</a>
          <?php endif; ?>
        <?php else: ?>
          <a class="gs-btn-primary" href="<?= html(BASE_URL) ?>/auth/register.php">
            Get started free
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
          </a>
          <a class="gs-btn-ghost" href="<?= html(BASE_URL) ?>/auth/login.php">Log in</a>
        <?php endif; ?>
      </div>
    </section>

    <!-- Stats -->
    <div class="gs-stats">
      <div class="gs-stat">
        <div class="gs-stat-number">500+</div>
        <div class="gs-stat-label">Verified Suppliers</div>
      </div>
      <div class="gs-stat">
        <div class="gs-stat-number">12K+</div>
        <div class="gs-stat-label">Active Retailers</div>
      </div>
      <div class="gs-stat">
        <div class="gs-stat-number">99.9%</div>
        <div class="gs-stat-label">Payment Uptime</div>
      </div>
    </div>

    <!-- Features -->
    <div class="gs-section-title">
      <h2>Built for wholesale</h2>
      <p>Everything you need to source, order, and pay &mdash; in one place.</p>
    </div>

    <div class="gs-features">

      <div class="gs-feature">
        <div class="gs-feature-icon">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
            <circle cx="9" cy="7" r="4"/>
            <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
          </svg>
        </div>
        <div class="gs-feature-tag">Access</div>
        <h3>Role-based access</h3>
        <p>Retailers, suppliers, and admins each see the tools they need &mdash; nothing more, nothing less.</p>
      </div>

      <div class="gs-feature">
        <div class="gs-feature-icon">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
            <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
          </svg>
        </div>
        <div class="gs-feature-tag">Orders</div>
        <h3>Bulk cart reliability</h3>
        <p>Add, update, and checkout bulk items with consistent totals and stable actions every time.</p>
      </div>

      <div class="gs-feature">
        <div class="gs-feature-icon">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <rect x="5" y="2" width="14" height="20" rx="2" ry="2"/>
            <line x1="12" y1="18" x2="12.01" y2="18"/>
          </svg>
        </div>
        <div class="gs-feature-tag">Payments</div>
        <h3>M-Pesa verification</h3>
        <p>STK Push plus callback updates payments and clears cart automatically after successful confirmation.</p>
      </div>

      <div class="gs-feature">
        <div class="gs-feature-icon">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
          </svg>
        </div>
        <div class="gs-feature-tag">Trust</div>
        <h3>Verified suppliers only</h3>
        <p>Every supplier is manually vetted before going live. No ghost listings, no middlemen.</p>
      </div>

    </div>

    <!-- How it works -->
    <div class="gs-steps-section">
      <div class="gs-section-title">
        <h2>How it works</h2>
        <p>Up and running in four simple steps.</p>
      </div>
      <div class="gs-steps">
        <div class="gs-step">
          <div class="gs-step-num">1</div>
          <h4>Register</h4>
          <p>Create your free retailer or supplier account in under 2 minutes.</p>
        </div>
        <div class="gs-step">
          <div class="gs-step-num">2</div>
          <h4>Browse</h4>
          <p>Explore thousands of wholesale listings from verified fashion suppliers.</p>
        </div>
        <div class="gs-step">
          <div class="gs-step-num">3</div>
          <h4>Pay via M-Pesa</h4>
          <p>Confirm your order with a secure STK Push straight to your phone.</p>
        </div>
        <div class="gs-step">
          <div class="gs-step-num">4</div>
          <h4>Delivered</h4>
          <p>Track your order and receive your stock ready to sell.</p>
        </div>
      </div>
    </div>

    <!-- Bottom CTA (guests only) -->
    <?php if (!is_logged_in()): ?>
    <div class="gs-bottom-cta">
      <h2>Ready to stock your <em>store?</em></h2>
      <p>Join thousands of retailers already sourcing wholesale fashion on GlamourStore.</p>
      <div class="gs-cta-group">
        <a class="gs-btn-primary" href="<?= html(BASE_URL) ?>/auth/register.php">
          Create free account
          <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
        </a>
        <a class="gs-btn-ghost" href="<?= html(BASE_URL) ?>/about.php">Learn more</a>
      </div>
    </div>
    <?php endif; ?>

  </div><!-- /.gs-inner -->

  <div style="padding-bottom:3rem"></div>

</div>

<?php require_once __DIR__ . '/templates/bottom_bar.php'; ?>
</body>
</html>