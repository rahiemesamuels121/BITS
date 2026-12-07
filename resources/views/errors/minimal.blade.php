@php
    $errorCode = (int) trim($__env->yieldContent('code', '500'));
    [$heading, $guidance] = match ($errorCode) {
        403 => ['This action isn’t available', 'Your access or application stage may have changed. Return to your account to check your next step.'],
        404 => ['We couldn’t find that page or file', 'It may have moved or be unavailable. Check the link, or return to your account.'],
        413 => ['That upload is too large', 'Choose fewer files and keep each document under 5 MB, then submit again.'],
        415 => ['This file can’t be previewed', 'Return to your documents and use Download to open the file on your device.'],
        419 => ['Your session has expired', 'Open the form again and sign in if asked. You’ll need to reselect any files before submitting.'],
        429 => ['Let’s pause for a moment', 'You’ve made several requests in a short time. Wait a minute, then try again.'],
        503 => ['We’re temporarily unavailable', 'Please try again in a few minutes. If this continues, contact GPA for help.'],
        default => ['Something didn’t go as planned', 'Please try again shortly. If this continues, contact GPA for help.'],
    };
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $heading }} · GPA</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; font: 16px/1.6 system-ui, sans-serif; color: #17394b; background: radial-gradient(ellipse at top left, #dff6fb, transparent 65%), #f8fafb; }
        main { width: min(100%, 560px); padding: clamp(24px, 5vw, 48px); border: 1px solid #d5e6ee; border-top: 4px solid #fdb813; border-radius: 20px; background: white; box-shadow: 0 16px 50px #17394b0a; }
        .brand { color: #17394b; text-decoration: none; font-size: 28px; font-weight: 750; letter-spacing: -1px; }
        .brand span { color: #fdb813; }
        .code { display: inline-block; margin: 28px 0 0; padding: 4px 10px; border-radius: 7px; background: #e9f8fc; color: #087b91; font-size: 12px; font-weight: 600; }
        h1 { margin: 16px 0 12px; font-size: clamp(24px, 5vw, 32px); line-height: 1.2; letter-spacing: -1px; }
        p { margin: 0; color: #5b7685; }
        nav { display: flex; flex-wrap: wrap; gap: 16px; align-items: center; margin-top: 28px; }
        nav a { color: #087b91; font-size: 14px; font-weight: 600; }
        nav a:first-child { padding: 12px 18px; background: #fdb813; border-radius: 9px; color: #17394b; text-decoration: none; }
        a:focus-visible { outline: 3px solid #087b91; outline-offset: 4px; }
    </style>
</head>
<body>
    <main>
        <a class="brand" href="{{ route('home') }}" aria-label="GPA home">GPA<span>.</span></a><br>
        <span class="code">{{ $errorCode }}</span>
        <h1>{{ $heading }}</h1><p>{{ $guidance }}</p>
        <nav aria-label="Recovery options">
            @if (request()->is('work-and-travel/*', 'dashboard/work-and-travel', 'gpa/work-and-travel*'))
                <a href="{{ route('gpa.account.work-travel') }}">Back to Work &amp; Travel</a>
            @else
                <a href="{{ route('home') }}">Back to website</a>
            @endif
            <a href="{{ route('gpa.contact') }}">Contact GPA</a>
        </nav>
    </main>
</body>
</html>
