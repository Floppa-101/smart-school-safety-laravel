<!DOCTYPE html>
<html lang="th" class="tp-login-active">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>เข้าสู่ระบบ - TP-SAFETY</title>
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('assets/img/TP_Logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="">
    <link href="https://fonts.googleapis.com/css2?family=Geist+Mono:wght@500;600&family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/primeicons@6.0.1/primeicons.css">
    <link rel="stylesheet" href="{{ asset('assets/css/styles.0a8dea5bd605c1e2.css') }}" media="all">
    <style>
        * { box-sizing: border-box; font-family: 'Kanit', sans-serif; }
        body {
            margin: 0;
            background: radial-gradient(circle at top, #1e293b 0%, #0f172a 70%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .login-card {
            width: 100%;
            max-width: 490px;
            background: #ffffff;
            border-radius: 18px;
            padding: 2rem;
            box-shadow: 0 24px 48px rgba(0, 0, 0, 0.35);
            border: 1px solid rgba(255, 255, 255, 0.14);
        }
        .role-sso-list {
            display: flex;
            flex-direction: column;
            gap: 0.7rem;
        }
        .role-sso-btn {
            width: 100%;
            display: flex;
            align-items: center;
            gap: 0.85rem;
            padding: 0.72rem 1rem;
            background: #ffffff;
            border: 1px solid #dadce0;
            border-radius: 10px;
            cursor: pointer;
            text-align: left;
            color: #1f2937;
            transition: background-color 0.16s ease, border-color 0.16s ease, box-shadow 0.16s ease, transform 0.12s ease;
        }
        .role-sso-btn:hover {
            background: #f8f9fa;
            border-color: #d2e3fc;
            box-shadow: 0 2px 6px rgba(60, 64, 67, 0.14);
            transform: translateY(-1px);
        }
        .role-sso-btn:active {
            background: #f1f3f4;
            transform: translateY(0);
        }
        .role-sso-btn:focus-visible {
            outline: 2px solid #1a73e8;
            outline-offset: 2px;
        }
        .role-sso-emblem {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }
        .role-sso-body {
            flex: 1;
            min-width: 0;
        }
        .role-sso-title-row {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            flex-wrap: wrap;
        }
        .role-sso-title {
            font-size: 0.96rem;
            font-weight: 600;
            color: #1f2937;
            letter-spacing: 0.01em;
        }
        .role-sso-pill {
            font-family: 'Geist Mono', monospace;
            font-size: 0.72rem;
            font-weight: 600;
            padding: 1px 8px;
            border-radius: 9999px;
            border: 1px solid currentColor;
            background: #f8fafc;
        }
        .role-sso-desc {
            font-size: 0.78rem;
            color: #5f6368;
            margin-top: 2px;
            line-height: 1.35;
        }
        .role-sso-arrow {
            color: #9aa0a6;
            font-size: 0.9rem;
            flex-shrink: 0;
        }
        .login-notice {
            margin-top: 1rem;
            padding: 0.65rem 0.85rem;
            border-radius: 10px;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #166534;
            font-size: 0.78rem;
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
            line-height: 1.45;
        }
        .legacy-details {
            margin-top: 0.9rem;
            border-top: 1px solid #f1f5f9;
            padding-top: 0.8rem;
        }
        .legacy-details summary {
            cursor: pointer;
            font-size: 0.8rem;
            color: #64748b;
            font-weight: 500;
            list-style: none;
            text-align: center;
        }
        .legacy-details summary::-webkit-details-marker { display: none; }
    </style>
</head>
<body>
<div class="login-card">
    <div style="text-align: center; margin-bottom: 1.35rem;">
        <img src="{{ asset('assets/img/TP_Logo.png') }}" alt="TP Logo" style="width: 68px; height: auto; margin-bottom: 0.65rem;">
        <h1 style="margin: 0; font-size: 1.35rem; font-weight: 700; color: #0f172a;">Smart School Safety (ECIMS)</h1>
        <p style="margin: 0.25rem 0 0; font-size: 0.84rem; color: #64748b;">เลือกบทบาทเพื่อเข้าสู่ระบบได้ทันทีในคลิกเดียว (One-Click Role Sign-In)</p>
    </div>

    @if ($errors->any())
        <div style="background: #fef2f2; border: 1px solid #fecaca; border-left: 4px solid #ef4444; padding: 0.75rem 1rem; border-radius: 8px; margin-bottom: 1rem; color: #991b1b; font-size: 0.88rem;">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="role-sso-list" role="group" aria-label="One-Click Role Sign-In">
        @foreach ($quickRoles as $roleKey => $meta)
            <form action="{{ route('login.role', ['role' => $roleKey]) }}" method="POST" style="margin: 0;">
                @csrf
                <button type="submit" class="role-sso-btn" data-role-login="{{ $roleKey }}">
                    <span class="role-sso-emblem" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M21.8055 10.0415H21V10H12V14H17.6515C16.827 16.3285 14.6115 18 12 18C8.6865 18 6 15.3135 6 12C6 8.6865 8.6865 6 12 6C13.5295 6 14.921 6.577 15.9805 7.5195L18.809 4.691C17.023 3.0265 14.634 2 12 2C6.4775 2 2 6.4775 2 12C2 17.5225 6.4775 22 12 22C17.5225 22 22 17.5225 22 12C22 11.3295 21.931 10.675 21.8055 10.0415Z" fill="#FFC107"/>
                            <path d="M3.15295 7.3455L6.43845 9.755C7.32745 7.554 9.48045 6 12 6C13.5295 6 14.921 6.577 15.9805 7.5195L18.809 4.691C17.023 3.0265 14.634 2 12 2C8.15895 2 4.82795 4.1685 3.15295 7.3455Z" fill="#FF3D00"/>
                            <path d="M12 22C14.583 22 16.93 21.0115 18.7045 19.404L15.6095 16.785C14.5718 17.5742 13.3037 18.0011 12 18C9.39903 18 7.19053 16.3415 6.35853 14.027L3.09753 16.5395C4.75253 19.778 8.11353 22 12 22Z" fill="#4CAF50"/>
                            <path d="M21.8055 10.0415H21V10H12V14H17.6515C17.2571 15.1082 16.5467 16.0766 15.608 16.7855L15.6095 16.7845L18.7045 19.4035C18.4855 19.6025 22 17 22 12C22 11.3295 21.931 10.675 21.8055 10.0415Z" fill="#1976D2"/>
                        </svg>
                    </span>
                    <span class="role-sso-body">
                        <span class="role-sso-title-row">
                            <span class="role-sso-title">Sign in as {{ $meta['title'] }}</span>
                            <span class="role-sso-pill" style="color: {{ $meta['accent'] }};">{{ $meta['thai'] }}</span>
                        </span>
                        <span class="role-sso-desc" style="display: block;">{{ $meta['desc'] }}</span>
                    </span>
                    <i class="pi pi-arrow-right role-sso-arrow" aria-hidden="true"></i>
                </button>
            </form>
        @endforeach
    </div>

    <div class="login-notice">
        <i class="pi pi-database" style="margin-top: 2px; flex-shrink: 0;"></i>
        <span>ฐานข้อมูลบทบาทและบัญชีผู้ใช้ยังคงอยู่ครบถ้วน โดยปิดการบังคับตรวจสอบรหัสผ่านเพื่อให้เข้าสู่ระบบตามบทบาทได้ทันที</span>
    </div>

    <details class="legacy-details">
        <summary><i class="pi pi-sliders-h" style="margin-right: 4px;"></i>ตัวเลือกเพิ่มเติม (Username / TP-APPS SSO)</summary>
        <form action="{{ route('login.post') }}" method="POST" style="margin-top: 0.85rem;">
            @csrf
            <div style="margin-bottom: 0.65rem;">
                <label for="username" style="display: block; font-size: 0.82rem; font-weight: 600; color: #334155; margin-bottom: 0.25rem;">ชื่อบัญชีผู้ใช้ (Username)</label>
                <input type="text" id="username" name="username" value="{{ old('username') }}" style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.88rem;" placeholder="เช่น admin, staff01, student_tananya">
            </div>
            <div style="margin-bottom: 0.85rem;">
                <label for="password" style="display: block; font-size: 0.82rem; font-weight: 600; color: #334155; margin-bottom: 0.25rem;">รหัสผ่าน (Password)</label>
                <input type="password" id="password" name="password" style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.88rem;" placeholder="password123">
            </div>
            <button type="submit" style="width: 100%; padding: 0.6rem 1rem; border: none; border-radius: 8px; background: #0f172a; color: #ffffff; font-weight: 600; font-size: 0.88rem; cursor: pointer;">
                เข้าสู่ระบบด้วยบัญชีผู้ใช้
            </button>
        </form>
        <a href="{{ $ssoUrl }}" style="display: block; margin-top: 0.6rem; text-align: center; padding: 0.55rem; border-radius: 8px; border: 1px solid #cbd5e1; color: #334155; text-decoration: none; font-size: 0.82rem; font-weight: 600;">
            <i class="pi pi-shield" style="color: #00a86b; margin-right: 4px;"></i> เข้าสู่ระบบผ่าน TP-APPS SSO
        </a>
    </details>
</div>
</body>
</html>
