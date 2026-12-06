@extends('pages.legal.layout')

{{-- TEMPLATE – fill in real details and have it reviewed by a lawyer before launch. --}}

@section('title', 'Terms of Service')
@section('description', 'Terms for using '.config('app.name').'.')
@section('updated', 'Last updated: '.\Carbon\Carbon::parse($legal['updated_at'])->format('M j, Y'))

@section('body')
    <p>By accessing or using {{ config('app.name') }} you agree to these terms. If you do not agree, please stop using the website.</p>

    <h2>1. The service</h2>
    <p>{{ config('app.name') }} offers HTML5 games developed by {{ $legal['owner'] }}, free to play in your browser and supported by advertising. We may change, suspend or remove games and features at any time.</p>

    <h2>2. Accounts</h2>
    <ul>
        <li>You are responsible for keeping your password safe and for all activity on your account.</li>
        <li>Display names, usernames and avatars must not impersonate others, be offensive or break the law.</li>
        <li>Users under 16 need permission from a parent or guardian.</li>
    </ul>

    <h2>3. Fair play</h2>
    <p>Cheating on scores or achievements is prohibited: modifying game code, sending fake data, using bots or exploiting bugs. We may remove scores, revoke achievements, badges and XP, and <strong>suspend accounts</strong> without notice.</p>

    <h2>4. User content</h2>
    <ul>
        <li>Comments must be respectful; no spam, advertising, adult, violent, discriminatory or illegal content.</li>
        <li>Comments may be moderated and removed without notice.</li>
        <li>You allow us to display the content you post on the website.</li>
    </ul>

    <h2>5. Intellectual property</h2>
    <p>The games, graphics, audio, code and the {{ config('app.name') }} brand belong to {{ $legal['owner'] }}. You may not copy, re-embed on other websites, modify or distribute them without written permission.</p>

    <h2>6. Limitation of liability</h2>
    <p>The service is provided “as is”. We do not guarantee uninterrupted, error-free operation and are not liable for lost game progress caused by technical issues, to the extent permitted by law.</p>

    <h2>7. Changes</h2>
    <p>These terms may be updated; the date at the top shows the latest version. Continuing to use the website means you accept the updated terms.</p>

    <h2>8. Governing law & contact</h2>
    <p>These terms are governed by the laws of Vietnam. Contact: <a class="text-brand-400 underline" href="mailto:{{ $legal['email'] }}">{{ $legal['email'] }}</a>.</p>
@endsection
