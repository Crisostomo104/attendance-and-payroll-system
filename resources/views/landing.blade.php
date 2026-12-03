<!DOCTYPE html>
<html class="landing-document" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F2E3D">
    <meta name="description" content="PayTrust is a workforce platform in development for Filipino teams. Explore the roadmap and sign in to your workspace.">
    <title>PayTrust · People operations, made clearer</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/paytrust-app-icon.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/paytrust-app-icon-192.png') }}">
    @vite(['resources/css/app.css', 'resources/js/navigation.js', 'resources/js/cookie-notice.js'])
</head>
<body class="landing-page">
    <a class="landing-skip-link" href="#main-content">Skip to content</a>

    <header class="landing-header">
        <div class="landing-container landing-header-inner">
            <a class="landing-brand" href="{{ route('landing') }}" aria-label="PayTrust home">
                <img src="{{ asset('images/paytrust-logo-horizontal-tagline.svg') }}" alt="PayTrust">
            </a>

            <nav class="landing-nav" aria-label="Main navigation">
                <a href="#platform">Platform</a>
                <a href="#principles">Our approach</a>
                <a href="#about">About</a>
            </nav>

            <div class="landing-header-actions">
                @auth
                    <a class="landing-signin" href="{{ route('dashboard') }}">Go to workspace <span aria-hidden="true">↗</span></a>
                @else
                    <a class="landing-signin" href="{{ route('login') }}">Sign in <span aria-hidden="true">↗</span></a>
                @endauth

                <details class="mobile-nav landing-mobile-nav">
                    @include('partials.nav-menu-toggle', ['menuId' => 'landing-mobile-navigation'])
                    <nav id="landing-mobile-navigation" aria-label="Mobile main navigation">
                        <a href="#platform">Platform</a>
                        <a href="#principles">Our approach</a>
                        <a href="#about">About</a>
                    </nav>
                </details>
            </div>
        </div>
    </header>

    <main id="main-content">
        <section class="landing-hero" aria-labelledby="landing-title">
            <div class="landing-container landing-hero-grid">
                <div class="landing-hero-copy">
                    <p class="landing-eyebrow"><span aria-hidden="true"></span> A WORKFORCE PLATFORM FOR FILIPINO TEAMS</p>
                    <h1 id="landing-title">Better workdays start with <em>people.</em></h1>
                    <p class="landing-intro">PayTrust is being built to bring the work behind your workforce into one considered space—from employee records and attendance to requests and payroll preparation.</p>

                    <div class="landing-actions">
                        <a class="landing-primary-link" href="#platform">Explore the platform <span aria-hidden="true">→</span></a>
                        @auth
                            <a class="landing-secondary-link" href="{{ route('dashboard') }}">Open your workspace</a>
                        @else
                            <a class="landing-secondary-link" href="{{ route('login') }}">Already have access? <strong>Sign in</strong></a>
                        @endauth
                    </div>

                    <div class="landing-security-note">
                        <span class="landing-security-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M12 3.5 19 6v5.2c0 4.2-2.8 7.7-7 9.3-4.2-1.6-7-5.1-7-9.3V6l7-2.5Z"/><path d="m9 12 2 2 4-4"/></svg>
                        </span>
                        <p><strong>Security from the foundation</strong><span>Administrative access requires two-step verification.</span></p>
                    </div>
                </div>

                <figure class="landing-photo">
                    <img src="{{ asset('images/paytrust-team-collaboration.jpg') }}" alt="Colleagues working together around a table in a bright office" fetchpriority="high">
                    <div class="landing-photo-label"><span class="landing-status-dot"></span> DEVELOPMENT PREVIEW</div>
                    <figcaption>
                        <span>PEOPLE &amp; OPERATIONS</span>
                        <strong>Work made clearer.<br>People kept at the center.</strong>
                    </figcaption>
                </figure>
            </div>
        </section>

        <section class="landing-roadmap" aria-label="PayTrust platform roadmap">
            <div class="landing-container landing-roadmap-grid">
                <div class="landing-roadmap-intro">
                    <span>THE PAYTRUST ROADMAP</span>
                    <strong>Built in careful stages.</strong>
                </div>
                <div class="landing-roadmap-item">
                    <span class="landing-roadmap-number">01</span>
                    <div><strong>People</strong><span>Employee records</span></div>
                    <small>Planned</small>
                </div>
                <div class="landing-roadmap-item">
                    <span class="landing-roadmap-number">02</span>
                    <div><strong>Workflows</strong><span>Time &amp; requests</span></div>
                    <small>Planned</small>
                </div>
                <div class="landing-roadmap-item">
                    <span class="landing-roadmap-number">03</span>
                    <div><strong>Payroll</strong><span>Preparation &amp; review</span></div>
                    <small>Planned</small>
                </div>
            </div>
        </section>

        <section class="landing-platform" id="platform" aria-labelledby="platform-title">
            <div class="landing-container">
                <div class="landing-section-heading">
                    <div>
                        <p class="landing-eyebrow">THE PLATFORM</p>
                        <h2 id="platform-title">One steady foundation<br>for everyday operations.</h2>
                    </div>
                    <p>These workflows are on the roadmap, not yet available in this preview. Each will be introduced with clear controls and an honest view of what is ready.</p>
                </div>

                <div class="landing-feature-grid">
                    <article class="landing-feature-card">
                        <span class="landing-feature-index">01 <span>/ PEOPLE</span></span>
                        <h3>Employee records</h3>
                        <p>A structured place for team details, roles, and the information organizations rely on.</p>
                    </article>
                    <article class="landing-feature-card">
                        <span class="landing-feature-index">02 <span>/ WORKFLOWS</span></span>
                        <h3>Time and requests</h3>
                        <p>Attendance records and employee requests designed for clear review and follow-through.</p>
                    </article>
                    <article class="landing-feature-card">
                        <span class="landing-feature-index">03 <span>/ FINANCE</span></span>
                        <h3>Payroll readiness</h3>
                        <p>Preparation that depends on verified statutory inputs, review steps, and approval controls.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="landing-principles" id="principles" aria-labelledby="principles-title">
            <div class="landing-container landing-principles-grid">
                <div class="landing-principles-copy">
                    <p class="landing-eyebrow">OUR APPROACH</p>
                    <h2 id="principles-title">Trust should be designed in.</h2>
                    <p>This is a development preview. No live employee or payroll records are connected, and payroll calculations are not available. We will not present sample amounts as real business data.</p>
                </div>
                <ol class="landing-principles-list">
                    <li><span>01</span><div><strong>Protected access</strong><p>Two-step verification is part of the current sign-in foundation.</p></div></li>
                    <li><span>02</span><div><strong>Clear readiness</strong><p>Planned workflows are labeled instead of presented as finished features.</p></div></li>
                    <li><span>03</span><div><strong>Payroll with care</strong><p>Calculations remain unavailable until rules and approval controls are verified.</p></div></li>
                </ol>
            </div>
        </section>

        <section class="landing-cta" id="about" aria-labelledby="landing-cta-title">
            <div class="landing-container landing-cta-inner">
                <div>
                    <p class="landing-eyebrow">YOUR WORKSPACE, WHEN READY</p>
                    <h2 id="landing-cta-title">Already part of PayTrust?</h2>
                    <p>Sign in to continue to your organization’s workspace.</p>
                </div>
                @auth
                    <a class="landing-cta-link" href="{{ route('dashboard') }}">Go to workspace <span aria-hidden="true">→</span></a>
                @else
                    <a class="landing-cta-link" href="{{ route('login') }}">Sign in to your workspace <span aria-hidden="true">→</span></a>
                @endauth
            </div>
        </section>
    </main>

    <footer class="landing-footer">
        <div class="landing-container landing-footer-inner">
            <a class="landing-footer-brand" href="{{ route('landing') }}">
                <img src="{{ asset('images/paytrust-logo-horizontal-tagline.svg') }}" alt="PayTrust">
            </a>
            <p>Development preview · No live HR or payroll data connected</p>
            <div class="landing-footer-meta">
                <nav class="landing-legal-links" aria-label="Legal">
                    <a href="{{ route('privacy-policy') }}">Privacy</a>
                    <a href="{{ route('terms-of-service') }}">Terms</a>
                    <a href="{{ route('cookie-policy') }}">Cookies</a>
                </nav>
                <span>Powered by: <strong>Loadsss</strong></span>
            </div>
        </div>
    </footer>
    @include('partials.cookie-notice')
</body>
</html>
