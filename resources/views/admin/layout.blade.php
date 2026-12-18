<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') — Laufey Live</title>
    <meta name="supabase-url" content="{{ config('services.supabase.url') }}">
    <meta name="supabase-anon-key" content="{{ config('services.supabase.anon_key') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .admin-shell { width: min(1100px, calc(100% - 32px)); margin: 32px auto; }
        .admin-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; }
        .admin-card { background:#fffdf9; border:1px solid #e9ddd2; border-radius:8px; padding:24px; box-shadow:0 12px 35px rgb(65 42 46 / 7%); }
        .admin-table { width:100%; border-collapse:collapse; font-size:13px; }
        .admin-table th,.admin-table td { padding:12px; border-bottom:1px solid #e9ddd2; text-align:left; }
        .admin-actions { display:flex; gap:8px; }
        .admin-button { display:inline-block; border:0; border-radius:4px; padding:10px 14px; background:#824657; color:#fff; text-decoration:none; cursor:pointer; font-weight:700; }
        .admin-button.secondary { background:#81717b; }
        .admin-button.danger { background:#a33b43; }
        .admin-status { margin-bottom:16px; padding:12px; border-radius:4px; background:#edf7ef; color:#315d38; }
        .admin-form { max-width:640px; }
        .admin-form .form-field { margin-bottom:18px; }
        .admin-login { max-width:420px; margin:12vh auto 0; }
        .password-control { display:flex; gap:8px; }
        .password-control input { flex:1; width:100%; }
        .password-toggle { min-width:72px; border:1px solid #e9ddd2; border-radius:4px; background:#fffefa; color:#322330; cursor:pointer; }
    </style>
</head>
<body>
    @yield('body')
</body>
</html>
