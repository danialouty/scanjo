<!doctype html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>ScanJO | Healthcare made simple</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link id="page-style" rel="stylesheet" href="{{ asset('scanjo/styles/'.$stylesheet) }}">
    <link rel="stylesheet" href="{{ asset('scanjo/styles/rtl.css') }}">
    <link rel="stylesheet" href="{{ asset('scanjo-react/assets/index.css') }}">
    <script src="https://unpkg.com/i18next@27.2.10/dist/umd/i18next.min.js"></script>
    <script defer src="{{ asset('scanjo/js/i18n.js') }}"></script>
</head>
<body>
    <div id="root"></div>
    <script type="module" src="{{ asset('scanjo-react/assets/app.js') }}?v={{ filemtime(public_path('scanjo-react/assets/app.js')) }}"></script>
</body>
</html>
