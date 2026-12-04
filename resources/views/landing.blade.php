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
            <a class="landing-brand" href="#overview" aria-label="PayTrust — back to overview">
                <img src="{{ asset('images/paytrust-logo-horizontal-tagline.svg') }}" alt="PayTrust">
            </a>

            <nav class="landing-nav" aria-label="Main navigation">
                <a href="#how-it-works">How it works</a>
                <a href="#platform">Features</a>
                <a href="#principles">About Us</a>
            </nav>

            <div class="landing-header-actions">
                @auth
                    <a class="pt-btn pt-btn-ghost" href="{{ route('dashboard') }}">Go to workspace <span aria-hidden="true">↗</span></a>
                @else
                    <a class="pt-btn pt-btn-ghost" href="{{ route('login') }}">Sign in <span aria-hidden="true">↗</span></a>
                @endauth

                <details class="mobile-nav landing-mobile-nav">
                    @include('partials.nav-menu-toggle', ['menuId' => 'landing-mobile-navigation'])
                    <nav id="landing-mobile-navigation" aria-label="Mobile main navigation">
                        <a href="#how-it-works">How it works</a>
                        <a href="#platform">Features</a>
                        <a href="#principles">About Us</a>
                    </nav>
                </details>
            </div>
        </div>
    </header>

    <main id="main-content">
        <section class="pt-hero" id="overview" aria-labelledby="landing-title">
            <div class="landing-container">
                <div class="pt-hero-card">
                    <div class="pt-hero-content">
                        <p class="pt-pill"><span aria-hidden="true"></span> HRMS AND PAYROLL FOR THE PHILIPPINES</p>
                        <h1 id="landing-title">People first.<br><span>Payroll that follows.</span></h1>
                        <p class="pt-hero-copy">Employee records, attendance, requests and payroll preparation in one workspace built for the way Filipino teams work.</p>

                        <div class="pt-hero-actions">
                            <a class="pt-btn pt-btn-primary" href="#platform">Explore the platform <span aria-hidden="true">→</span></a>
                            @auth
                                <a class="pt-btn pt-btn-outline" href="{{ route('dashboard') }}">Open your workspace</a>
                            @else
                                <a class="pt-btn pt-btn-outline" href="{{ route('login') }}">Already have access? <strong>Sign in</strong></a>
                            @endauth
                        </div>

                        <ul class="pt-checks">
                            <li>Role-based access</li>
                            <li>Audit-ready records</li>
                            <li>No sample payroll data</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <section class="pt-section" id="how-it-works" aria-labelledby="how-it-works-title">
            <div class="landing-container">
                <p class="pt-eyebrow">HOW IT WORKS</p>
                <h2 id="how-it-works-title">Three steps, one clear workspace.</h2>
                <p class="pt-lede">A look at how the pieces fit together and what is ready to use today.</p>

                <div class="pt-step-grid">
                    <article class="pt-step">
                        <span class="pt-step-number">01</span>
                        <strong>Set up your people</strong>
                        <p>HR creates employee profiles, assigns roles, and links accounts with clear access.</p>
                    </article>
                    <article class="pt-step">
                        <span class="pt-step-number">02</span>
                        <strong>Connect the work</strong>
                        <p>Attendance and requests feed into one review flow before anything reaches payroll.</p>
                    </article>
                    <article class="pt-step">
                        <span class="pt-step-number">03</span>
                        <strong>Prepare payroll</strong>
                        <p>Verified rules and approvals drive preparation, never guessed amounts.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="pt-section" id="platform" aria-labelledby="platform-title">
            <div class="landing-container">
                <p class="pt-eyebrow">FEATURES</p>
                <h2 id="platform-title">Features for everyday operations.</h2>
                <p class="pt-lede">These workflows are on the roadmap, not yet available in this preview. Each will arrive with clear controls and an honest view of what is ready.</p>

                <div class="pt-card-grid">
                    <article class="pt-card">
                        <span class="pt-card-index">01 / PEOPLE</span>
                        <h3>Employee records</h3>
                        <p>A structured place for team details, roles, and the information organizations rely on.</p>
                    </article>
                    <article class="pt-card">
                        <span class="pt-card-index">02 / WORKFLOWS</span>
                        <h3>Time and requests</h3>
                        <p>Attendance records and employee requests designed for clear review and follow-through.</p>
                    </article>
                    <article class="pt-card">
                        <span class="pt-card-index">03 / FINANCE</span>
                        <h3>Payroll readiness</h3>
                        <p>Preparation that depends on verified statutory inputs, review steps, and approval controls.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="pt-split" id="principles" aria-labelledby="principles-title">
            <div class="landing-container pt-split-grid">
                <div class="pt-split-copy">
                    <p class="pt-eyebrow">ABOUT PAYTRUST</p>
                    <h2 id="principles-title">Made for the way work gets done here.</h2>
                    <p class="pt-lede">PayTrust brings the people side of a business into one considered space, with clear access and an honest view of what is ready today.</p>
                    <ul class="pt-bullets">
                        <li>Employee records with roles and the details organizations rely on.</li>
                        <li>Attendance and requests designed for clear review and follow-through.</li>
                        <li>Payroll preparation that waits for verified rules and approvals.</li>
                    </ul>
                    <a class="pt-text-link" href="#platform">See what is ready <span aria-hidden="true">→</span></a>
                </div>
                <figure class="pt-split-photo">
                    <img src="{{ asset('images/paytrust-team-collaboration.jpg') }}" alt="Colleagues working together around a table in a bright office" loading="lazy">
                </figure>
            </div>
        </section>

        <section class="pt-faq" id="faq" aria-labelledby="faq-title">
            <div class="landing-container pt-faq-grid">
                <div>
                    <p class="pt-eyebrow">Frequently Ask Questions</p>
                    <h2 id="faq-title">Questions teams ask.</h2>
                    <p class="pt-lede">Straight answers about what PayTrust is today, and what is still being built.</p>
                </div>
                <div class="pt-faq-list">
                    <details class="pt-faq-item">
                        <summary>What is PayTrust right now?</summary>
                        <p>A development-stage HRMS and payroll workspace for Filipino teams. Employee records and role-based access are available in preview; attendance, requests and payroll are still in progress.</p>
                    </details>
                    <details class="pt-faq-item">
                        <summary>Is there live employee or payroll data?</summary>
                        <p>No. No live records are connected, and no sample amounts are presented as real business data.</p>
                    </details>
                    <details class="pt-faq-item">
                        <summary>Who can see employee information?</summary>
                        <p>Access follows assigned roles and company scope. Two-step verification is required before anyone opens the workspace.</p>
                    </details>
                    <details class="pt-faq-item">
                        <summary>Can I use attendance and payroll today?</summary>
                        <p>Not yet. Those workflows are on the roadmap and will arrive with clear controls and an honest view of what is ready.</p>
                    </details>
                    <details class="pt-faq-item">
                        <summary>How do I get access?</summary>
                        <p>Accounts are provisioned by your PayTrust administrator. There are no self-serve sign-ups or default credentials.</p>
                    </details>
                </div>
            </div>
        </section>

    </main>

    <footer class="landing-footer pt-footer">
        <div class="landing-container pt-footer-grid">
            <div class="pt-footer-brandcol">
                <a class="landing-footer-brand" href="#overview" aria-label="PayTrust — back to overview">
                    <img src="{{ asset('images/paytrust-logo-horizontal-tagline.svg') }}" alt="PayTrust">
                </a>
                <p>HRMS and payroll for teams in the Philippines.</p>
            </div>
        </div>
        <div class="landing-container pt-footer-bottom">
            <span>© 2026 PayTrust</span>
            <nav class="pt-footer-legal" aria-label="Legal">
                <a href="{{ route('privacy-policy') }}">Privacy</a>
                <a href="{{ route('terms-of-service') }}">Terms</a>
                <a href="{{ route('cookie-policy') }}">Cookies</a>
            </nav>
            <span>Powered by: <strong>Loadsss</strong></span>
        </div>
    </footer>
    @include('partials.cookie-notice')
</body>
</html>
