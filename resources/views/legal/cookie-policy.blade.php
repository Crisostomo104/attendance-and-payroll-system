@extends('layouts.legal')

@section('title', 'Cookie Policy')

@section('content')
    <section>
        <h2>Cookies used by this preview</h2>
        <p>The application uses a first-party session cookie for authentication and CSRF protection. A separate remember-me cookie is used only if you choose that option on sign-in. This preview does not use advertising or analytics cookies.</p>
        <ul>
            <li><strong>Session cookie:</strong> maintains the server-side sign-in session and CSRF protection. It is protected by Laravel's cookie middleware and uses HttpOnly and SameSite=Lax defaults.</li>
            <li><strong>Remember-me cookie:</strong> created only when you select “Keep me signed in on this device” on the sign-in form. Leave it unchecked on shared devices.</li>
            <li><strong>Cloudflare Turnstile:</strong> when enabled, Cloudflare's anti-abuse script runs on the sign-in page and may use provider-controlled browser storage for security checks. It is not loaded on the public landing page.</li>
        </ul>
        <p>The cookie-notice dismissal is held in sessionStorage for the current browser tab session; it is not a cookie and is cleared when that tab session ends. No optional analytics or marketing storage is currently configured.</p>
    </section>

    <section>
        <h2>Choices</h2>
        <p>Essential session and security storage is required for sign-in and protected form submissions. You can avoid the persistent remember-me cookie by leaving its checkbox unchecked. Blocking essential browser storage may prevent sign-in from working.</p>
    </section>

    <section>
        <h2>Questions</h2>
        <p>The operating entity and privacy contact have not yet been supplied. This policy must be checked against actual production configuration and updated before collecting real employee data.</p>
    </section>
@endsection
