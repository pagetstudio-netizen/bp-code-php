<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Déconnexion</title>
    <link rel="stylesheet" href="{{ asset('public/site/layui/css/layui.css') }}">
    <link rel="stylesheet" href="{{ asset('public/site/css/common.css') }}">
</head>
<body class="login_body">
    <div class="login_bg">
        <main class="main">
            <h1 style="font:700 28px Arial,sans-serif;color:#fff;padding:24px 20px;">Déconnexion</h1>
            <div class="login_form" style="padding:20px;box-sizing:border-box;">
                @if(session('error'))
                    <p role="alert" style="background:#fff0f0;color:#9e2020;padding:12px;border-radius:8px;margin-bottom:16px;">{{ session('error') }}</p>
                @endif
                <p style="font:16px/1.5 Arial,sans-serif;margin-bottom:24px;">Voulez-vous vous déconnecter de votre compte ?</p>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="layui-btn layui-btn-lg layui-btn-fluid layui-btn-radius login_btn">Se déconnecter</button>
                </form>
                <a href="{{ route('dashboard') }}" style="display:block;text-align:center;color:#137a50;padding:12px;">Rester connecté</a>
            </div>
        </main>
    </div>
</body>
</html>
