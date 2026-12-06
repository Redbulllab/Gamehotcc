@extends('pages.legal.layout')

{{-- TEMPLATE – fill in real details (LEGAL_* in .env) and have it reviewed by a lawyer before launch. --}}

@section('title', 'Privacy Policy')
@section('description', 'How '.config('app.name').' collects, uses and protects your personal data.')
@section('updated', 'Last updated: '.\Carbon\Carbon::parse($legal['updated_at'])->format('M j, Y'))

@section('body')
    <p>{{ config('app.name') }} (“we”), operated by <strong>{{ $legal['owner'] }}</strong>, respects your privacy. This policy explains what data we collect when you use the website, why, and your rights.</p>

    <h2>1. Data we collect</h2>
    <ul>
        <li><strong>Account:</strong> display name, username, email, password (one-way hashed), profile photo. With Google sign-in: your Google ID, name, email and avatar provided by Google.</li>
        <li><strong>Gameplay:</strong> play sessions, play time, scores, achievements, saved progress, favorites, ratings, comments, bug reports.</li>
        <li><strong>Technical:</strong> IP address, device and browser type; a random guest ID (cookie) if you play without an account.</li>
        <li><strong>Contact:</strong> messages you send through the Contact page.</li>
    </ul>

    <h2>2. How we use it</h2>
    <ul>
        <li>To run the service: login, saved progress, leaderboards, profiles, levels and badges.</li>
        <li>To prevent cheating and abuse: detecting abnormal scores, rate limiting, suspending accounts.</li>
        <li>Aggregate statistics (plays, play time, retention) to improve our games.</li>
        <li>To show ads that keep the website free (see section 4).</li>
        <li>To send essential emails: email verification and password reset. No marketing emails without your consent.</li>
    </ul>

    <h2>3. Cookies</h2>
    <ul>
        <li><strong>Essential:</strong> login session, security (CSRF), language, guest ID for statistics and temporary saves, your cookie choice.</li>
        <li><strong>Advertising:</strong> Google AdSense may use cookies to serve and measure ads. If you choose “Essential only”, ads are still shown but are <em>non-personalized</em>.</li>
    </ul>
    <p>You can change your choice at any time via “Cookie settings” in the footer.</p>

    <h2>4. Third parties</h2>
    <ul>
        <li><strong>Google AdSense</strong> – advertising. See <a class="text-brand-400 underline" href="https://policies.google.com/technologies/ads" rel="noopener" target="_blank">how Google uses data</a>.</li>
        <li><strong>Google Sign-In</strong> – if you choose to sign in with Google.</li>
        <li><strong>Hosting / email providers</strong> – store data and send email on our instructions.</li>
    </ul>
    <p>We do not sell your personal data.</p>

    <h2>5. Public information</h2>
    <p>Your display name, username, avatar, level, badges, leaderboard scores, play history, favorite games and comments are publicly visible on your profile and game pages.</p>

    <h2>6. Storage and security</h2>
    <p>Data is stored on servers we control and transmitted over HTTPS. Passwords are hashed (bcrypt). Account data is kept until you delete your account; technical logs are kept as long as needed for security and statistics.</p>

    <h2>7. Your rights</h2>
    <ul>
        <li>View and edit your profile in Account settings.</li>
        <li><strong>Delete your account</strong> and all related data directly in Account settings.</li>
        <li>Withdraw advertising cookie consent via “Cookie settings”.</li>
        <li>Request a copy of your data or file a complaint: <a class="text-brand-400 underline" href="mailto:{{ $legal['email'] }}">{{ $legal['email'] }}</a>.</li>
    </ul>

    <h2>8. Children</h2>
    <p>Users under 16 need permission from a parent or guardian before creating an account. If you believe a child's account was created without consent, contact us and we will delete it.</p>

    <h2>9. Contact</h2>
    <p>{{ $legal['owner'] }} · {{ $legal['address'] }} · <a class="text-brand-400 underline" href="mailto:{{ $legal['email'] }}">{{ $legal['email'] }}</a></p>
@endsection
