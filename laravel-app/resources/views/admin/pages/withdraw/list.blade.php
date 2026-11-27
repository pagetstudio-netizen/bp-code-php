@extends('admin.partials.master')
@section('admin_content')
@php
    $adminLevel = auth('admin')->user()->access_level ?? 'support';
    $canOperate = in_array($adminLevel, ['super_admin', 'operations'], true);
    $currentSearch = data_get($filters, 'search');
    $tabSearch = array_filter([
        'search' => $currentSearch,
        'country' => data_get($filters, 'country'),
        'from' => data_get($filters, 'from'),
        'to' => data_get($filters, 'to'),
    ]);
    $tabs = [
        ['key' => 'all', 'label' => 'Tous', 'route' => 'admin.withdraw.all'],
        ['key' => 'pending', 'label' => 'En attente', 'route' => 'admin.withdraw.pending'],
        ['key' => 'processing', 'label' => 'En traitement', 'route' => 'admin.withdraw.process'],
        ['key' => 'approved', 'label' => 'Approuvés', 'route' => 'admin.withdraw.approved'],
        ['key' => 'rejected', 'label' => 'Rejetés', 'route' => 'admin.withdraw.rejected'],
    ];
    $countryCodes = ['+229' => 'BJ', '+228' => 'TG', '+225' => 'CI', '+237' => 'CM'];
@endphp
@include('admin.console._styles')

