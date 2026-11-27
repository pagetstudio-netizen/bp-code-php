<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Détail des filleuls — niveau {{ $level }}</title>
    <link rel="stylesheet" href="{{ asset('public') }}/public/site/layui/css/layui.css">
    <link rel="stylesheet" href="{{ asset('public') }}/public/site/css/common.css">
    <link rel="stylesheet" href="{{ asset('public') }}/public/web/css/common.css">
    <style>
        .team-level-page,
        .team-level-page * {
            box-sizing: border-box;
        }

        .common_body.team-level-page {
            min-height: 100vh;
            padding: 0 0 88px;
            background: #f2f5f3 !important;
            color: #27352e;
        }

        .team-level-page__header {
            position: fixed;
            z-index: 10000;
            top: 0;
            right: 0;
            left: 0;
            height: 54px;
            background: linear-gradient(90deg, #27c85d 0%, #24a196 100%);
            box-shadow: 0 2px 8px rgba(21, 85, 58, .16);
        }

        .team-level-page__header-inner {
            position: relative;
            display: flex;
            width: 100%;
            max-width: 540px;
            height: 54px;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
            padding: 0 14px;
        }

        .team-level-page__back {
            position: absolute;
            left: 14px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: #ffffff;
            font-size: 15px;
            text-decoration: none;
        }

        .team-level-page__back-arrow {
            font-size: 25px;
            line-height: 1;
        }

        .team-level-page__title {
            max-width: 70%;
            margin: 0;
            color: #ffffff;
            font-size: 17px;
            font-weight: 700;
            text-align: center;
        }

        .team-level-page__main {
            width: 100%;
            max-width: 540px;
            min-width: 0;
            margin: 0 auto;
            padding: 68px 13px 105px;
        }

        .team-level-page__rate {
            margin: 0 1px 5px;
            color: #168d5c;
            font-size: 14px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .team-level-page__stats {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 18px;
        }

        .team-level-page__stat {
            display: flex;
            min-width: 0;
            min-height: 112px;
            flex-direction: column;
            align-items: flex-start;
            justify-content: space-between;
            padding: 15px;
            border-radius: 13px;
            background: linear-gradient(145deg, #59b94f 0%, #27a86a 100%);
            color: #ffffff;
            box-shadow: 0 3px 9px rgba(26, 119, 75, .18);
        }

        .team-level-page__stat-label {
            font-size: 13px;
            font-weight: 600;
            line-height: 1.25;
        }

        .team-level-page__stat-value {
            max-width: 100%;
            font-size: 22px;
            font-weight: 700;
            line-height: 1.2;
            overflow-wrap: anywhere;
        }

        .team-level-page__stat-date {
            font-size: 12px;
            opacity: .9;
        }

        .team-level-page__list-heading {
            display: flex;
            min-width: 0;
            flex-wrap: wrap;
            align-items: baseline;
            justify-content: space-between;
            gap: 10px;
            margin: 18px 2px 12px;
            color: #26382e;
            font-size: 16px;
            font-weight: 700;
        }

        .team-level-page__list-count {
            color: #718077;
            font-size: 13px;
            font-weight: 400;
        }

        .team-level-page__member {
            margin-bottom: 13px;
            padding: 17px 16px;
            border: 1px solid #edf0ee;
            border-radius: 14px;
            background: #ffffff;
            box-shadow: 0 3px 10px rgba(23, 46, 35, .12);
        }

        .team-level-page__member-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding-bottom: 14px;
            border-bottom: 1px solid #edf0ee;
        }

        .team-level-page__member-phone {
            min-width: 0;
            flex: 1 1 auto;
            color: #202a24;
            font-size: 19px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .team-level-page__member-tag {
            flex: 0 0 auto;
            color: #9c916d;
            font-size: 12px;
        }

        .team-level-page__member-stats {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            padding-top: 13px;
        }

        .team-level-page__member-stat {
            display: flex;
            min-width: 0;
            flex-direction: column;
            gap: 6px;
        }

        .team-level-page__member-stat-label {
            color: #78837c;
            font-size: 12px;
            line-height: 1.3;
        }

        .team-level-page__member-stat-value {
            color: #198b5c;
            font-size: 16px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .team-level-page__empty {
            padding: 28px 18px;
            border-radius: 14px;
            background: #ffffff;
            color: #6e7972;
            font-size: 14px;
            text-align: center;
            box-shadow: 0 3px 10px rgba(23, 46, 35, .1);
        }

        @media (max-width: 360px) {
            .team-level-page__stats {
                grid-template-columns: 1fr;
                gap: 9px;
            }

            .team-level-page__stat {
                min-height: 104px;
                padding: 12px;
            }

            .team-level-page__stat-value {
                font-size: 19px;
            }

            .team-level-page__member {
                padding: 15px 12px;
            }

            .team-level-page__member-phone {
                font-size: 16px;
            }

            .team-level-page__member-stats {
                gap: 8px;
            }
        }
    </style>
</head>
<body class="common_body team-level-page">
<header class="team-level-page__header">
    <div class="team-level-page__header-inner">
        <a class="team-level-page__back" href="{{ route('team') }}">
            <span class="team-level-page__back-arrow" aria-hidden="true">‹</span>
            <span>Retour</span>
        </a>
        <h1 class="team-level-page__title">Filleuls niveau {{ $level }}</h1>
    </div>
</header>

<main class="team-level-page__main">
    <p class="team-level-page__rate">Commission de parrainage affichée : {{ $commissionRate }} %</p>
    <section class="team-level-page__stats" aria-label="Statistiques du niveau">
        <article class="team-level-page__stat">
            <span class="team-level-page__stat-label">Rechargements du jour</span>
            <strong class="team-level-page__stat-value">{{ price($todayRechargeTotal) }}</strong>
            <span class="team-level-page__stat-date">{{ now()->format('d/m/Y') }}</span>
        </article>
        <article class="team-level-page__stat">
            <span class="team-level-page__stat-label">Nombre de rechargements</span>
            <strong class="team-level-page__stat-value">{{ $todayRechargeCount }}</strong>
            <span class="team-level-page__stat-date">Aujourd’hui</span>
        </article>
    </section>

    <div class="team-level-page__list-heading">
        <span>Filleuls du niveau {{ $level }}</span>
        <span class="team-level-page__list-count">{{ $users->count() }} membre(s)</span>
    </div>

    @forelse ($users as $member)
        <article class="team-level-page__member">
            <div class="team-level-page__member-head">
                <strong class="team-level-page__member-phone">{{ $member->masked_phone }}</strong>
                <span class="team-level-page__member-tag">Filleul</span>
            </div>
            <div class="team-level-page__member-stats">
                <div class="team-level-page__member-stat">
                    <span class="team-level-page__member-stat-label">Taille de son équipe</span>
                    <strong class="team-level-page__member-stat-value">{{ $member->direct_team_size }}</strong>
                </div>
                <div class="team-level-page__member-stat">
                    <span class="team-level-page__member-stat-label">Rechargements validés</span>
                    <strong class="team-level-page__member-stat-value">{{ price($member->recharge_total) }}</strong>
                </div>
            </div>
        </article>
    @empty
        <p class="team-level-page__empty">Aucun filleul à ce niveau pour le moment.</p>
    @endforelse
</main>

@include('app.layout.menu')
<script src="{{ asset('public') }}/public/site/layui/layui.js"></script>
@include('alert-message')
</body>
</html>
