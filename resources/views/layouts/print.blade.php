<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="utf-8">
    <title>@yield('title')</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>
        body{background:#fff;padding:1rem}
        .grid th,.grid td{border:1px solid #444;padding:2px 4px}
        .grid thead th{position:static;background:#f0f0f0}
        @media print{ @page{ size: A4 @yield('orientation', 'portrait'); } }
    </style>
</head>
<body>
<div class="no-print mb-3 d-flex gap-2">
    <button class="btn btn-primary btn-sm" onclick="window.print()">🖨 បោះពុម្ព / រក្សាទុកជា PDF</button>
    <button class="btn btn-light btn-sm" onclick="window.close()">បិទ</button>
    <span class="small text-muted align-self-center">ដើម្បីបានឯកសារ PDF៖ ចុច បោះពុម្ព → ជ្រើស "Save as PDF"</span>
</div>
@yield('content')
</body>
</html>
