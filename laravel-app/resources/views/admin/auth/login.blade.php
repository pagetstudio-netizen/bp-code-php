<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Connexion admin | {{ env('APP_NAME') }}</title>
    <link rel="stylesheet" href="{{ asset('public') }}/admin/app-assets/login.css">
    <style>
        .box-background--white {
            background-color: #ffffff;
        }
        .formbg { background: #f4f7f3; }
        h1, h1 a { color: #425c49; text-decoration: none; }
        input[type="submit"] { background-color: #425c49; box-shadow: none; }
    </style>
</head>
<body>
<div class="login-root">
    <div class="box-root flex-flex flex-direction--column" style="min-height: 100vh;flex-grow: 1;">
        <div class="loginbackground box-background--white padding-top--64">
            <div class="loginbackground-gridContainer">
                <div class="box-root flex-flex" style="grid-area: top / start / 8 / end;">
                    <div class="box-root" style="background-image: linear-gradient(white 0%, rgb(247, 250, 252) 33%); flex-grow: 1;">
                    </div>
                </div>
                <div class="box-root flex-flex" style="grid-area: 4 / 2 / auto / 5;">
                    <div class="box-root box-divider--light-all-2 animationLeftRight tans3s" style="flex-grow: 1;"></div>
                </div>
                <div class="box-root flex-flex" style="grid-area: 6 / start / auto / 2;">
                    <div class="box-root box-background--blue800" style="flex-grow: 1;"></div>
                </div>
                <div class="box-root flex-flex" style="grid-area: 7 / start / auto / 4;">
                    <div class="box-root box-background--blue animationLeftRight" style="flex-grow: 1;"></div>
                </div>
                <div class="box-root flex-flex" style="grid-area: 8 / 4 / auto / 6;">
                    <div class="box-root box-background--gray100 animationLeftRight tans3s" style="flex-grow: 1;"></div>
                </div>
                <div class="box-root flex-flex" style="grid-area: 2 / 15 / auto / end;">
                    <div class="box-root box-background--cyan200 animationRightLeft tans4s" style="flex-grow: 1;"></div>
                </div>
                <div class="box-root flex-flex" style="grid-area: 3 / 14 / auto / end;">
                    <div class="box-root box-background--blue animationRightLeft" style="flex-grow: 1;"></div>
                </div>
                <div class="box-root flex-flex" style="grid-area: 4 / 17 / auto / 20;">
                    <div class="box-root box-background--gray100 animationRightLeft tans4s" style="flex-grow: 1;"></div>
                </div>
                <div class="box-root flex-flex" style="grid-area: 5 / 14 / auto / 17;">
                    <div class="box-root box-divider--light-all-2 animationRightLeft tans3s" style="flex-grow: 1;"></div>
                </div>
            </div>
        </div>
        <div class="box-root padding-top--24 flex-flex flex-direction--column" style="flex-grow: 1; z-index: 9;">
            <div class="box-root padding-top--48 padding-bottom--24 flex-flex flex-justifyContent--center">
                <h1>Administration · {{ env('APP_NAME') }}</h1>
            </div>
            <div class="formbg-outer">
                <div class="formbg">
                    <div class="formbg-inner padding-horizontal--48">
                        @if ($errors->any() || session('error'))
                            <div role="alert" style="margin-bottom:16px;padding:12px;border-radius:6px;background:#FFF1F0;color:#A93226;">
                                @if (session('error'))
                                    {{ session('error') }}
                                @else
                                    {{ $errors->first() }}
                                @endif
                            </div>
                        @endif
                        <span class="padding-bottom--15">Administrateur principal</span>
                        @if(config('admin.primary_login.enabled'))
                        <form id="primary-admin-login" method="POST" action="{{ route('admin.login-submit') }}">
                            @csrf
                            <input type="hidden" name="auth_mode" value="primary">
                            <div class="field padding-bottom--24">
                                <label for="primary-phone">Numéro de connexion</label>
                                <input id="primary-phone" type="tel" name="phone" autocomplete="username" required>
                            </div>
                            <div class="field padding-bottom--24">
                                <label for="primary-pin">Code PIN</label>
                                <input id="primary-pin" type="password" name="pin" inputmode="numeric" autocomplete="one-time-code" required>
                            </div>
                            <div class="field padding-bottom--24">
                                <label for="primary-password">Mot de passe administrateur</label>
                                <input id="primary-password" type="password" name="password" autocomplete="current-password" required>
                            </div>
                            <div class="field padding-bottom--24">
                                <input type="submit" name="submit" value="Se connecter">
                            </div>
                        </form>
                        @else
                            <p class="padding-bottom--15">La connexion principale n’est pas encore configurée.</p>
                        @endif
                        <hr>
                        <span class="padding-bottom--15">Administrateur délégué</span>
                        <form id="delegated-admin-login" method="POST" action="{{ route('admin.login-submit') }}">
                            @csrf
                            <input type="hidden" name="auth_mode" value="delegated">
                            <div class="field padding-bottom--24">
                                <label for="delegated-email">Adresse e-mail</label>
                                <input id="delegated-email" type="email" name="email" autocomplete="username" required>
                            </div>
                            <div class="field padding-bottom--24">
                                <label for="delegated-password">Mot de passe</label>
                                <input id="delegated-password" type="password" name="password" autocomplete="current-password" required>
                            </div>
                            <div class="field padding-bottom--24">
                                <input type="submit" name="submit" value="Se connecter">
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