<main class="admin-withdrawals-page">
    <header class="withdrawals-page-heading"><h2>Administration</h2></header>

    <nav class="withdrawals-top-tabs" aria-label="Navigation administration">
        <a href="{{ route('admin.console.dashboard') }}">Tableau de bord</a>
        <a href="{{ route('admin.payment.pending') }}">Dépôts</a>
        <a href="{{ route('admin.withdraw.pending') }}" class="is-current" aria-current="page">Retraits</a>
        <a href="{{ route('admin.console.users.index') }}">Utilisateurs</a>
        @if(in_array($adminLevel, ['super_admin', 'operations'], true))
            <a href="{{ route('admin.console.products.index') }}">Produits</a>
        @endif
    </nav>

    @if(session('success'))
        <div class="alert alert-success withdrawals-alert" role="status">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger withdrawals-alert" role="alert">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger withdrawals-alert" role="alert">
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    @if(($statusCounts['pending'] ?? 0) > 0)
        <div class="withdrawals-pending-notice">
            <span class="withdrawal-pending-dot" aria-hidden="true"></span>
            <span>{{ number_format((int) $statusCounts['pending']) }} retraits en attente de traitement</span>
        </div>
    @endif

    <form method="GET" action="{{ url()->current() }}" class="withdrawals-search-form">
        <div class="withdrawals-search">
            <i class="bx bx-search" aria-hidden="true"></i>
            <label class="sr-only" for="withdraw-search">Rechercher par numéro ou nom</label>
            <input id="withdraw-search" type="search" name="search" value="{{ $currentSearch }}"
                   placeholder="Rechercher par numéro ou nom...">
            @if($currentSearch)
                <a href="{{ url()->current() }}" class="clear-withdraw-search" aria-label="Effacer la recherche">&times;</a>
            @endif
        </div>
        <details class="withdrawals-advanced-filter">
            <summary>Filtres avancés</summary>
            <div class="withdrawals-advanced-grid">
                <label>Pays
                    <select class="form-control" name="country">
                        <option value="">Tous les pays</option>
                        @foreach($countries as $country)
                            <option value="{{ $country->code }}" @selected(data_get($filters, 'country') === $country->code)>{{ $country->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Du <input class="form-control" type="date" name="from" value="{{ data_get($filters, 'from') }}"></label>
                <label>Au <input class="form-control" type="date" name="to" value="{{ data_get($filters, 'to') }}"></label>
                <button class="withdrawal-filter-button" type="submit">Appliquer</button>
            </div>
        </details>
    </form>

    <div class="withdrawals-toolbar">
        <nav class="withdrawal-status-tabs" aria-label="Filtrer les retraits">
            @foreach($tabs as $tab)
                <a href="{{ route($tab['route'], $tabSearch) }}"
                   class="withdrawal-status-tab {{ $status === $tab['key'] ? 'is-active' : '' }}"
                   @if($status === $tab['key']) aria-current="page" @endif>
                    {{ $tab['label'] }}
                    @if($tab['key'] === 'pending') ({{ number_format((int) $statusCounts['pending']) }}) @endif
                </a>
            @endforeach
        </nav>
        <span class="withdrawals-result-count">{{ number_format($withdraws->total()) }} retrait(s)</span>
    </div>

    <div class="withdrawal-card-list">
        @forelse($withdraws as $row)
            @php
                $isPpaypros = $row->provider === 'ppaypros';
                $isPending = $row->status === 'pending';
                $userName = $row->user->name ?? $row->user->username ?? 'Utilisateur';
                $isPromoter = (bool) ($row->user->is_promoter ?? false);
                $phone = $row->user->phone ?? $row->number ?? '—';
                $phoneCode = $row->user->phone_code ?? null;
                $countryCode = $row->provider_country ?: ($countryCodes[$phoneCode] ?? null);
                $countryName = $countryCode
                    ? config('ppaypros.countries.' . $countryCode . '.name', $countryCode)
                    : '—';
                $accountInfo = json_decode((string) $row->account_info, true) ?: [];
                $receiverNumber = $accountInfo['bank_account'] ?? $row->number ?? '—';
                $receiverName = $accountInfo['full_name'] ?? $row->user->realname ?? $row->user->name ?? '—';
                $operatorName = $row->method_name ?: ($row->payment_method->name ?? $row->user->gateway_method ?? '—');
                $date = $row->created_at?->format('d/m/Y à H:i') ?? '—';
                $statusLabel = match ($row->status) {
                    'processing' => 'En traitement',
                    'approved' => 'Approuvé',
                    'rejected' => 'Rejeté',
                    default => 'En attente',
                };
                $providerStatusLabel = match ($row->provider_status) {
                    'submitting' => 'Envoi en cours',
                    'unknown' => 'À vérifier',
                    'processing' => 'En cours',
                    'paid' => 'Payé',
                    'paid_after_rejection' => 'Payé après refus',
                    'failed' => 'Échec',
                    'closed' => 'Clôturé',
                    default => $row->provider_status,
                };
                $ppayprosCountryCode = filled($row->provider_country)
                    ? strtoupper((string) $row->provider_country)
                    : ($countryCodes[$phoneCode] ?? null);
                $ppayprosCountry = $ppayprosCountryCode
                    ? config('ppaypros.countries.' . $ppayprosCountryCode)
                    : null;
                $ppayprosReady = $ppayprosCountry
                    && filled($ppayprosCountry['mch_no'] ?? null)
                    && filled($ppayprosCountry['app_id'] ?? null)
                    && filled($ppayprosCountry['private_key'] ?? null);
            @endphp
            <article class="withdrawal-card {{ $isPending ? 'withdrawal-card-pending' : '' }}">
                <header class="withdrawal-card-header">
                    <div>
                        <h3>{{ $userName }} @if($isPromoter)<span class="admin-promoter-badge">Promoteur</span>@endif</h3>
                        <p>{{ $phone }}</p>
                        <p class="withdrawal-country">Pays: {{ $countryCode ?: $countryName }}</p>
                    </div>
                    <span class="withdrawal-status-badge status-{{ $row->status === 'pending' ? 'pending' : ($row->status === 'approved' ? 'approved' : ($row->status === 'rejected' ? 'rejected' : 'processing')) }}">
                        {{ $statusLabel }}
                    </span>
                </header>

                <div class="withdrawal-detail-list">
                    <div class="withdrawal-detail">
                        <span>Numéro de commande</span>
                        <strong>{{ $row->oid ?: '—' }}</strong>
                    </div>
                    <div class="withdrawal-detail-pair">
                        <div class="withdrawal-detail">
                            <span>Montant demandé</span>
                            <strong>{{ price($row->amount) }}</strong>
                        </div>
                        <div class="withdrawal-detail">
                            <span>Montant net</span>
                            <strong class="withdrawal-net">{{ price($row->final_amount) }}</strong>
                        </div>
                        <div class="withdrawal-detail">
                            <span>Frais</span>
                            <strong class="withdrawal-fee">{{ price($row->charge) }}</strong>
                        </div>
                        <div class="withdrawal-detail">
                            <span>Moyen</span>
                            <strong>{{ $operatorName }}</strong>
                        </div>
                    </div>
                    <div class="withdrawal-detail">
                        <span>Numéro de réception</span>
                        <strong>{{ $receiverNumber }}@if($receiverName && $receiverName !== '—') - {{ $receiverName }}@endif</strong>
                    </div>
                    <div class="withdrawal-detail">
                        <span>Date et heure</span>
                        <strong>{{ $date }}</strong>
                    </div>
                    @if($isPpaypros)
                        <div class="withdrawal-provider-references">
                            <div class="withdrawal-detail">
                                <span>Référence marchand PPayPros</span>
                                <strong>{{ $row->provider_order_id ?: 'En attente de référence' }}</strong>
                            </div>
                            <div class="withdrawal-detail">
                                <span>Référence de transfert fournisseur</span>
                                <strong>{{ $row->provider_transfer_id ?: 'En attente de transfert' }}</strong>
                            </div>
                            @if($providerStatusLabel)
                                <div class="withdrawal-detail">
                                    <span>Statut fournisseur</span>
                                    <strong>{{ $providerStatusLabel }}</strong>
                                </div>
                            @endif
                            @if(filled($row->provider_error))
                                <div class="withdrawal-detail provider-error-detail">
                                    <span>Motif réel de l’erreur API</span>
                                    <strong>{{ $row->provider_error }}</strong>
                                </div>
                            @elseif(in_array($row->provider_status, ['failed', 'closed'], true))
                                <div class="withdrawal-detail provider-error-detail">
                                    <span>Motif réel de l’erreur API</span>
                                    <strong>Aucun détail supplémentaire n’a été renvoyé par le fournisseur.</strong>
                                </div>
                            @endif
                        </div>
                    @elseif($row->trx)
                        <div class="withdrawal-detail">
                            <span>Référence de transaction</span>
                            <strong>{{ $row->trx }}</strong>
                        </div>
                    @endif
                </div>

                @if($canOperate)
                    <div class="withdrawal-card-actions">
                        @if($isPpaypros && in_array($row->status, ['pending', 'processing'], true))
                            <form method="POST" action="{{ route('admin.withdraw.ppaypros.send', $row->id) }}">
                                @csrf
                                <input type="hidden" name="reason" value="Vérification du statut PPayPros">
                                <button class="withdrawal-action-button action-check" type="submit">
                                    <i class="bx bx-refresh" aria-hidden="true"></i>
                                    {{ $row->status === 'processing' ? 'Vérifier PPayPros' : 'Vérifier le statut' }}
                                </button>
                            </form>
                        @elseif($isPending)
                            <form method="POST" action="{{ route('admin.withdraw.ppaypros.send', $row->id) }}"
                                  onsubmit="return confirm('Envoyer ce retrait à PPayPros ?')">
                                @csrf
                                <input type="hidden" name="reason" value="Envoi au fournisseur demandé par l’administrateur">
                                <button class="withdrawal-action-button action-send" type="submit" {{ $ppayprosReady ? '' : 'disabled' }}>
                                    <i class="bx bx-send" aria-hidden="true"></i>
                                    {{ $ppayprosReady ? 'Envoyer à PPayPros' : 'PPayPros non configuré' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('withdraw.status.change', $row->id) }}"
                                  onsubmit="return confirm('Valider manuellement ce retrait ?')">
                                @csrf
                                <input type="hidden" name="status" value="approved">
                                <input type="hidden" name="note" value="Validation manuelle par l’administrateur">
                                <button class="withdrawal-action-button action-approve" type="submit">
                                    <i class="bx bx-check" aria-hidden="true"></i> Valider
                                </button>
                            </form>
                            <form method="POST" action="{{ route('withdraw.status.change', $row->id) }}"
                                  onsubmit="return confirm('Refuser ce retrait et restituer le montant au compte ?')">
                                @csrf
                                <input type="hidden" name="status" value="rejected">
                                <input type="hidden" name="note" value="Refus manuel par l’administrateur">
                                <button class="withdrawal-action-button action-reject" type="submit">
                                    <i class="bx bx-x" aria-hidden="true"></i> Rejeter
                                </button>
                            </form>
                        @elseif($row->status === 'processing')
                            <span class="withdrawal-action-note">En attente de confirmation du fournisseur.</span>
                        @endif
                    </div>
                @else
                    <div class="withdrawal-action-note">Consultation uniquement</div>
                @endif
            </article>
        @empty
            <div class="withdrawal-empty-state">Aucun retrait ne correspond à cette recherche.</div>
        @endforelse
    </div>

    @if(method_exists($withdraws, 'links'))
        <div class="withdrawals-pagination">{{ $withdraws->links('pagination::bootstrap-4') }}</div>
    @endif
</main>

<style>
    .admin-withdrawals-page {
        --withdrawal-ink:#17202d;
        --withdrawal-muted:#68717d;
        --withdrawal-border:#dfe3e9;
        padding:0 1.25rem 2rem;
        background:#f4f5f9;
        min-height:calc(100vh - 4rem);
        color:var(--withdrawal-ink);
    }
    .withdrawals-page-heading { padding:.85rem 0 .7rem; }
    .withdrawals-page-heading h2 { margin:0; color:#182238; font-size:1.5rem; font-weight:700; }
    .withdrawals-top-tabs {
        display:flex; gap:.35rem; margin:0 -1.25rem 1.1rem; padding:.4rem 1.25rem;
        overflow-x:auto; background:#eceef3; scrollbar-width:thin;
    }
    .withdrawals-top-tabs a {
        flex:0 0 auto; padding:.55rem .85rem; border-radius:8px; color:#626b77;
        font-size:.95rem; text-decoration:none; white-space:nowrap;
    }
    .withdrawals-top-tabs a.is-current { color:#17202d; background:#fff; box-shadow:0 1px 4px rgba(20,30,45,.08); }
    .withdrawals-alert { border-radius:12px; }
    .withdrawals-pending-notice {
        display:flex; align-items:center; gap:.65rem; margin:0 0 1rem; padding:.9rem 1rem;
        border:1px solid #f1e6a6; border-radius:14px; background:#fffceb; color:#987324; font-size:1rem;
    }
    .withdrawal-pending-dot { width:.6rem; height:.6rem; flex:0 0 .6rem; border-radius:50%; background:#e9bf32; }
    .withdrawals-search {
        display:flex; align-items:center; gap:.65rem; height:3.1rem; padding:0 .9rem;
        border:1px solid #cfd4dd; border-radius:10px; background:#f8f9fc; color:#6a7380;
    }
    .withdrawals-search > i { font-size:1.25rem; }
    .withdrawals-search input { width:100%; min-width:0; border:0; outline:0; background:transparent; color:#242c38; font-size:1.03rem; }
    .withdrawals-search input::placeholder { color:#747c87; opacity:1; }
    .clear-withdraw-search { color:#727b87; font-size:1.5rem; line-height:1; text-decoration:none; }
    .withdrawals-advanced-filter { margin:.5rem 0 .9rem; color:#6d7682; font-size:.85rem; }
    .withdrawals-advanced-filter summary { cursor:pointer; }
    .withdrawals-advanced-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:.6rem; align-items:end; margin-top:.5rem; }
    .withdrawals-advanced-grid label { display:grid; gap:.2rem; margin:0; }
    .withdrawals-advanced-grid .form-control { height:2.5rem; border:1px solid #d8dce3; border-radius:8px; background:#fff; }
    .withdrawal-filter-button { min-height:2.5rem; padding:.45rem .8rem; border:1px solid #4a7100; border-radius:8px; background:#4a7100; color:#fff; }
    .withdrawals-toolbar { display:flex; align-items:center; justify-content:space-between; gap:.5rem; margin-bottom:.95rem; }
    .withdrawal-status-tabs { display:flex; min-width:0; gap:.45rem; overflow-x:auto; scrollbar-width:thin; }
    .withdrawal-status-tab {
        flex:0 0 auto; padding:.6rem .85rem; border:1px solid #d9dde4; border-radius:9px;
        background:#f7f8fa; color:#2a313c; font-size:.9rem; text-decoration:none; white-space:nowrap;
    }
    .withdrawal-status-tab.is-active { border-color:#4a7100; background:#4a7100; color:#fff; }
    .withdrawals-result-count { color:#727b87; font-size:.8rem; white-space:nowrap; }
    .withdrawal-card-list { display:grid; gap:.9rem; }
    .withdrawal-card {
        padding:1rem; border:1px solid var(--withdrawal-border); border-radius:16px;
        background:#fff; box-shadow:0 2px 5px rgba(24,35,52,.04);
    }
    .withdrawal-card-pending { border-color:#e0e3e8; }
    .withdrawal-card-header { display:flex; align-items:flex-start; justify-content:space-between; gap:.7rem; margin-bottom:.9rem; }
    .withdrawal-card-header h3 { margin:0; color:#1b2330; font-size:1.15rem; font-weight:600; }
    .admin-promoter-badge { display:inline-block; margin-left:.35rem; padding:.2rem .5rem; border-radius:999px; background:#e4f3e8; color:#28653b; font-size:.72rem; font-weight:700; vertical-align:middle; }
    .withdrawal-card-header p { margin:.2rem 0 0; color:#69727e; font-size:.95rem; }
    .withdrawal-card-header p.withdrawal-country { font-size:.87rem; }
    .withdrawal-status-badge { flex:0 0 auto; padding:.28rem .65rem; border-radius:8px; font-size:.83rem; font-weight:600; }
    .status-pending { color:#5a4b20; background:#fff1d0; }
    .status-processing { color:#395b82; background:#e2effa; }
    .status-approved { color:#28653b; background:#ddf3e5; }
    .status-rejected { color:#9c3840; background:#fbe0e2; }
    .withdrawal-detail-list { display:grid; gap:.75rem; }
    .withdrawal-detail-pair { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.65rem .9rem; }
    .withdrawal-detail { min-width:0; }
    .withdrawal-detail span { display:block; margin-bottom:.15rem; color:#707782; font-size:.9rem; line-height:1.35; }
    .withdrawal-detail strong { display:block; color:#252c37; font-size:.96rem; font-weight:500; line-height:1.4; overflow-wrap:anywhere; }
    .withdrawal-detail strong.withdrawal-net { color:#4a7100; }
    .withdrawal-detail strong.withdrawal-fee { color:#d64c58; }
    .provider-error-detail { padding:.65rem .75rem; border-radius:9px; background:#fff0f0; }
    .provider-error-detail strong { color:#9c3840; }
    .withdrawal-provider-references {
        display:grid; gap:.65rem; padding:.8rem .9rem; border-radius:12px; background:#fff7e9;
    }
    .withdrawal-card-actions { display:flex; align-items:center; flex-wrap:wrap; gap:.5rem; margin-top:.9rem; }
    .withdrawal-card-actions form { margin:0; }
    .withdrawal-action-button {
        display:inline-flex; align-items:center; justify-content:center; gap:.4rem; min-height:2.65rem;
        padding:.5rem .8rem; border:1px solid #e0e3e8; border-radius:9px; background:#fff;
        color:#27303c; font-size:.9rem; font-weight:500; white-space:nowrap;
    }
    .withdrawal-action-button i { font-size:1.1rem; }
    .withdrawal-action-button:disabled { cursor:not-allowed; opacity:.55; }
    .action-check { border-color:#dfe3e9; }
    .action-send { border-color:#dfe3e9; }
    .action-approve { border-color:#4a7100; background:#4a7100; color:#fff; }
    .action-reject { border-color:#e0e3e8; background:#fff; color:#27303c; }
    .withdrawal-action-note { color:#727b87; font-size:.84rem; }
    .withdrawal-empty-state { padding:2rem 1rem; border:1px dashed #cbd1db; border-radius:14px; background:#fff; color:#6d7682; text-align:center; }
    .withdrawals-pagination { margin-top:1rem; }
    @media (max-width:767.98px) {
        .admin-withdrawals-page { padding:0 .65rem 1.5rem; }
        .withdrawals-top-tabs { margin-right:-.65rem; margin-left:-.65rem; padding-right:.65rem; padding-left:.65rem; }
        .withdrawals-toolbar { align-items:flex-start; flex-direction:column; }
        .withdrawal-status-tabs { width:100%; }
        .withdrawals-result-count { padding-left:.1rem; }
        .withdrawals-advanced-grid { grid-template-columns:repeat(2,minmax(0,1fr)); }
    }
    @media (max-width:380px) {
        .withdrawal-card { padding:.8rem; }
        .withdrawal-card-actions { gap:.4rem; }
        .withdrawal-action-button { min-height:2.5rem; padding:.45rem .6rem; font-size:.83rem; }
    }
</style>
@endsection
