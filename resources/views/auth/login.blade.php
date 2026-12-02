<!DOCTYPE html>
<html lang="th" class="tp-login-active">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>เข้าสู่ระบบ - TP-SAFETY</title>
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('assets/img/TP_Logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/primeicons@6.0.1/primeicons.css">
    <link rel="stylesheet" href="{{ asset('assets/css/styles.0a8dea5bd605c1e2.css') }}" media="all">
    <style>
        * { box-sizing: border-box; font-family: 'Kanit', sans-serif; }
        body { margin: 0; background: #0f172a; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.5rem; }
        .login-card { width: 100%; max-width: 440px; background: #ffffff; border-radius: 16px; padding: 2rem; box-shadow: 0 20px 30px rgba(0, 0, 0, 0.28); }
    </style>
</head>
<body>
<div class="login-card">
    <div style="text-align: center; margin-bottom: 1.5rem;">
        <img src="{{ asset('assets/img/TP_Logo.png') }}" alt="TP Logo" style="width: 72px; height: auto; margin-bottom: 0.75rem;">
        <h1 style="margin: 0; font-size: 1.35rem; font-weight: 700; color: #0f172a;">Smart School Safety (ECIMS)</h1>
        <p style="margin: 0.25rem 0 0; font-size: 0.85rem; color: #64748b;">ระบบอัจฉริยะเพื่อความปลอดภัยในสถานศึกษา (Laravel + Rust)</p>
    </div>

    @if ($errors->any())
        <div style="background: #fef2f2; border: 1px solid #fecaca; border-left: 4px solid #ef4444; padding: 0.75rem 1rem; border-radius: 8px; margin-bottom: 1rem; color: #991b1b; font-size: 0.88rem;">
            {{ $errors->first() }}
        </div>
    @endif

    <form action="{{ route('login.post') }}" method="POST">
        @csrf
        <div style="margin-bottom: 0.9rem;">
            <label for="username" style="display: block; font-size: 0.88rem; font-weight: 600; color: #334155; margin-bottom: 0.35rem;">ชื่อบัญชีผู้ใช้ (Username)</label>
            <input type="text" id="username" name="username" value="{{ old('username') }}" required autofocus style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem;" placeholder="เช่น admin, staff01, student_tananya">
        </div>
        <div style="margin-bottom: 1.25rem;">
            <label for="password" style="display: block; font-size: 0.88rem; font-weight: 600; color: #334155; margin-bottom: 0.35rem;">รหัสผ่าน (Password)</label>
            <input type="password" id="password" name="password" required style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem;" placeholder="password123">
        </div>
        <button type="submit" style="width: 100%; padding: 0.75rem 1rem; border: none; border-radius: 8px; background: #00a86b; color: #ffffff; font-weight: 700; font-size: 0.95rem; cursor: pointer;">
            <i class="pi pi-sign-in" style="margin-right: 4px;"></i> เข้าสู่ระบบ
        </button>
    </form>

    <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #f1f5f9; display: flex; flex-direction: column; gap: 0.5rem;">
        <a href="{{ $ssoUrl }}" style="display: block; text-align: center; padding: 0.65rem; border-radius: 8px; border: 1px solid #cbd5e1; color: #334155; text-decoration: none; font-size: 0.88rem; font-weight: 600;">
            <i class="pi pi-shield" style="color: #00a86b; margin-right: 4px;"></i> เข้าสู่ระบบผ่าน TP-APPS SSO
        </a>
        <div style="font-size: 0.76rem; color: #64748b; text-align: center;">
            บัญชีทดสอบ: <code>superadmin</code>, <code>admin</code>, <code>staff01</code>, <code>student_tananya</code> (รหัส: <code>password123</code>)
        </div>
    </div>
</div>
</body>
</html>
