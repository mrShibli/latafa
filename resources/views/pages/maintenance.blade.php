<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $brand }} — Maintenance</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #FAF8F5; color: #1C1B1A; font-family: Georgia, serif; text-align: center; padding: 2rem; }
        p { color: #6b6560; max-width: 28rem; line-height: 1.6; }
        a { color: #8C6D46; }
    </style>
</head>
<body>
    <div>
        <h1 style="letter-spacing: 0.12em; font-weight: 400;">{{ $brand }}</h1>
        <p>Our atelier is briefly offline for care. Please check back soon, or write {{ $email }}.</p>
        <p><a href="mailto:{{ $email }}">Contact concierge</a></p>
    </div>
</body>
</html>
