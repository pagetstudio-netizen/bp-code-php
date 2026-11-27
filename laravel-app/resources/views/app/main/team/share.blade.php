<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Équipe · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="/public/site/css/common.css">
    <style>
        :root { color-scheme: light; }
        .team-share-page,
        .team-share-page * { box-sizing: border-box; }
        body.team-share-page { background: #f5f7f5; color: #24312a; margin: 0; }
        .team-share-header {
            position: sticky; top: 0; z-index: 20; display: flex; align-items: center;
            min-height: 54px; padding: 0 18px; color: #fff; background: #0f7a5a;
            box-shadow: 0 2px 8px rgb(17 68 46 / 15%);
        }
        .team-share-header a { color: inherit; text-decoration: none; font-size: 24px; line-height: 1; }
        .team-share-header h1 { flex: 1; margin: 0; text-align: center; font-size: 18px; font-weight: 700; }
        .team-share-header__spacer { width: 24px; }
        .team-share-main {
            width: 100%; max-width: 620px; min-width: 0; margin: 0 auto;
            padding: 16px 14px calc(112px + env(safe-area-inset-bottom));
        }
        .team-share-card {
            min-width: 0;
            margin-bottom: 14px; padding: 18px; border-radius: 16px; background: #fff;
            box-shadow: 0 3px 12px rgb(22 51 34 / 9%);
        }
        .team-share-stats { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .team-share-stat { min-width: 0; padding: 10px 8px; text-align: center; }
        .team-share-stat + .team-share-stat { border-left: 1px solid #d8e6dc; }
        .team-share-stat__value {
            display: block; overflow-wrap: anywhere; color: #0f7a5a;
            font-size: clamp(18px, 5.5vw, 28px); font-weight: 700; line-height: 1.25;
        }
        .team-share-stat__label {
            display: block; margin-top: 6px; color: #53615a; font-size: 14px; line-height: 1.4;
        }
        .team-share-title { margin: 0 0 10px; color: #0f7a5a; font-size: 17px; font-weight: 700; }
        .team-share-description { margin: 0; color: #45524a; font-size: 14px; line-height: 1.6; }
        .team-share-code { display: flex; min-width: 0; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
        .team-share-code__value { min-width: 0; overflow-wrap: anywhere; color: #24312a; font-size: 19px; font-weight: 700; letter-spacing: .04em; }
        .team-share-link { overflow-wrap: anywhere; margin: 12px 0 0; color: #66736b; font-size: 13px; line-height: 1.45; }
        .team-share-copy {
            border: 0; border-radius: 999px; padding: 10px 17px; color: #fff;
            background: linear-gradient(105deg, #24a196, #27c85d); font: inherit;
            font-size: 14px; font-weight: 700; cursor: pointer;
        }
        .team-share-copy:focus-visible { outline: 3px solid #a9e8bd; outline-offset: 3px; }
        .team-share-feedback { min-height: 20px; margin: 10px 0 0; color: #0f7a5a; font-size: 13px; }
        .team-share-levels { display: grid; gap: 10px; margin-top: 14px; }
        .team-share-level { display: flex; justify-content: space-between; gap: 12px; padding: 11px 12px; border-radius: 10px; background: #f0f7f1; font-size: 14px; }
        .team-share-level strong { color: #0f7a5a; }
        @media (max-width: 360px) {
            .team-share-main { padding-right: 10px; padding-left: 10px; }
            .team-share-card { padding: 15px; }
            .team-share-stats { grid-template-columns: 1fr; }
            .team-share-stat + .team-share-stat { border-top: 1px solid #d8e6dc; border-left: 0; }
            .team-share-code { align-items: stretch; }
            .team-share-copy { width: 100%; }
        }
    </style>
</head>
<body class="common_body team-share-page">
    <header class="team-share-header">
        <a href="{{ route('dashboard') }}" aria-label="Retour à l’accueil">‹</a>
        <h1>Équipe</h1>
        <span class="team-share-header__spacer" aria-hidden="true"></span>
    </header>
    <main class="team-share-main">
        <section class="team-share-card team-share-stats" aria-label="Statistiques de l’équipe">
            <div class="team-share-stat">
                <span class="team-share-stat__value">{{ $teamSize }}</span>
                <span class="team-share-stat__label">Taille de l’équipe</span>
            </div>
            <div class="team-share-stat">
                <span class="team-share-stat__value">{{ price($totalCommission) }}</span>
                <span class="team-share-stat__label">Revenu total des commissions</span>
            </div>
        </section>

        <section class="team-share-card">
            <h2 class="team-share-title">Partagez votre invitation</h2>
            <p class="team-share-description">
                Invitez vos proches à rejoindre la plateforme. Votre équipe peut générer des commissions de parrainage selon son niveau.
            </p>
            <div class="team-share-levels" aria-label="Taux de commission par niveau">
                <div class="team-share-level"><span>Niveau 1</span><strong>30&nbsp;%</strong></div>
                <div class="team-share-level"><span>Niveau 2</span><strong>3&nbsp;%</strong></div>
                <div class="team-share-level"><span>Niveau 3</span><strong>2&nbsp;%</strong></div>
            </div>
        </section>

        <section class="team-share-card">
            <h2 class="team-share-title">Votre code d’invitation</h2>
            <div class="team-share-code">
                <span class="team-share-code__value">{{ auth()->user()->ref_id }}</span>
                <button class="team-share-copy" type="button" id="copy-team-invite">Copier le lien</button>
            </div>
            <p class="team-share-link">{{ $invitationLink }}</p>
            <p class="team-share-feedback" id="team-share-feedback" role="status" aria-live="polite"></p>
        </section>
    </main>
    @include('app.layout.menu')
    <script>
        document.getElementById('copy-team-invite').addEventListener('click', async function () {
            const value = @json($invitationLink);
            let copied = false;
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(value);
                    copied = true;
                }
            } catch (error) {}
            if (!copied) {
                const field = document.createElement('textarea');
                field.value = value;
                field.setAttribute('readonly', '');
                field.style.position = 'fixed';
                field.style.opacity = '0';
                document.body.appendChild(field);
                field.select();
                try { copied = document.execCommand('copy'); } catch (error) {}
                field.remove();
            }
            document.getElementById('team-share-feedback').textContent = copied
                ? 'Lien copié.'
                : 'Copie impossible. Sélectionnez le lien pour le copier.';
        });
    </script>
</body>
</html>
