<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $code }} - {{ $title }} | KampusLMS A07</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #f4f7f5;
            color: #1a2f25;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .topbar {
            background: #233e31;
            color: #ffffff;
            padding: 1rem 1.75rem;
            font-weight: 700;
            font-size: 1.05rem;
            letter-spacing: 0.3px;
        }
        .topbar span {
            background: rgba(255, 255, 255, 0.16);
            padding: 2px 8px;
            border-radius: 6px;
            font-size: 0.78rem;
            margin-left: 6px;
        }
        .error-wrapper {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 3rem 1.5rem;
        }
        .error-code {
            font-size: 6rem;
            font-weight: 800;
            background: linear-gradient(135deg, #243c32, #416454);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            line-height: 1;
            margin-bottom: 0.85rem;
        }
        .error-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1a2f25;
            margin-bottom: 0.5rem;
        }
        .error-desc {
            max-width: 460px;
            color: #5e7166;
            font-size: 0.96rem;
            line-height: 1.6;
            margin-bottom: 2rem;
        }
        .btn-home {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: linear-gradient(135deg, #243c32, #3c6152);
            color: #ffffff;
            text-decoration: none;
            padding: 12px 26px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.94rem;
            box-shadow: 0 4px 12px rgba(36, 60, 50, 0.2);
            transition: transform 0.2s;
        }
        .btn-home:hover { transform: translateY(-2px); }
    </style>
</head>
<body>
    <header class="topbar">KampusLMS <span>A07</span></header>
    <main class="error-wrapper">
        <div class="error-code">{{ $code }}</div>
        <h1 class="error-title">{{ $title }}</h1>
        <p class="error-desc">{{ $message }}</p>
        <a href="{{ url('/dashboard') }}" class="btn-home">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 19l-7-7 7-7"/></svg>
            <span>{{ $actionText ?? 'Kembali ke Dashboard' }}</span>
        </a>
    </main>
</body>
</html>
