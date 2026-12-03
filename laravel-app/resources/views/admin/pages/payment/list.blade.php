@extends('admin.partials.master')
@section('admin_content')
@php
    $adminLevel = auth('admin')->user()->access_level ?? 'support';
    $canOperate = in_array($adminLevel, ['super_admin', 'operations'], true);
    $currentSearch = data_get($filters, 'search');
    $tabSearch = array_filter(['search' => $currentSearch]);
    $tabs = [
        ['key' => 'pending', 'label' => 'En attente', 'route' => 'admin.payment.pending'],
        ['key' => 'approved', 'label' => 'Approuvés', 'route' => 'admin.payment.approved'],
        ['key' => 'rejected', 'label' => 'Échoués / rejetés', 'route' => 'admin.payment.rejected'],
        ['key' => 'all', 'label' => 'Tous', 'route' => 'admin.payment.all'],
    ];
    $countryCodes = ['+229' => 'BJ', '+228' => 'TG', '+225' => 'CI', '+237' => 'CM'];
@endphp
@include('admin.console._styles')

<main class="admin-deposits-page">
    <header class="deposits-page-heading"><h2>Administration</h2></header>

    <nav class="deposits-top-tabs" aria-label="Navigation administration">
        <a href="{{ route('admin.console.dashboard') }}">Tableau de bord</a>
        <a href="{{ route('admin.payment.pending') }}" class="is-current" aria-current="page">Dépôts</a>
        <a href="{{ route('admin.withdraw.pending') }}">Retraits</a>
        <a href="{{ route('admin.console.users.index') }}">Utilisateurs</a>
        @if(in_array($adminLevel, ['super_admin', 'operations'], true))
            <a href="{{ route('admin.console.products.index') }}">Produits</a>
        @endif
    </nav>

    @if(session('success'))
        <div class="alert alert-success deposits-alert" role="status">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger deposits-alert" role="alert">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger deposits-alert" role="alert">
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    @if(($statusCounts['pending'] ?? 0) > 0)
        <div class="deposits-pending-notice">
            <span class="pending-dot" aria-hidden="true"></span>
            <span>{{ number_format((int) $statusCounts['pending']) }} dépôts en attente de validation</span>
        </div>
    @endif

    <form method="GET" action="{{ url()->current() }}" class="deposits-search">
        <i class="bx bx-search" aria-hidden="true"></i>
        <label class="sr-only" for="deposit-search">Rechercher par nom, numéro ou référence de transaction</label>
        <input id="deposit-search" type="search" name="search" value="{{ $currentSearch }}"
               placeholder="Rechercher par nom, numéro, référence">
        @if($currentSearch)
            <a href="{{ url()->current() }}" class="clear-deposit-search" aria-label="Effacer la recherche">&times;</a>
        @endif
    </form>

    <div class="deposits-toolbar">
        <nav class="deposit-status-tabs" aria-label="Filtrer les dépôts">
            @foreach($tabs as $tab)
                <a href="{{ route($tab['route'], $tabSearch) }}"
                   class="deposit-status-tab {{ $status === $tab['key'] ? 'is-active' : '' }}"
                   @if($status === $tab['key']) aria-current="page" @endif>
                    {{ $tab['label'] }}
                    @if($tab['key'] === 'pending') ({{ number_format((int) $statusCounts['pending']) }}) @endif
                </a>
            @endforeach
        </nav>
        <span class="deposits-result-count">{{ number_format($payments->total()) }} dépôt(s)</span>
    </div>

    <div class="deposit-card-list">
        @forelse($payments as $row)
            @php
                $isPpaypros = $row->provider === 'ppaypros';
                $isPending = in_array($row->status, ['pending', 'inactive', 'processing'], true);
                $isFailed = $row->status === 'failed';
                $providerRejected = $isPpaypros
                    && \App\Services\Ppaypros\PpayprosPaymentStatusService::isProviderRejected($row->provider_status);
                $providerPaid = $isPpaypros && $row->provider_status === 'paid';
                $userName = $row->user->name ?? $row->user->username ?? 'Utilisateur';
                $isPromoter = (bool) ($row->user->is_promoter ?? false);
                $phone = $row->number ?: ($row->user->phone ?? $row->method_number ?? '—');
                $phoneCode = $row->user->phone_code ?? null;
                $country = $row->provider_country ?: ($countryCodes[$phoneCode] ?? null);
                $date = $row->created_at?->format('d/m/Y H:i') ?? $row->date ?? '—';
                $amount = $row->final_amount ?? $row->amount ?? 0;
                $statusLabel = match ($row->status) {
                    'approved', 'active' => 'Approuvé',
                    'rejected' => 'Rejeté',
                    'failed' => 'Échoué',
                    'processing' => 'En traitement',
                    default => 'En attente',
                };
                $providerStatusLabel = match ($row->provider_status) {
                    'paid' => 'Payé',
                    'failed' => 'Échec',
                    'cancelled' => 'Annulé',
                    'refunded' => 'Remboursé',
                    'closed' => 'Clôturé',
                    'processing' => 'En cours',
                    'settlement_pending' => 'Règlement en attente',
                    'unknown' => 'À vérifier',
                    default => $row->provider_status,
                };
                $merchantReference = $row->provider_order_id ?: $row->order_id;
                $providerPaymentReference = $row->transaction_id;
                $providerError = \App\Services\Ppaypros\PpayprosClient::extractErrorReason([
                    'reason' => $row->provider_error,
                ]);
                if ($providerPaymentReference === $merchantReference) {
                    $providerPaymentReference = null;
                }
            @endphp
            <article class="deposit-card {{ $isPending ? 'deposit-card-pending' : '' }}">
                <header class="deposit-card-header">
                    <div>
                         <h3>{{ $userName }} @if($isPromoter)<span class="admin-promoter-badge">Promoteur</span>@endif</h3>
                        <p>{{ $phone }}@if($country) <span class="deposit-country">· {{ $country }}</span>@endif</p>
                    </div>
                    <span class="deposit-status-badge status-{{ $isPending ? 'pending' : (in_array($row->status, ['rejected', 'failed'], true) ? 'rejected' : 'approved') }}">
                        {{ $statusLabel }}
                    </span>
                </header>

                <div class="deposit-detail-panel">
                    <div class="deposit-detail-item deposit-detail-wide">
                        <span>Numéro de commande</span>
                        <strong>{{ $row->order_id ?: '—' }}</strong>
                    </div>
                    <div class="deposit-detail-item">
                        <span>Montant</span>
                        <strong class="deposit-amount">{{ price($amount) }}</strong>
                    </div>
                    <div class="deposit-detail-item">
                        <span>Opérateur</span>
                        <strong>{{ $isPpaypros ? 'PPayPros' : ($row->method_name ?: '—') }}</strong>
                    </div>
                    <div class="deposit-detail-item">
                        <span>Numéro payeur</span>
                        <strong>{{ $phone }}</strong>
                    </div>
                    <div class="deposit-detail-item">
                        <span>Date</span>
                        <strong>{{ $date }}</strong>
                    </div>
                    @if($isPpaypros)
                        <div class="deposit-detail-item deposit-detail-wide">
                            <span>Référence marchand PPayPros</span>
                            <strong>{{ $merchantReference ?: 'En attente de référence' }}</strong>
                        </div>
                        <div class="deposit-detail-item deposit-detail-wide">
                            <span>Numéro de commande PPayPros</span>
                            <strong>{{ $providerPaymentReference ?: 'En attente de référence fournisseur' }}</strong>
                        </div>
                        @if($providerStatusLabel)
                            <div class="deposit-detail-item deposit-detail-wide">
                                <span>Statut fournisseur</span>
                                <strong>{{ $providerStatusLabel }}</strong>
                            </div>
                        @endif
                        @if(filled($providerError))
                            <div class="deposit-detail-item deposit-detail-wide provider-error-detail">
                                <span>Motif réel de l’erreur API</span>
                                <strong>{{ $providerError }}</strong>
                            </div>
                        @elseif(filled($row->provider_error) || in_array($row->provider_status, ['failed', 'cancelled', 'refunded', 'closed'], true))
                            <div class="deposit-detail-item deposit-detail-wide provider-error-detail">
                                <span>Motif réel de l’erreur API</span>
                                <strong>Aucun détail supplémentaire n’a été renvoyé par le fournisseur.</strong>
                            </div>
                        @endif
                    @else
                        <div class="deposit-detail-item deposit-detail-wide">
                            <span>Référence de transaction</span>
                            <strong>{{ $row->transaction_id ?: '—' }}</strong>
                        </div>
                    @endif
                </div>

                @if($isPending || $isFailed)
                    <div class="deposit-card-actions">
                        @if($isPpaypros && $canOperate && !$providerRejected)
                            <form method="POST" action="{{ route('admin.payment.ppaypros.check', $row->id) }}">
                                @csrf
                                <button class="deposit-action-button action-check" type="submit">
                                    <i class="bx bx-refresh" aria-hidden="true"></i> Vérifier PPayPros
                                </button>
                            </form>
                            @if(!$providerPaid)
                                <form method="POST" action="{{ route('payment.status.change.approved', $row->id) }}"
                                      onsubmit="return confirm('La validation manuelle créditera le compte. Confirmez seulement après vérification de la réception du paiement.')">
                                    @csrf
                                    <input type="hidden" name="reason" value="Validation manuelle après vérification de la réception du paiement">
                                    <button class="deposit-action-button action-approve" type="submit">
                                        <i class="bx bx-check" aria-hidden="true"></i> Valider manuellement
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('payment.status.change.rejected', $row->id) }}"
                                      onsubmit="return confirm('Annuler ce dépôt ? Aucun solde ne sera crédité.')">
                                    @csrf
                                    <input type="hidden" name="reason" value="Annulation manuelle par l’administrateur">
                                    <button class="deposit-action-button action-reject" type="submit">
                                        <i class="bx bx-x" aria-hidden="true"></i> Annuler
                                    </button>
                                </form>
                                <span class="provider-action-note">La validation manuelle est désactivée si le fournisseur a rejeté le paiement.</span>
                            @else
                                <span class="provider-action-note">Le fournisseur indique un paiement reçu; vérifiez son statut avant toute action manuelle.</span>
                            @endif
                        @elseif($isPpaypros && $canOperate && $providerRejected)
                            <span class="provider-action-note">Le fournisseur a rejeté le dépôt; les actions manuelles sont désactivées.</span>
                        @elseif(!$isPpaypros && $canOperate && $isFailed)
                            <form method="POST" action="{{ route('payment.status.change.approved', $row->id) }}"
                                  onsubmit="return confirm('Valider ce dépôt échoué et créditer le compte ? Vérifiez la preuve du paiement avant de confirmer.')">
                                @csrf
                                <input type="hidden" name="reason" value="Validation manuelle après vérification par l’administrateur">
                                <button class="deposit-action-button action-approve" type="submit">
                                    <i class="bx bx-check" aria-hidden="true"></i> Valider après vérification
                                </button>
                            </form>
                        @elseif(!$isPpaypros && $canOperate && $isPending)
                            <form method="POST" action="{{ route('payment.status.change.approved', $row->id) }}"
                                  onsubmit="return confirm('Approuver ce dépôt et créditer le compte ?')">
                                @csrf
                                <input type="hidden" name="reason" value="Validation manuelle par l’administrateur">
                                <button class="deposit-action-button action-approve" type="submit">
                                    <i class="bx bx-check" aria-hidden="true"></i> Valider
                                </button>
                            </form>
                            <form method="POST" action="{{ route('payment.status.change.rejected', $row->id) }}"
                                  onsubmit="return confirm('Refuser ce dépôt ? Aucun solde ne sera crédité.')">
                                @csrf
                                <input type="hidden" name="reason" value="Refus manuel par l’administrateur">
                                <button class="deposit-action-button action-reject" type="submit">
                                    <i class="bx bx-x" aria-hidden="true"></i> Rejeter
                                </button>
                            </form>
                        @else
                            <span class="provider-action-note">Consultation uniquement</span>
                        @endif
                    </div>
                @endif
            </article>
        @empty
            <div class="deposit-empty-state">Aucun dépôt ne correspond à cette recherche.</div>
        @endforelse
    </div>

    @if(method_exists($payments, 'links'))
        <div class="deposits-pagination">{{ $payments->links('pagination::bootstrap-4') }}</div>
    @endif
