<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mon équipe</title>
    <link rel="stylesheet" href="{{asset('public')}}/public/site/layui/css/layui.css">
    <link rel="stylesheet" href="{{asset('public')}}/public/site/css/common.css">
    <link rel="stylesheet" href="{{asset('public')}}/public/web/css/common.css">
    <style>

        .invite_btn {
            width: 47%;
            height: 40px;
            text-align: center;
            line-height: 40px;
            background: #396ED1;
            border-radius: 100px 100px 100px 100px;
            cursor: pointer;
        }

        .copy_link_btn {
            font-family: Arial, Arial;
            font-weight: 700;
            font-size: 14px;
            color: #FFFFFF;

        }

        .qr_code_btn {
            font-family: Arial, Arial;
            font-weight: 700;
            font-size: 14px;
            color: #FFFFFF;
            background: #29BE71;

        }

        .label {
            font-family: Arial, Arial;
            font-weight: 400;
            font-size: 14px;
            color: #95FCBE;
            line-height: 22px;
        }

        .value {
            font-family: Arial, Arial;
            font-weight: 700;
            font-size: 24px;
            color: #FFFB00;
            line-height: 28px;
        }

        .common_card .title {
            padding-left: 10px;
            font-family: Arial, Arial;
            font-weight: 700;
            font-size: 18px;
            color: #0F7A5A;
            height: 30px;
            line-height: 30px;
            display: flex;
            justify-content: space-between;
        }

        .reward_card {
            height: auto;
            background-image: url("{{asset('public')}}/public/site/img/tasks/bg.png?t=222");
            background-size: 100%;
            background-repeat: no-repeat;
            border-radius: 15px;
            padding-top: 40px;
        }

        .reward_icon {
            height: 30px;
            width: 30px;
        }

        .reward_card .title {
            padding-left: 15px;
            font-family: Arial, Arial;
            font-weight: 400;
            font-size: 18px;
            color: #333333;
        }

        .reward_card .label {
            font-family: Arial, Arial;
            font-weight: 400;
            font-size: 14px;
            color: #333333;
            line-height: 16px;
        }

        .reward_card .value {
            font-family: Arial, Arial;
            font-weight: 400;
            font-size: 16px;
            color: #333333;
            line-height: 18px;
        }

        .reward_card .content {
            margin-bottom: 15px;
            margin-top: unset;
            width: 100%;
        }

        .reward_text {
            margin-top: 10px;
            font-family: Arial, Arial;
            font-weight: 400;
            font-size: 14px;
            color: #666666;
            line-height: 24px;
        }

        .swiper {
            /*padding: 15px;*/
        }

        .swiper-container {
            width: 100%;
            height: 186px;
            margin: 10px auto;
        }

        .swiper-slide {
            width: 160px;
            height: 170px;
            background: linear-gradient(180deg, #E6FFEF 0%, #FFFFFF 100%);
            border-radius: 12px 12px 12px 12px;
            padding: 10px;
            margin: auto;
        }

        .team_title {
            font-family: Arial, Arial;
            font-weight: 400;
            font-size: 14px;
            color: #248947;
            margin-top: 5px;
        }

        .team_invite {
            height: 32px;
            background: #FFFFFF;
            box-shadow: 0px 4px 10px 0px rgba(53, 155, 90, 0.1);
            border-radius: 10px 10px 10px 10px;
            margin-top: 10px;
            line-height: 32px;
            font-family: Arial, Arial;
            font-weight: 400;
            font-size: 13px;
            color: #369758;
        }

        .team_invite img {
            height: 20px;
            width: 20px;
            margin: 0 10px
        }

        .team_btn {
            display: inline-block;
            width: 100%;
            height: 32px;
            line-height: 32px;
            background: #359B5A;
            box-shadow: 0px 4px 10px 0px rgba(53, 155, 90, 0.1);
            border-radius: 10px 10px 10px 10px;
            font-family: Arial, Arial;
            font-weight: 400;
            font-size: 18px;
            color: #FFFFFF;
            text-align: center;
            margin-top: 10px;
        }

        .team_value {
            font-family: Arial, Arial;
            font-weight: 400;
            font-size: 18px;
            color: #369758;
            margin-top: 10px;
        }

        .team_label {
            font-family: Arial, Arial;
            font-weight: 400;
            font-size: 14px;
            color: #248947;
            margin-top: 10px;
        }
        .invite_btn {
            width: 49%;
            height: 40px;
            text-align: center;
            line-height: 40px;
            background: #396ED1;
            border-radius: 0;
            cursor: pointer;
        }
        .swiper-container {
            width: 100%;
            height: 250px;
            margin: 10px auto;
        }
        .swiper-slide {
            width: 160px;
            height: 204px;
            background: linear-gradient(180deg, #E6FFEF 0%, #FFFFFF 100%);
            border-radius: 12px 12px 12px 12px;
            padding: 10px;
            margin: auto;
        }
        .common_body {
            background: #e7e7e7 !important;
        }
        .swiper-container {
            width: 100%;
            height: 100%;
            margin: 10px auto;
        }
        .swiper-wrapper {
            display: unset;
        }
        .swiper-slide {
            width: 90%;
            height: 204px;
            padding: 10px;
            margin: 10px auto;
        }
        .team_btn {
            background: #01539f;
        }
        .top {
            background: #01539f;
        }

        .team-page,
        .team-page * {
            box-sizing: border-box;
        }

        .team-page {
            width: 100%;
            min-height: 100vh;
            margin: 0;
            padding-bottom: 110px;
            background: #e7e7e7;
            color: #243342;
            font-family: Arial, sans-serif;
        }

        .team-page__header {
            padding: 18px 18px 26px;
            color: #ffffff;
            background: linear-gradient(135deg, #014782 0%, #1769ad 100%);
        }

        .team-page__header-inner,
        .team-page__main {
            width: min(100%, 720px);
            margin: 0 auto;
        }

        .team-page__back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-height: 36px;
            color: #ffffff;
            font-size: 14px;
            text-decoration: none;
            opacity: .92;
        }

        .team-page__title {
            margin: 14px 0 4px;
            color: #ffffff;
            font-size: 23px;
            font-weight: 700;
            line-height: 1.25;
        }

        .team-page__subtitle {
            margin: 0;
            color: #d6e8f8;
            font-size: 14px;
            line-height: 1.5;
        }

        .team-page__main {
            padding: 16px 15px 0;
        }

        .team-page__card {
            margin-bottom: 14px;
            padding: 17px;
            border-radius: 15px;
            background: #ffffff;
            box-shadow: 0 4px 14px rgba(25, 75, 105, .07);
        }

        .team-page__section-title {
            margin: 0 0 14px;
            color: #0f7a5a;
            font-size: 17px;
            font-weight: 700;
        }

        .team-page__overview {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .team-page__metric {
            padding: 12px;
            border-radius: 12px;
            background: #f3faf6;
        }

        .team-page__metric-value {
            display: block;
            color: #0f7a5a;
            font-size: 24px;
            font-weight: 700;
            line-height: 1.2;
        }

        .team-page__metric-label {
            display: block;
            margin-top: 5px;
            color: #65736e;
            font-size: 12px;
            line-height: 1.4;
        }

        .team-page__invite-link {
            display: block;
            margin: 0 0 12px;
            padding: 11px 12px;
            overflow-wrap: anywhere;
            border: 1px solid #e2eee8;
            border-radius: 10px;
            background: #f8fcfa;
            color: #53645c;
            font-size: 13px;
            line-height: 1.5;
        }

        .team-page__actions {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }

        .team-page__button {
            min-height: 42px;
            padding: 10px 12px;
            border: 0;
            border-radius: 10px;
            background: #01539f;
            color: #ffffff;
            font: inherit;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
        }

        .team-page__button--secondary {
            background: #359b5a;
        }

        .team-page__button:focus-visible,
        .team-page__back:focus-visible,
        .team-page__members summary:focus-visible {
            outline: 3px solid #fedd4d;
            outline-offset: 3px;
        }

        .team-page__feedback {
            min-height: 20px;
            margin: 9px 0 0;
            color: #0f7a5a;
            font-size: 13px;
        }

        .team-page__level {
            margin-bottom: 12px;
            padding: 16px;
            border: 1px solid #e8f0eb;
            border-radius: 13px;
            background: #ffffff;
        }

        .team-page__level-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
        }

        .team-page__level-name {
            margin: 0;
            color: #0f7a5a;
            font-size: 16px;
            font-weight: 700;
        }

        .team-page__level-count {
            margin: 5px 0 0;
            color: #69756f;
            font-size: 13px;
        }

        .team-page__level-badge {
            padding: 5px 9px;
            border-radius: 999px;
            background: #eaf4fc;
            color: #01539f;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        .team-page__level-stats {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 9px;
        }

        .team-page__level-stat {
            padding: 10px;
            border-radius: 9px;
            background: #f7f9f8;
        }

        .team-page__level-stat-label {
            display: block;
            color: #758078;
            font-size: 11px;
            line-height: 1.4;
        }

        .team-page__level-stat-value {
            display: block;
            margin-top: 4px;
            color: #263a31;
            font-size: 14px;
            font-weight: 700;
        }

        .team-page__members {
            margin-top: 13px;
            border-top: 1px solid #edf1ee;
        }

        .team-page__members summary {
            padding-top: 12px;
            color: #01539f;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
        }

        .team-page__member-list {
            margin: 10px 0 0;
            padding: 0;
            list-style: none;
        }

        .team-page__member {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 0;
            border-top: 1px solid #f0f2f1;
        }

        .team-page__avatar {
            display: grid;
            flex: 0 0 36px;
            width: 36px;
            height: 36px;
            place-items: center;
            border-radius: 50%;
            background: #e7f3ec;
            color: #0f7a5a;
            font-size: 14px;
            font-weight: 700;
        }

        .team-page__member-info {
            min-width: 0;
            flex: 1;
        }

        .team-page__member-name {
            display: block;
            overflow: hidden;
            color: #2c3b33;
            font-size: 13px;
            font-weight: 700;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .team-page__member-date {
            display: block;
            margin-top: 3px;
            color: #7a857e;
            font-size: 11px;
        }

        .team-page__member-status {
            padding: 4px 7px;
            border-radius: 999px;
            background: #fff4d6;
            color: #815c00;
            font-size: 10px;
            font-weight: 700;
            white-space: nowrap;
        }

        .team-page__member-status--active {
            background: #e5f6eb;
            color: #237345;
        }

        .team-page__empty {
            margin: 12px 0 0;
            color: #748078;
            font-size: 13px;
        }

        @media (min-width: 600px) {
            .team-page__header {
                padding-right: 24px;
                padding-left: 24px;
            }

            .team-page__main {
                padding-right: 24px;
                padding-left: 24px;
            }
        }

        @media (max-width: 380px) {
            .team-page__header {
                padding: 15px 14px 22px;
            }

            .team-page__main {
                padding-right: 12px;
                padding-left: 12px;
            }

            .team-page__card {
                padding: 14px;
            }

            .team-page__actions {
                grid-template-columns: 1fr;
            }

            .team-page__level {
                padding: 13px;
            }

            .team-page__level-header {
                flex-wrap: wrap;
            }
        }

        .common_body.team-page {
            min-height: 100vh;
            padding: 12px 0 90px;
            background: #f2f5f3 !important;
            color: #20352c;
        }

        .team-page__header {
            display: none;
        }

        .team-page__main {
            width: 100%;
            max-width: 540px;
            margin: 0 auto;
            padding: 0 13px 105px;
        }

        .team-page__summary-shell {
            margin-bottom: 13px;
            padding: 25px 24px;
            border-radius: 14px;
            background: #24a196;
        }

        .team-page__overview {
            gap: 0;
            padding: 25px 10px;
            border-radius: 16px;
            background: #ffffff;
        }

        .team-page__metric {
            padding: 0 8px;
            background: transparent;
            text-align: center;
        }

        .team-page__metric + .team-page__metric {
            border-left: 1px solid #dce8e2;
        }

        .team-page__metric-value {
            color: #168d5c;
            font-size: 24px;
            font-weight: 600;
        }

        .team-page__metric-label {
            margin-top: 7px;
            color: #2d3732;
            font-size: 15px;
        }

        .team-page__invite-card,
        .team-page__instructions {
            margin-bottom: 13px;
            padding: 20px;
            border-radius: 14px;
            background: linear-gradient(102deg, #27c85d 0%, #24a196 100%);
            color: #ffffff;
            box-shadow: none;
        }

        .team-page__invite-title,
        .team-page__instructions-title {
            margin: 0 0 12px;
            color: #ffffff;
            font-size: 18px;
            font-weight: 600;
            line-height: 1.35;
        }

        .team-page__invite-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .team-page__invite-code {
            min-width: 0;
            overflow-wrap: anywhere;
            color: #ffffff;
            font-size: 23px;
            font-weight: 700;
            letter-spacing: .04em;
        }

        .team-page__button {
            flex: 0 0 auto;
            min-height: 40px;
            padding: 8px 16px;
            border-radius: 999px;
            background: #ffffff;
            color: #168d5c;
            font-size: 14px;
            font-weight: 700;
        }

        .team-page__button:hover {
            background: #f1fbf5;
        }

        .team-page__feedback {
            margin: 8px 0 0;
            color: #ffffff;
            font-size: 13px;
        }

        .team-page__instructions {
            margin-bottom: 0;
            padding: 24px 20px;
        }

        .team-page__instructions-title {
            margin-bottom: 17px;
        }

        .team-page__instructions-intro,
        .team-page__instruction-list {
            color: #ffffff;
            font-size: 15px;
            line-height: 1.42;
        }

        .team-page__instructions-intro {
            margin: 0 0 25px;
        }

        .team-page__instruction-list {
            margin: 0;
            padding-left: 22px;
        }

        .team-page__instruction-list li {
            margin: 0 0 22px;
            padding-left: 2px;
            list-style: decimal;
        }

        .team-page__instruction-list li:last-child {
            margin-bottom: 0;
        }

        .team-page__instruction-list strong {
            color: #ffffff;
            font-weight: 700;
        }

        @media (max-width: 360px) {
            .team-page__summary-shell {
                padding: 20px 15px;
            }

            .team-page__invite-card,
            .team-page__instructions {
                padding: 18px 16px;
            }

            .team-page__invite-row {
                align-items: flex-start;
                flex-direction: column;
            }
        }

        .common_body.team-page {
            min-height: 100vh;
            padding: 0 0 88px;
            background: #f2f5f3 !important;
        }

        .team-page__header {
            position: fixed;
            z-index: 10000;
            top: 0;
            right: 0;
            left: 0;
            display: block;
            height: 54px;
            padding: 0;
            background: linear-gradient(90deg, #27c85d 0%, #24a196 100%);
            box-shadow: 0 2px 8px rgba(21, 85, 58, .16);
        }

        .team-page__header-inner {
            position: relative;
            display: flex;
            align-items: center;
            width: 100%;
            max-width: 540px;
            height: 54px;
            margin: 0 auto;
            padding: 0 14px;
        }

        .team-page__back {
            position: absolute;
            left: 14px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: #ffffff;
            font-size: 15px;
            font-weight: 500;
            text-decoration: none;
        }

        .team-page__back-arrow {
            font-size: 25px;
            line-height: 1;
        }

        .team-page__title {
            margin: 0 auto;
            color: #ffffff;
            font-size: 18px;
            font-weight: 700;
        }

        .team-page__main {
            width: 100%;
            max-width: 540px;
            margin: 0 auto;
            padding: 67px 13px 105px;
        }

        .team-page__summary-shell {
            margin-bottom: 13px;
            padding: 0;
            overflow: hidden;
            border-radius: 15px;
            background: #ffffff;
            box-shadow: 0 3px 10px rgba(23, 46, 35, .14);
        }

        .team-page__overview {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0;
            padding: 24px 10px;
            background: #ffffff;
        }

        .team-page__metric {
            display: flex;
            min-width: 0;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 0 8px;
            background: transparent;
            text-align: center;
        }

        .team-page__metric + .team-page__metric {
            border-left: 1px solid #dce8e2;
        }

        .team-page__metric-value {
            color: #168d5c;
            font-size: 23px;
            font-weight: 700;
            line-height: 1.25;
            overflow-wrap: anywhere;
        }

        .team-page__metric-label {
            margin-top: 7px;
            color: #68736d;
            font-size: 14px;
            line-height: 1.3;
        }

        .team-page__level-card {
            margin-bottom: 13px;
            overflow: hidden;
            border-radius: 14px;
            background: #ffffff;
            box-shadow: 0 3px 10px rgba(23, 46, 35, .14);
        }

        .team-page__level-header {
            display: flex;
            min-height: 54px;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 16px;
            color: #ffffff;
        }

        .team-page__level-card--1 .team-page__level-header {
            background: #138140;
        }

        .team-page__level-card--2 .team-page__level-header {
            background: #c9331e;
        }

        .team-page__level-card--3 .team-page__level-header {
            background: #7d3cad;
        }

        .team-page__level-heading {
            font-size: 15px;
            font-weight: 600;
            line-height: 1.25;
        }

        .team-page__level-name {
            flex: 0 0 auto;
            color: #ffffff;
            font-size: 17px;
            font-weight: 700;
            white-space: nowrap;
        }

        .team-page__level-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            min-height: 132px;
            padding: 20px 10px;
        }

        .team-page__level-stat {
            display: flex;
            min-width: 0;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 0 8px;
            text-align: center;
        }

        .team-page__level-stat + .team-page__level-stat {
            border-left: 1px solid #dce8e2;
        }

        .team-page__level-stat-value {
            color: #168d5c;
            font-size: 22px;
            font-weight: 700;
            line-height: 1.25;
            overflow-wrap: anywhere;
        }

        .team-page__level-stat-label {
            margin-top: 7px;
            color: #737d77;
            font-size: 14px;
            line-height: 1.3;
        }

        .team-page__level-more {
            display: flex;
            min-height: 50px;
            align-items: center;
            justify-content: flex-end;
            gap: 6px;
            padding: 0 16px;
            border-top: 1px solid #edf0ee;
            color: #168d5c;
            font-size: 16px;
            font-weight: 700;
            text-decoration: none;
        }

        .team-page__level-more-arrow {
            font-size: 21px;
            line-height: 1;
        }

        @media (max-width: 360px) {
            .team-page__level-header {
                padding-right: 12px;
                padding-left: 12px;
            }

            .team-page__level-heading {
                font-size: 13px;
            }

            .team-page__level-stat-value {
                font-size: 19px;
            }
        }
    </style>
</head>
<body class="common_body team-page">
<header class="team-page__header">
    <div class="team-page__header-inner">
        <a class="team-page__back" href="{{ url('/home') }}">
            <span class="team-page__back-arrow" aria-hidden="true">‹</span>
            <span>Retour</span>
        </a>
        <h1 class="team-page__title">Équipe</h1>
    </div>
</header>
<main class="team-page__main">
    <section class="team-page__summary-shell" aria-label="Résumé de l’équipe">
        <div class="team-page__overview">
            <div class="team-page__metric">
                <span class="team-page__metric-value">{{ $team_size }}</span>
                <span class="team-page__metric-label">Taille de l’équipe</span>
            </div>
            <div class="team-page__metric">
                <span class="team-page__metric-value">{{ price($teamTotalCommission) }}</span>
                <span class="team-page__metric-label">Revenu total</span>
            </div>
        </div>
    </section>

    @foreach ($levels as $level)
        <article class="team-page__level-card team-page__level-card--{{ $level['number'] }}">
            <div class="team-page__level-header">
                <span class="team-page__level-heading">Commission de parrainage · {{ $level['rate'] }} %</span>
                <span class="team-page__level-name">Niveau {{ $level['number'] }}</span>
            </div>
            <div class="team-page__level-stats">
                <div class="team-page__level-stat">
                    <span class="team-page__level-stat-value">{{ $level['count'] }}</span>
                    <span class="team-page__level-stat-label">Filleuls</span>
                </div>
                <div class="team-page__level-stat">
                    <span class="team-page__level-stat-value">{{ price($level['commission']) }}</span>
                    <span class="team-page__level-stat-label">Revenu de commission</span>
                </div>
            </div>
            <a class="team-page__level-more" href="{{ route('team.level', ['level' => $level['number']]) }}">
                <span>Voir plus</span>
                <span class="team-page__level-more-arrow" aria-hidden="true">›</span>
            </a>
        </article>
    @endforeach
</main>

@include('app.layout.menu')
<script src="{{asset('public')}}/public/site/layui/layui.js"></script>
@include('alert-message')

</body>
</html>
