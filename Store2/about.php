<?php
require_once __DIR__ . '/include/helpers.php';
$page_title = 'About';
require_once __DIR__ . '/include/header.php';
?>

<style>
  @import url('https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;1,400&family=DM+Sans:wght@300;400;500&display=swap');

  .about-page {
    font-family: 'DM Sans', sans-serif;
    background: #0a0a0a;
    color: #f0ece4;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    align-items: center;
    overflow-x: hidden;
    position: relative;
  }

  .about-page::before {
    content: '';
    position: fixed;
    inset: 0;
    background:
      radial-gradient(ellipse 70% 50% at 50% 0%, rgba(212,165,66,0.07) 0%, transparent 60%),
      radial-gradient(ellipse 40% 30% at 80% 80%, rgba(212,165,66,0.03) 0%, transparent 50%);
    pointer-events: none;
    z-index: 0;
  }

  .about-inner {
    width: 100%;
    max-width: 840px;
    padding: 0 2rem;
    position: relative;
    z-index: 1;
  }

  /* ── Hero ── */
  .about-hero {
    padding: 6rem 0 4rem;
    text-align: center;
  }

  .about-eyebrow {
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
  .about-eyebrow::before,
  .about-eyebrow::after {
    content: '';
    width: 28px;
    height: 0.5px;
    background: rgba(212,165,66,0.55);
  }

  .about-heading {
    font-family: 'Playfair Display', serif;
    font-size: clamp(2.4rem, 5.5vw, 3.6rem);
    font-weight: 700;
    line-height: 1.08;
    margin: 0 auto 1.25rem;
    color: #f0ece4;
  }
  .about-heading em {
    font-style: italic;
    color: #D4A542;
  }

  .about-mission {
    font-size: 1rem;
    color: rgba(240,236,228,0.5);
    font-weight: 300;
    max-width: 460px;
    margin: 0 auto 3rem;
    line-height: 1.75;
  }

  .about-cta-group {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.85rem;
    flex-wrap: wrap;
  }

  .btn-primary {
    background: #D4A542;
    color: #0a0a0a;
    border: none;
    padding: 0.7rem 1.75rem;
    border-radius: 100px;
    font-size: 0.875rem;
    font-weight: 500;
    font-family: 'DM Sans', sans-serif;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    transition: background 0.2s, transform 0.15s;
  }
  .btn-primary:hover { background: #e6b84a; transform: translateY(-1px); }

  .btn-ghost {
    background: transparent;
    color: rgba(240,236,228,0.65);
    border: 0.5px solid rgba(240,236,228,0.2);
    padding: 0.7rem 1.75rem;
    border-radius: 100px;
    font-size: 0.875rem;
    font-weight: 400;
    font-family: 'DM Sans', sans-serif;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    transition: all 0.2s;
  }
  .btn-ghost:hover { border-color: rgba(212,165,66,0.5); color: #f0ece4; }

  /* ── Stats strip ── */
  .about-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1px;
    background: rgba(212,165,66,0.1);
    border: 0.5px solid rgba(212,165,66,0.1);
    border-radius: 14px;
    overflow: hidden;
    margin: 4rem 0;
  }

  .about-stat {
    background: #0e0e0e;
    padding: 1.75rem 1.5rem;
    text-align: center;
  }

  .about-stat-number {
    font-family: 'Playfair Display', serif;
    font-size: 2.2rem;
    font-weight: 700;
    color: #D4A542;
    line-height: 1;
    margin-bottom: 0.4rem;
  }

  .about-stat-label {
    font-size: 0.75rem;
    color: rgba(240,236,228,0.4);
    letter-spacing: 0.08em;
    text-transform: uppercase;
    font-weight: 400;
  }

  /* ── Section title ── */
  .about-section-title {
    text-align: center;
    margin-bottom: 2.25rem;
  }
  .about-section-title h2 {
    font-family: 'Playfair Display', serif;
    font-size: 1.7rem;
    font-weight: 700;
    color: #f0ece4;
    margin: 0 0 0.5rem;
  }
  .about-section-title p {
    font-size: 0.88rem;
    color: rgba(240,236,228,0.4);
    margin: 0;
    font-weight: 300;
  }

  /* ── Feature cards ── */
  .about-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 1px;
    background: rgba(212,165,66,0.1);
    border: 0.5px solid rgba(212,165,66,0.1);
    border-radius: 14px;
    overflow: hidden;
    margin-bottom: 5rem;
  }

  .about-card {
    background: #0e0e0e;
    padding: 2rem 1.75rem;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    gap: 0.8rem;
    transition: background 0.2s;
  }
  .about-card:hover { background: #141414; }

  .about-card-icon {
    width: 44px;
    height: 44px;
    border-radius: 11px;
    background: rgba(212,165,66,0.07);
    border: 0.5px solid rgba(212,165,66,0.22);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #D4A542;
    margin-bottom: 0.3rem;
  }
  .about-card-icon svg { width: 19px; height: 19px; }

  .about-card-label {
    font-size: 0.67rem;
    font-weight: 500;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: rgba(240,236,228,0.32);
  }

  .about-card-title {
    font-size: 0.95rem;
    font-weight: 500;
    color: #f0ece4;
    margin: 0;
  }

  .about-card-text {
    font-size: 0.85rem;
    line-height: 1.65;
    color: rgba(240,236,228,0.55);
    font-weight: 300;
    margin: 0;
  }

  /* ── How it works ── */
  .about-steps {
    margin-bottom: 5rem;
  }

  .about-steps-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 0;
    position: relative;
  }

  .about-step {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    padding: 2rem 1rem;
    position: relative;
  }

  .about-step:not(:last-child)::after {
    content: '';
    position: absolute;
    right: 0;
    top: 50%;
    transform: translateY(-50%);
    width: 0.5px;
    height: 50%;
    background: rgba(212,165,66,0.15);
  }

  .about-step-num {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    border: 0.5px solid rgba(212,165,66,0.35);
    background: rgba(212,165,66,0.06);
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: 'Playfair Display', serif;
    font-size: 1rem;
    font-weight: 700;
    color: #D4A542;
    margin-bottom: 1rem;
  }

  .about-step-title {
    font-size: 0.88rem;
    font-weight: 500;
    color: #f0ece4;
    margin: 0 0 0.4rem;
  }

  .about-step-text {
    font-size: 0.78rem;
    color: rgba(240,236,228,0.45);
    font-weight: 300;
    line-height: 1.6;
    margin: 0;
  }

  .about-steps-border {
    border: 0.5px solid rgba(212,165,66,0.1);
    border-radius: 14px;
    overflow: hidden;
  }

  /* ── Divider ── */
  .about-divider {
    width: 100%;
    max-width: 840px;
    height: 0.5px;
    background: linear-gradient(90deg, transparent, rgba(212,165,66,0.2), transparent);
    position: relative;
    z-index: 1;
  }

  /* ── Social ── */
  .about-social {
    padding: 3.5rem 0;
    text-align: center;
  }

  .about-social-label {
    font-size: 0.67rem;
    font-weight: 500;
    letter-spacing: 0.18em;
    text-transform: uppercase;
    color: rgba(240,236,228,0.28);
    margin-bottom: 1.4rem;
  }

  .about-social-icons {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.85rem;
    flex-wrap: wrap;
  }

  .about-social-link {
    width: 46px;
    height: 46px;
    border-radius: 12px;
    border: 0.5px solid rgba(212,165,66,0.15);
    background: rgba(212,165,66,0.04);
    display: flex;
    align-items: center;
    justify-content: center;
    color: rgba(240,236,228,0.4);
    text-decoration: none;
    transition: all 0.22s ease;
  }
  .about-social-link:hover {
    border-color: rgba(212,165,66,0.55);
    background: rgba(212,165,66,0.1);
    color: #D4A542;
    transform: translateY(-3px);
  }
  .about-social-link svg {
    width: 17px;
    height: 17px;
    fill: currentColor;
  }

  /* ── Footer ── */
  .about-footer {
    width: 100%;
    max-width: 840px;
    padding: 1.5rem 2rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 1.25rem;
    border-top: 0.5px solid rgba(212,165,66,0.08);
    position: relative;
    z-index: 1;
    flex-wrap: wrap;
  }

  .about-footer p {
    font-size: 0.73rem;
    color: rgba(240,236,228,0.25);
    margin: 0;
    letter-spacing: 0.02em;
  }

  .about-live-badge {
    display: flex;
    align-items: center;
    gap: 0.4rem;
    background: rgba(212,165,66,0.06);
    border: 0.5px solid rgba(212,165,66,0.15);
    border-radius: 100px;
    padding: 0.3rem 0.85rem;
    font-size: 0.67rem;
    color: rgba(212,165,66,0.7);
    letter-spacing: 0.07em;
  }

  .about-live-dot {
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
    .about-stats { grid-template-columns: 1fr; }
    .about-step:not(:last-child)::after { display: none; }
    .about-steps-grid { gap: 1px; background: rgba(212,165,66,0.1); }
  }
</style>

<div class="about-page">

  <!-- ── Hero ── -->
  <div class="about-inner">
    <section class="about-hero">
      <div class="about-eyebrow">About GlamourStore</div>
      <h1 class="about-heading">
        Fashion wholesale,<br><em>reimagined</em> for Africa.
      </h1>
      <p class="about-mission">
        We connect ambitious retailers with verified fashion suppliers across Kenya and beyond &mdash;
        making bulk buying faster, safer, and fully mobile-first.
      </p>
      <div class="about-cta-group">
        <a href="register.php" class="btn-primary">
          Get started free
          <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
        </a>
        <a href="suppliers.php" class="btn-ghost">Browse suppliers</a>
      </div>
    </section>

    <!-- ── Stats ── -->
    <div class="about-stats">
      <div class="about-stat">
        <div class="about-stat-number">500+</div>
        <div class="about-stat-label">Verified Suppliers</div>
      </div>
      <div class="about-stat">
        <div class="about-stat-number">12K+</div>
        <div class="about-stat-label">Active Retailers</div>
      </div>
      <div class="about-stat">
        <div class="about-stat-number">99.9%</div>
        <div class="about-stat-label">Payment Uptime</div>
      </div>
    </div>

    <!-- ── Why GlamourStore ── -->
    <div class="about-section-title">
      <h2>Why GlamourStore?</h2>
      <p>Everything a retailer needs to source fashion stock with confidence.</p>
    </div>

    <div class="about-cards">

      <div class="about-card">
        <div class="about-card-icon">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
          </svg>
        </div>
        <div class="about-card-label">Trust</div>
        <p class="about-card-title">Verified Suppliers</p>
        <p class="about-card-text">Every supplier on our platform is manually vetted. No middlemen, no ghost listings.</p>
      </div>

      <div class="about-card">
        <div class="about-card-icon">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <rect x="5" y="2" width="14" height="20" rx="2" ry="2"/>
            <line x1="12" y1="18" x2="12.01" y2="18"/>
          </svg>
        </div>
        <div class="about-card-label">Payments</div>
        <p class="about-card-title">M-Pesa Native</p>
        <p class="about-card-text">STK Push checkout with server-side callback verification. Pay in seconds from your phone.</p>
      </div>

      <div class="about-card">
        <div class="about-card-icon">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="10"/>
            <polyline points="12 6 12 12 16 14"/>
          </svg>
        </div>
        <div class="about-card-label">Efficiency</div>
        <p class="about-card-title">Order in Minutes</p>
        <p class="about-card-text">Browse catalogues, place bulk orders, and track fulfilment all in one place.</p>
      </div>

      <div class="about-card">
        <div class="about-card-icon">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
            <circle cx="9" cy="7" r="4"/>
            <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
          </svg>
        </div>
        <div class="about-card-label">Roles</div>
        <p class="about-card-title">Role-Based Access</p>
        <p class="about-card-text">Retailers and suppliers each have tailored dashboards. Every protected page is enforced server-side.</p>
      </div>

    </div>

    <!-- ── How it works ── -->
    <div class="about-steps">
      <div class="about-section-title">
        <h2>How it works</h2>
        <p>From signup to delivery in four simple steps.</p>
      </div>
      <div class="about-steps-border">
        <div class="about-steps-grid">

          <div class="about-step">
            <div class="about-step-num">1</div>
            <p class="about-step-title">Register</p>
            <p class="about-step-text">Create your free retailer or supplier account in under 2 minutes.</p>
          </div>

          <div class="about-step">
            <div class="about-step-num">2</div>
            <p class="about-step-title">Browse</p>
            <p class="about-step-text">Explore thousands of wholesale listings from verified fashion suppliers.</p>
          </div>

          <div class="about-step">
            <div class="about-step-num">3</div>
            <p class="about-step-title">Pay via M-Pesa</p>
            <p class="about-step-text">Confirm your order with a secure STK Push straight to your phone.</p>
          </div>

          <div class="about-step">
            <div class="about-step-num">4</div>
            <p class="about-step-title">Delivered</p>
            <p class="about-step-text">Track your order and receive your stock ready to sell.</p>
          </div>

        </div>
      </div>
    </div>

  </div><!-- /.about-inner -->

  <div class="about-divider"></div>

  <!-- ── Social ── -->
  <div class="about-inner">
    <div class="about-social">
      <div class="about-social-label">Find us on social media</div>
      <div class="about-social-icons">

        <a href="#" class="about-social-link" aria-label="Instagram">
          <svg viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
        </a>

        <a href="#" class="about-social-link" aria-label="WhatsApp">
          <svg viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>
        </a>

        <a href="#" class="about-social-link" aria-label="Twitter / X">
          <svg viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-4.714-6.231-5.401 6.231H2.744l7.73-8.835L1.254 2.25H8.08l4.253 5.622 5.911-5.622zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
        </a>

        <a href="#" class="about-social-link" aria-label="TikTok">
          <svg viewBox="0 0 24 24"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></svg>
        </a>

        <a href="#" class="about-social-link" aria-label="Facebook">
          <svg viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
        </a>

      </div>
    </div>
  </div>

  <div style="padding-bottom:3rem"></div>

</div>

<?php require_once __DIR__ . '/templates/bottom_bar.php'; ?>
</body></html>