</main>

<style>
    .admin-deposits-page {
        --deposit-ink:#17202d;
        --deposit-muted:#68717d;
        --deposit-border:#dfe3e9;
        padding:0 1.25rem 2rem;
        background:#f4f5f9;
        min-height:calc(100vh - 4rem);
        color:var(--deposit-ink);
    }
    .deposits-page-heading { padding:.85rem 0 .7rem; }
    .deposits-page-heading h2 { margin:0; color:#182238; font-size:1.5rem; font-weight:700; }
    .deposits-top-tabs {
        display:flex;
        gap:.35rem;
        margin:0 -1.25rem 1.1rem;
        padding:.4rem 1.25rem;
        overflow-x:auto;
        background:#eceef3;
        scrollbar-width:thin;
    }
    .deposits-top-tabs a {
        flex:0 0 auto;
        padding:.55rem .85rem;
        border-radius:8px;
        color:#626b77;
        font-size:.95rem;
        text-decoration:none;
        white-space:nowrap;
    }
    .deposits-top-tabs a.is-current { color:#17202d; background:#fff; box-shadow:0 1px 4px rgba(20,30,45,.08); }
    .deposits-alert { border-radius:12px; }
    .deposits-pending-notice {
        display:flex;
        align-items:center;
        gap:.65rem;
        margin:0 0 1rem;
        padding:.9rem 1rem;
        border:1px solid #f1e6a6;
        border-radius:14px;
        background:#fffceb;
        color:#987324;
        font-size:1rem;
    }
    .pending-dot { width:.6rem; height:.6rem; border-radius:50%; background:#e9bf32; flex:0 0 .6rem; }
    .deposits-search {
        display:flex;
        align-items:center;
        gap:.65rem;
        margin-bottom:.9rem;
        padding:0 .9rem;
        height:3.1rem;
        border:1px solid #cfd4dd;
        border-radius:10px;
        background:#f8f9fc;
        color:#6a7380;
    }
    .deposits-search > i { font-size:1.25rem; }
    .deposits-search input { width:100%; min-width:0; border:0; outline:0; background:transparent; color:#242c38; font-size:1.03rem; }
    .deposits-search input::placeholder { color:#747c87; opacity:1; }
    .clear-deposit-search { color:#727b87; font-size:1.5rem; line-height:1; text-decoration:none; }
    .deposits-toolbar { display:flex; align-items:center; justify-content:space-between; gap:.5rem; margin-bottom:.95rem; }
    .deposit-status-tabs { display:flex; min-width:0; gap:.45rem; overflow-x:auto; scrollbar-width:thin; }
    .deposit-status-tab {
        flex:0 0 auto;
        padding:.6rem .85rem;
        border:1px solid #d9dde4;
        border-radius:9px;
        background:#f7f8fa;
        color:#2a313c;
        font-size:.9rem;
        text-decoration:none;
        white-space:nowrap;
    }
    .deposit-status-tab.is-active { border-color:#4a7100; background:#4a7100; color:#fff; }
    .deposits-result-count { color:#727b87; font-size:.8rem; white-space:nowrap; }
    .deposit-card-list { display:grid; gap:.9rem; }
    .deposit-card {
        padding:1rem;
        border:1px solid var(--deposit-border);
        border-radius:16px;
        background:#fff;
        box-shadow:0 2px 5px rgba(24,35,52,.04);
    }
    .deposit-card-pending { border-color:#f0e4a7; }
    .deposit-card-header { display:flex; align-items:flex-start; justify-content:space-between; gap:.7rem; margin-bottom:.8rem; }
    .deposit-card-header h3 { margin:0; color:#1b2330; font-size:1.15rem; font-weight:600; }
    .admin-promoter-badge { display:inline-block; margin-left:.35rem; padding:.2rem .5rem; border-radius:999px; background:#e4f3e8; color:#28653b; font-size:.72rem; font-weight:700; vertical-align:middle; }
    .deposit-card-header p { margin:.2rem 0 0; color:#69727e; font-size:.95rem; }
    .deposit-country { white-space:nowrap; }
    .deposit-status-badge { flex:0 0 auto; padding:.28rem .65rem; border-radius:8px; font-size:.83rem; font-weight:600; }
    .status-pending { color:#5a4b20; background:#fff1d0; }
    .status-approved { color:#28653b; background:#ddf3e5; }
    .status-rejected { color:#9c3840; background:#fbe0e2; }
    .deposit-detail-panel {
        display:grid;
        grid-template-columns:repeat(2,minmax(0,1fr));
        gap:.75rem .9rem;
        padding:.9rem;
        border-radius:14px;
        background:#fff7e9;
    }
    .deposit-detail-item { min-width:0; }
    .deposit-detail-wide { grid-column:1 / -1; }
    .deposit-detail-item span { display:block; margin-bottom:.15rem; color:#707782; font-size:.84rem; line-height:1.3; }
    .deposit-detail-item strong { display:block; color:#252c37; font-size:.95rem; font-weight:500; line-height:1.4; overflow-wrap:anywhere; }
    .deposit-detail-item strong.deposit-amount { color:#4a7100; font-size:1.1rem; font-weight:700; }
    .provider-error-detail { padding:.65rem .75rem; border-radius:9px; background:#fff0f0; }
    .provider-error-detail strong { color:#9c3840; }
    .deposit-card-actions { display:flex; align-items:center; flex-wrap:wrap; gap:.5rem; margin-top:.8rem; }
    .deposit-card-actions form { margin:0; }
    .deposit-action-button {
        display:inline-flex;
        align-items:center;
        justify-content:center;
        gap:.4rem;
        min-height:2.65rem;
        padding:.5rem .8rem;
        border:1px solid #e0e3e8;
        border-radius:9px;
        background:#fff;
        color:#27303c;
        font-size:.9rem;
        font-weight:500;
        white-space:nowrap;
    }
    .deposit-action-button i { font-size:1.1rem; }
    .action-check { border-color:#dfe3e9; }
    .action-approve { border-color:#4a7100; background:#4a7100; color:#fff; }
    .action-reject { border-color:#e0e3e8; background:#fff; color:#27303c; }
    .provider-action-note { color:#727b87; font-size:.82rem; }
    .deposit-empty-state { padding:2rem 1rem; border:1px dashed #cbd1db; border-radius:14px; background:#fff; color:#6d7682; text-align:center; }
    .deposits-pagination { margin-top:1rem; }
    @media (max-width: 767.98px) {
        .admin-deposits-page { padding:0 .65rem 1.5rem; }
        .deposits-top-tabs { margin-right:-.65rem; margin-left:-.65rem; padding-right:.65rem; padding-left:.65rem; }
        .deposits-toolbar { align-items:flex-start; flex-direction:column; }
        .deposit-status-tabs { width:100%; }
        .deposits-result-count { padding-left:.1rem; }
    }
    @media (max-width: 380px) {
        .deposit-card { padding:.8rem; }
        .deposit-detail-panel { gap:.65rem; padding:.75rem; }
        .deposit-card-actions { gap:.4rem; }
        .deposit-action-button { min-height:2.5rem; padding:.45rem .6rem; font-size:.83rem; }
    }
</style>
@endsection
