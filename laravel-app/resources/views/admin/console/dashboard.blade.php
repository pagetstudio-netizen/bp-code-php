@extends('admin.partials.master')
@section('admin_content')
<div class="console-shell overview-dashboard container-fluid">
    @include('admin.console._styles')

    @php
        $money = fn ($amount) => number_format(usd_to_fcfa((float) $amount), 0, ',', ' ') . ' F';
        $overviewCards = [
            [
                'title' => 'Utilisateurs totaux',
                'value' => number_format((int) $stats['users_total']),
                'meta' => '+' . number_format((int) $stats['new_users_today']) . " aujourd'hui",
                'icon' => 'bx-group',
                'tone' => 'orange',
            ],
            [
                'title' => 'Investisseurs actifs',
                'value' => number_format((int) $stats['active_investors']),
                'meta' => number_format((int) $stats['active_products']) . ' produits actifs',
                'icon' => 'bx-cart',
                'tone' => 'orange',
            ],
        ];
        $depositCards = [
            [
                'title' => 'Total dépôts approuvés',
                'value' => $money($stats['deposits_approved']),
                'meta' => '+' . $money($stats['deposits_today']) . " aujourd'hui",
                'icon' => 'bx-download',
                'tone' => 'green',
            ],
            [
                'title' => 'Dépôts en attente',
                'value' => $money($stats['pending_deposits_amount']),
                'meta' => number_format((int) $stats['pending_deposits_count']) . ' demande(s)',
                'icon' => 'bx-time-five',
                'tone' => 'orange',
            ],
        ];
        $withdrawalCards = [
            [
                'title' => 'Total retraits approuvés',
                'value' => $money($stats['withdrawals_approved']),
                'meta' => '+' . $money($stats['withdrawals_today']) . " aujourd'hui",
                'icon' => 'bx-upload',
                'tone' => 'red',
            ],
            [
                'title' => 'Retraits en attente',
                'value' => $money($stats['pending_withdrawals_amount']),
                'meta' => number_format((int) $stats['pending_withdrawals_count']) . ' demande(s)',
                'icon' => 'bx-time-five',
                'tone' => 'blue',
            ],
        ];
        $financeCards = [
            [
                'title' => 'Solde total plateforme',
                'value' => $money($stats['platform_balance']),
                'meta' => 'Tous les utilisateurs',
                'icon' => 'bx-wallet',
                'tone' => 'sage',
            ],
            [
                'title' => 'Gains totaux distribués',
                'value' => $money($stats['total_gains']),
                'meta' => 'Depuis le début',
                'icon' => 'bx-trending-up',
                'tone' => 'teal',
            ],
            [
                'title' => 'Commissions versées',
                'value' => $money($stats['commissions_paid']),
                'meta' => 'Parrainages',
                'icon' => 'bx-award',
                'tone' => 'orange',
            ],
        ];
    @endphp

    <header class="overview-heading">
        <div>
            <h2>Administration</h2>
            <p>Statistiques générales de la plateforme</p>
        </div>
    </header>

    @if(session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <strong>Vérifiez les dates sélectionnées.</strong>
            <ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="GET" action="{{ route('admin.console.dashboard') }}" class="overview-filter">
        <div class="overview-filter-title"><i class="bx bx-calendar" aria-hidden="true"></i><span>Filtrer par date</span></div>
        <div class="overview-filter-fields">
            <label class="sr-only" for="overview-from">Date de début</label>
            <input id="overview-from" class="form-control" type="date" name="from" value="{{ data_get($filters, 'from') }}" aria-label="Date de début">
            <label class="sr-only" for="overview-to">Date de fin</label>
            <input id="overview-to" class="form-control" type="date" name="to" value="{{ data_get($filters, 'to') }}" aria-label="Date de fin">
        </div>
        <button class="btn overview-apply" type="submit">Appliquer</button>
    </form>

    @foreach([
        ['title' => 'Vue générale', 'cards' => $overviewCards],
        ['title' => 'Dépôts', 'cards' => $depositCards],
        ['title' => 'Retraits', 'cards' => $withdrawalCards],
    ] as $section)
        <section class="overview-section" aria-labelledby="section-{{ \Illuminate\Support\Str::slug($section['title']) }}">
            <h3 id="section-{{ \Illuminate\Support\Str::slug($section['title']) }}">{{ $section['title'] }}</h3>
            <div class="overview-stats-grid">
                @foreach($section['cards'] as $card)
                    <article class="overview-stat-card">
                        <div class="overview-stat-copy">
                            <p class="overview-stat-title">{{ $card['title'] }}</p>
                            <strong class="overview-stat-value">{{ $card['value'] }}</strong>
                            <span class="overview-stat-meta">{{ $card['meta'] }}</span>
                        </div>
                        <span class="overview-stat-icon tone-{{ $card['tone'] }}" aria-hidden="true">
                            <i class="bx {{ $card['icon'] }}"></i>
                        </span>
                    </article>
                @endforeach
            </div>
        </section>
    @endforeach

    <section class="overview-section" aria-labelledby="section-finances">
        <h3 id="section-finances">Finances</h3>
        <div class="overview-finance-list">
            @foreach($financeCards as $card)
                <article class="overview-stat-card overview-stat-card-wide">
                    <div class="overview-stat-copy">
                        <p class="overview-stat-title">{{ $card['title'] }}</p>
                        <strong class="overview-stat-value">{{ $card['value'] }}</strong>
                        <span class="overview-stat-meta">{{ $card['meta'] }}</span>
                    </div>
                    <span class="overview-stat-icon tone-{{ $card['tone'] }}" aria-hidden="true">
                        <i class="bx {{ $card['icon'] }}"></i>
                    </span>
                </article>
            @endforeach
        </div>
    </section>
</div>

<style>
    .overview-dashboard {
        --overview-ink: #171d28;
        --overview-muted: #656d78;
        --overview-border: #e0e3e8;
        --overview-page: #f4f5f9;
        padding: 1.1rem 1.25rem 2rem;
        color: var(--overview-ink);
        background: var(--overview-page);
        min-height: calc(100vh - 5rem);
    }
    .overview-heading { margin: 0 0 1.15rem; }
    .overview-heading h2 { margin: 0; color: #192235; font-size: 1.55rem; font-weight: 700; }
    .overview-heading p { margin: .25rem 0 0; color: var(--overview-muted); }
    .overview-filter {
        margin-bottom: 1.2rem;
        padding: 1.1rem 1.2rem;
        background: #fff;
        border: 1px solid var(--overview-border);
        border-radius: 16px;
        box-shadow: 0 2px 4px rgba(27, 38, 55, .04);
    }
    .overview-filter-title { display:flex; align-items:center; gap:.55rem; margin-bottom:.8rem; color:#303846; font-size:1rem; font-weight:500; }
    .overview-filter-title i { color:#5f6977; font-size:1.2rem; }
    .overview-filter-fields { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.6rem; }
    .overview-filter-fields .form-control { height:2.9rem; border:1px solid #d8dce3; border-radius:9px; background:#f7f8fb; color:#303846; }
    .overview-apply { margin-top:.6rem; min-width:6.5rem; padding:.55rem 1rem; border:1px solid #4a7100; border-radius:8px; background:#4a7100; color:#fff; font-weight:600; }
    .overview-apply:hover, .overview-apply:focus { border-color:#385900; background:#385900; color:#fff; }
    .overview-section { margin-top:1.25rem; }
    .overview-section h3 { margin:0 0 .7rem; color:#59616d; font-size:1.05rem; font-weight:500; }
    .overview-stats-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.8rem; }
    .overview-finance-list { display:grid; grid-template-columns:1fr; gap:.8rem; }
    .overview-stat-card {
        position:relative;
        display:flex;
        min-height:8.5rem;
        align-items:flex-start;
        justify-content:space-between;
        gap:.6rem;
        padding:1rem;
        overflow:hidden;
        background:#fff;
        border:1px solid var(--overview-border);
        border-radius:16px;
        box-shadow:0 2px 4px rgba(27, 38, 55, .045);
    }
    .overview-stat-copy { min-width:0; }
    .overview-stat-title { max-width:12rem; margin:0 0 .45rem; color:#666e79; font-size:.92rem; line-height:1.35; }
    .overview-stat-value { display:block; color:#171d28; font-size:1.35rem; font-weight:700; line-height:1.25; overflow-wrap:anywhere; }
    .overview-stat-meta { display:block; margin-top:.4rem; color:#707782; font-size:.88rem; line-height:1.35; }
    .overview-stat-icon { display:flex; width:3.25rem; height:3.25rem; flex:0 0 3.25rem; align-items:center; justify-content:center; border-radius:50%; font-size:1.45rem; }
    .tone-orange { color:#ed792e; background:#ffeadc; }
    .tone-green { color:#357e4b; background:#d9f4e6; }
    .tone-red { color:#dc5660; background:#fbe1e4; }
    .tone-blue { color:#548fc5; background:#dceefa; }
    .tone-sage { color:#547b28; background:#e4ebd7; }
    .tone-teal { color:#20a889; background:#d9f3ed; }
    @media (min-width: 1200px) {
        .overview-dashboard { padding:1.5rem 1.7rem 2.5rem; }
        .overview-stat-card { min-height:9rem; padding:1.15rem 1.25rem; }
        .overview-stat-value { font-size:1.55rem; }
    }
    @media (max-width: 380px) {
        .overview-dashboard { padding-right:.65rem; padding-left:.65rem; }
        .overview-stats-grid { gap:.5rem; }
        .overview-stat-card { min-height:8rem; padding:.8rem; }
        .overview-stat-icon { width:2.6rem; height:2.6rem; flex-basis:2.6rem; font-size:1.2rem; }
        .overview-stat-title { font-size:.82rem; }
        .overview-stat-value { font-size:1.15rem; }
    }
</style>
@endsection
