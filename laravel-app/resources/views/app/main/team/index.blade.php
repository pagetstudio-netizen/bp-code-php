<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Team</title>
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

        .team-page {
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
    </style>
</head>
<body class="common_body team-page">
@php
    $teamActiveCount = $first_level_users->where('investor', 1)->count()
        + $second_level_users->where('investor', 1)->count()
        + $third_level_users->where('investor', 1)->count();
    $inviteCode = auth()->user()->ref_id;
    $inviteLink = url('register') . '?shareCode=' . urlencode($inviteCode);
    $teamLevels = [
        [
            'number' => '01',
            'members' => $first_level_users,
            'deposits' => $lv1Recharge,
            'withdrawals' => $lv1Withdraw,
            'commission' => $levelTotalCommission1,
        ],
        [
            'number' => '02',
            'members' => $second_level_users,
            'deposits' => $lv2Recharge,
            'withdrawals' => $lv2Withdraw,
            'commission' => $levelTotalCommission2,
        ],
        [
            'number' => '03',
            'members' => $third_level_users,
            'deposits' => $lv3Recharge,
            'withdrawals' => $lv3Withdraw,
            'commission' => $levelTotalCommission3,
        ],
    ];
@endphp

<header class="team-page__header">
    <div class="team-page__header-inner">
        <a class="team-page__back" href="{{ url('/home') }}" aria-label="Back to home">
            <span aria-hidden="true">&larr;</span>
            <span>Home</span>
        </a>
        <h1 class="team-page__title">My Team</h1>
        <p class="team-page__subtitle">Track your referrals and team activity across three levels.</p>
    </div>
</header>

<main class="team-page__main">
    <section class="team-page__card" aria-labelledby="team-overview-title">
        <h2 class="team-page__section-title" id="team-overview-title">Team overview</h2>
        <div class="team-page__overview">
            <div class="team-page__metric">
                <span class="team-page__metric-value">{{ $team_size }}</span>
                <span class="team-page__metric-label">Total team members</span>
            </div>
            <div class="team-page__metric">
                <span class="team-page__metric-value">{{ $teamActiveCount }}</span>
                <span class="team-page__metric-label">Active members</span>
            </div>
        </div>
    </section>

    <section class="team-page__card" aria-labelledby="team-invite-title">
        <h2 class="team-page__section-title" id="team-invite-title">Invite your team</h2>
        <p class="team-page__invite-link">{{ $inviteLink }}</p>
        <div class="team-page__actions">
            <button class="team-page__button" type="button" data-copy-value="{{ $inviteLink }}" data-copy-label="Invitation link">
                Copy invitation link
            </button>
            <button class="team-page__button team-page__button--secondary" type="button" data-copy-value="{{ $inviteCode }}" data-copy-label="Invitation code">
                Copy invitation code
            </button>
        </div>
        <p class="team-page__feedback" id="team-copy-feedback" role="status" aria-live="polite"></p>
    </section>

    <section aria-labelledby="team-levels-title">
        <h2 class="team-page__section-title" id="team-levels-title">Team by level</h2>
        @foreach ($teamLevels as $level)
            @php
                $members = $level['members'];
                $activeMembers = $members->where('investor', 1)->count();
            @endphp
            <article class="team-page__level" id="team-level-{{ $level['number'] }}">
                <div class="team-page__level-header">
                    <div>
                        <h3 class="team-page__level-name">Level {{ $level['number'] }}</h3>
                        <p class="team-page__level-count">{{ $activeMembers }} active / {{ $members->count() }} total</p>
                    </div>
                    <span class="team-page__level-badge">{{ $members->count() }} members</span>
                </div>

                <div class="team-page__level-stats">
                    <div class="team-page__level-stat">
                        <span class="team-page__level-stat-label">Approved deposits</span>
                        <span class="team-page__level-stat-value">{{ price($level['deposits']) }}</span>
                    </div>
                    <div class="team-page__level-stat">
                        <span class="team-page__level-stat-label">Approved withdrawals</span>
                        <span class="team-page__level-stat-value">{{ price($level['withdrawals']) }}</span>
                    </div>
                    <div class="team-page__level-stat">
                        <span class="team-page__level-stat-label">Commission earned</span>
                        <span class="team-page__level-stat-value">{{ price($level['commission']) }}</span>
                    </div>
                    <div class="team-page__level-stat">
                        <span class="team-page__level-stat-label">Active members</span>
                        <span class="team-page__level-stat-value">{{ $activeMembers }}</span>
                    </div>
                </div>

                @if ($members->isNotEmpty())
                    <details class="team-page__members">
                        <summary>View {{ $members->count() }} team members</summary>
                        <ul class="team-page__member-list">
                            @foreach ($members as $member)
                                @php
                                    $memberName = $member->username ?: ($member->name ?: 'Member');
                                    $isActiveMember = (int) $member->investor === 1;
                                @endphp
                                <li class="team-page__member">
                                    <span class="team-page__avatar" aria-hidden="true">{{ strtoupper(substr($memberName, 0, 1)) }}</span>
                                    <span class="team-page__member-info">
                                        <span class="team-page__member-name">{{ $memberName }}</span>
                                        <span class="team-page__member-date">
                                            Joined {{ optional($member->created_at)->format('M d, Y') ?: '—' }}
                                        </span>
                                    </span>
                                    <span class="team-page__member-status {{ $isActiveMember ? 'team-page__member-status--active' : '' }}">
                                        {{ $isActiveMember ? 'Active' : 'Not active' }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @else
                    <p class="team-page__empty">No members in this level yet.</p>
                @endif
            </article>
        @endforeach
    </section>
</main>

@include('app.layout.menu')
<script src="{{asset('public')}}/public/site/layui/layui.js"></script>
@include('alert-message')
<script>
    const copyFeedback = document.getElementById('team-copy-feedback');
    let feedbackTimeout;

    document.querySelectorAll('[data-copy-value]').forEach((button) => {
        button.addEventListener('click', async () => {
            const value = button.dataset.copyValue || '';
            let copied = false;

            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(value);
                    copied = true;
                }
            } catch (error) {
                copied = false;
            }

            if (!copied) {
                const temporaryField = document.createElement('textarea');
                temporaryField.value = value;
                temporaryField.setAttribute('readonly', '');
                temporaryField.style.position = 'fixed';
                temporaryField.style.opacity = '0';
                document.body.appendChild(temporaryField);
                temporaryField.select();

                try {
                    copied = document.execCommand('copy');
                } catch (error) {
                    copied = false;
                }

                temporaryField.remove();
            }

            copyFeedback.textContent = copied
                ? `${button.dataset.copyLabel} copied.`
                : 'Copy failed. Please copy the value manually.';
            window.clearTimeout(feedbackTimeout);
            feedbackTimeout = window.setTimeout(() => {
                copyFeedback.textContent = '';
            }, 3500);
        });
    });
</script>

</body>
</html>
