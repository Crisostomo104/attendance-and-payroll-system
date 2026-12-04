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
    @vite(['resources/css/app.css', 'resources/js/navigation.js', 'resources/js/cookie-notice.js', 'resources/js/reveal.js', 'resources/js/faq.js'])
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
                    <p class="pt-eyebrow">FREQUENTLY ASK QUESTIONS</p>
                    <h2 id="faq-title">Questions teams ask.</h2>
                    <p class="pt-lede">Straight answers about what PayTrust is today, and what is still being built.</p>
                </div>
                <div class="pt-faq-list">
                    <details class="pt-faq-item">
                        <summary>What is PayTrust right now?<span class="pt-faq-icon" aria-hidden="true"></span></summary>
                        <div class="pt-faq-answer">
                            <p>A development-stage HRMS and payroll workspace for Filipino teams. Employee records and role-based access are available in preview; attendance, requests and payroll are still in progress.</p>
                        </div>
                    </details>
                    <details class="pt-faq-item">
                        <summary>Is there live employee or payroll data?<span class="pt-faq-icon" aria-hidden="true"></span></summary>
                        <div class="pt-faq-answer">
                            <p>No. No live records are connected, and no sample amounts are presented as real business data.</p>
                        </div>
                    </details>
                    <details class="pt-faq-item">
                        <summary>Who can see employee information?<span class="pt-faq-icon" aria-hidden="true"></span></summary>
                        <div class="pt-faq-answer">
                            <p>Access follows assigned roles and company scope. Password-protected sign-in is required before anyone opens the workspace.</p>
                        </div>
                    </details>
                    <details class="pt-faq-item">
                        <summary>Can I use attendance and payroll today?<span class="pt-faq-icon" aria-hidden="true"></span></summary>
                        <div class="pt-faq-answer">
                            <p>Not yet. Those workflows are on the roadmap and will arrive with clear controls and an honest view of what is ready.</p>
                        </div>
                    </details>
                    <details class="pt-faq-item">
                        <summary>How do I get access?<span class="pt-faq-icon" aria-hidden="true"></span></summary>
                        <div class="pt-faq-answer">
                            <p>Accounts are provisioned by your PayTrust administrator. There are no self-serve sign-ups or default credentials.</p>
                        </div>
                    </details>
                </div>
            </div>
        </section>

    </main>

    <footer class="landing-footer pt-footer">
        <div class="landing-container">
            <div class="pt-footer-grid">
                <div class="pt-footer-brandcol">
                    <a class="landing-footer-brand pt-footer-brand-badge" href="#overview" aria-label="PayTrust — back to overview">
                        <img src="{{ asset('images/paytrust-logo-horizontal-tagline.svg') }}" alt="PayTrust">
                    </a>
                    <p>Employee records, attendance, requests and payroll for teams in the Philippines.</p>
                    <ul class="pt-footer-pills" aria-label="Platform highlights">
                        <li>Role-based access</li>
                        <li>Password protected</li>
                        <li>Audit-ready</li>
                    </ul>
                </div>

                <div class="pt-footer-col">
                    <strong>Platform</strong>
                    <a href="#how-it-works">How it works</a>
                    <a href="#platform">Features</a>
                    <a href="#principles">About Us</a>
                    <a href="#faq">FAQ</a>
                </div>

                <div class="pt-footer-col">
                    <strong>Workspace</strong>
                    @auth
                        <a href="{{ route('dashboard') }}">Go to workspace</a>
                        <a href="{{ route('employees.self-profile') }}">My profile</a>
                    @else
                        <a href="{{ route('login') }}">Sign in</a>
                    @endauth
                    <a href="{{ route('privacy-policy') }}">Privacy policy</a>
                    <a href="{{ route('terms-of-service') }}">Terms of service</a>
                    <a href="{{ route('cookie-policy') }}">Cookie policy</a>
                </div>

                <div class="pt-footer-col pt-footer-contact">
                    <strong>Access &amp; support</strong>
                    <p class="pt-footer-note">Accounts are provisioned by your PayTrust administrator. Need workspace access?</p>
                    @auth
                        <a class="pt-footer-action" href="{{ route('dashboard') }}">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 12h6m-3-3 3 3-3 3"/></svg>
                            <span>Open your workspace</span>
                        </a>
                    @else
                        <a class="pt-footer-action" href="{{ route('login') }}">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            <span>Sign in to workspace</span>
                        </a>
                    @endauth
                </div>
            </div>

            <div class="pt-footer-wordmark" aria-hidden="true">
                <svg viewBox="0 0 1000 132" role="presentation" focusable="false">
                    <text x="500" y="122" text-anchor="middle" textLength="996" lengthAdjust="spacing">PAYTRUST</text>
                </svg>
            </div>

            <div class="pt-footer-bottom">
                <span>© 2026 PayTrust. Made for teams in the Philippines.</span>
                <div class="pt-footer-bottom-right">
                    <span>Photos from <a class="pt-footer-credit-link" href="https://unsplash.com" target="_blank" rel="noopener noreferrer">Unsplash</a></span>
                    <span>Powered by: <strong>Loadsss</strong></span>
                    <a class="pt-footer-top" href="#overview">Back to top <span aria-hidden="true">↑</span></a>
                </div>
            </div>
        </div>
    </footer>
    @include('partials.cookie-notice')
</body>
</html>
