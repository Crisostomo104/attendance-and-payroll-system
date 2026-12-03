@extends('layouts.legal')

@section('title', 'Privacy Policy')

@section('content')
    <section>
        <h2>Who is responsible</h2>
        <p>This development preview is branded PayTrust. The legal organization that will operate the service and act as personal information controller has not yet been identified. That organization, its registered address, and a privacy/DPO contact must be published before real personal information is collected.</p>
    </section>

    <section>
        <h2>What this preview handles</h2>
        <p>At present, the application supports administrator-managed accounts and sign-in. It may process a user's name and work email, a password stored as a hash, two-factor authentication secrets and recovery codes stored encrypted, and session/security data such as session identifiers, IP address, browser user-agent, and authentication attempts.</p>
        <p>Employee records, attendance, requests, payroll calculations, and reports are not implemented. Do not upload real employee, applicant, health, government-ID, banking, or payroll information to this preview.</p>
    </section>

    <section>
        <h2>Why information is used</h2>
        <p>Account information is used to authenticate authorized users, enforce two-step verification, protect the service, and maintain its sessions. The controller must determine and document the lawful basis, notices, and retention schedule applicable to each purpose before production use; this draft does not claim that consent is the correct basis for employment-related processing.</p>
    </section>

    <section>
        <h2>Service providers</h2>
        <ul>
            <li><strong>Cloudflare Turnstile:</strong> its browser script is loaded on the sign-in page when configured, and the server sends verification requests to Cloudflare. It is used for automated-abuse protection, not analytics.</li>
            <li><strong>Brevo SMTP:</strong> configured for server-side email delivery. No browser SDK is loaded, and real email delivery has not been verified.</li>
        </ul>
        <p>The team photograph is stored and served locally. No advertising or analytics SDK is currently integrated. Provider terms, locations, transfer safeguards, and retention must be reviewed by the operating organization before launch.</p>
    </section>

    <section>
        <h2>Retention and your requests</h2>
        <p>Production retention periods and a process for access, correction, deletion, objection, and other applicable privacy requests have not been established. The operating organization must set and publish them, and provide a monitored privacy contact before real data is accepted.</p>
        <p><strong>Privacy contact:</strong> not yet designated. Replace this notice with the operating entity's verified contact details before external use.</p>
    </section>

    <section>
        <h2>Security</h2>
        <p>The current foundation uses hashed passwords, encrypted two-factor credentials, authenticated sessions, and rate-limited sign-in. These controls do not make a development preview production-ready. Do not reuse passwords or enter real HR/payroll information here.</p>
    </section>
@endsection
