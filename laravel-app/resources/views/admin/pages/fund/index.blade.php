@extends('admin.partials.master')
@section('admin_content')
@php
    $adminLevel = auth('admin')->user()->access_level ?? 'support';
    $factor = max(1, (int) config('ppaypros.amount_minor_units_per_fcfa', 100));
    $statusLabels = [
        'submitting' => 'Envoi en cours',
        'pending' => 'Créé, en attente',
        'processing' => 'En traitement',
        'unknown' => 'À vérifier',
        'paid' => 'Payé',
        'failed' => 'Échec confirmé',
        'closed' => 'Clôturé',
    ];
@endphp
@include('admin.console._styles')

<main class="admin-funds-page console-shell">
    <header class="funds-heading">
        <div>
            <h2>Fonds et paiements sortants</h2>
            <p>Consultez les soldes PPayPros et suivez les virements par pays.</p>
        </div>
        <a href="{{ route('admin.fund.create') }}" class="btn btn-outline-primary">Ajouter un produit Fonds</a>
    </header>

    @if(session('success'))
        <div class="alert alert-success funds-alert" role="status">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger funds-alert" role="alert">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger funds-alert" role="alert">
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    <nav class="funds-section-tabs" aria-label="Sections Fonds">
        <a href="#provider-balances">Soldes par pays</a>
        <a href="#provider-payout">Nouveau virement</a>
        <a href="#provider-history">Historique API</a>
        <a href="#legacy-funds">Produits Fonds</a>
    </nav>

    <section id="provider-balances" class="funds-section">
        <div class="funds-section-heading">
            <div>
                <h3>Solde PPayPros par pays</h3>
                <p>Les montants sont fournis par l’API. Le solde de paiement sortant est distinct du solde entrant.</p>
            </div>
        </div>
        <div class="funds-country-grid">
            @foreach($countries as $countryCode => $country)
                @php
                    $isCurrentBalance = is_array($balanceResult) && ($balanceResult['country_code'] ?? null) === $countryCode;
                @endphp
                <article class="funds-country-card">
                    <header class="funds-country-header">
                        <div>
                            <span class="funds-country-code">{{ $countryCode }}</span>
                            <h4>{{ $country['name'] }}</h4>
                        </div>
                        <span class="funds-config-badge {{ $country['configured'] ? 'is-ready' : 'is-missing' }}">
                            {{ $country['configured'] ? 'Configuré' : 'Non configuré' }}
                        </span>
                    </header>

                    @if($isCurrentBalance)
                        <div class="funds-balance-result">
                            <div><span>Compte entrant</span><strong>{{ number_format($balanceResult['balance_minor'] / $factor, 0, ',', ' ') }} F</strong></div>
                            <div><span>Disponible pour les virements</span><strong>{{ number_format($balanceResult['payout_balance_minor'] / $factor, 0, ',', ' ') }} F</strong></div>
                            @if($balanceResult['agent_balance_minor'] !== null)
                                <div><span>Compte bloqué</span><strong>{{ number_format($balanceResult['agent_balance_minor'] / $factor, 0, ',', ' ') }} F</strong></div>
                            @endif
                            <small>Mis à jour le {{ $balanceResult['checked_at'] }}</small>
                        </div>
                    @else
                        <p class="funds-balance-empty">
                            {{ $country['configured'] ? 'Aucune consultation récente. Actualisez pour lire le solde auprès de PPayPros.' : 'Configurez les identifiants de ce pays pour activer la consultation et les virements.' }}
                        </p>
                    @endif

                    <div class="funds-operator-list">
                        @forelse($country['payout_operators'] as $operatorName)
                            <span>{{ $operatorName }}</span>
                        @empty
                            <span>Aucun opérateur configuré</span>
                        @endforelse
                    </div>
                    <form method="POST" action="{{ route('admin.fund.ppaypros.balance') }}">
                        @csrf
                        <input type="hidden" name="country_code" value="{{ $countryCode }}">
                        <button class="btn btn-outline-primary btn-sm" type="submit" {{ $country['configured'] ? '' : 'disabled' }}>
                            Actualiser le solde
                        </button>
                    </form>
                </article>
            @endforeach
        </div>
    </section>

    <section id="provider-payout" class="funds-section">
        <div class="funds-section-heading">
            <div>
                <h3>Envoyer un virement</h3>
                <p>Le fournisseur peut débiter le solde disponible dès l’envoi. Vérifiez le pays, l’opérateur et le destinataire avant confirmation.</p>
            </div>
        </div>
        @if(!$payoutHistoryAvailable)
            <div class="funds-sensitive-note">Les soldes peuvent être consultés, mais la migration de l’historique doit être appliquée avant d’activer les virements.</div>
        @elseif($canSendPayouts)
            <form method="POST" action="{{ route('admin.fund.ppaypros.send') }}" class="funds-payout-form"
                  onsubmit="return confirm('Confirmez-vous l’envoi irréversible de ce virement au destinataire choisi ?')">
                @csrf
                <input type="hidden" name="request_token" value="{{ $requestToken }}">
                <div class="funds-form-grid">
                    <label>Pays
                        <select id="fund-country" name="country_code" class="form-control" required>
                            <option value="">Sélectionner un pays</option>
                            @foreach($countries as $countryCode => $country)
                                <option value="{{ $countryCode }}" data-phone-code="{{ $country['phone_code'] }}" @selected(old('country_code') === $countryCode) @disabled(!$country['configured'])>
                                    {{ $country['name'] }}{{ $country['configured'] ? '' : ' — non configuré' }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                    <label>Opérateur
                        <select id="fund-operator" name="operator_code" class="form-control" required disabled data-old-value="{{ old('operator_code') }}">
                            <option value="">Choisir d’abord un pays</option>
                            @foreach($countries as $countryCode => $country)
                                @foreach($country['payout_operators'] as $operatorCode => $operatorName)
                                    <option value="{{ $operatorCode }}" data-country="{{ $countryCode }}" @selected(old('operator_code') === $operatorCode) hidden>{{ $operatorName }}</option>
                                @endforeach
                            @endforeach
                        </select>
                    </label>
                    <label>Montant envoyé (FCFA)
                        <input class="form-control" type="number" name="amount_fcfa" min="1" step="1" required value="{{ old('amount_fcfa') }}">
                    </label>
                    <label>Numéro du destinataire
                        <input class="form-control" type="text" name="account_no" maxlength="64" required value="{{ old('account_no') }}" placeholder="Numéro du compte mobile ou bancaire">
                    </label>
                    <label>Nom du titulaire
                        <input class="form-control" type="text" name="account_name" maxlength="64" required value="{{ old('account_name') }}">
                    </label>
                    <label>E-mail du destinataire
                        <input class="form-control" type="email" name="account_email" maxlength="64" required value="{{ old('account_email') }}">
                    </label>
                    <label>Téléphone international
                        <input id="fund-phone" class="form-control" type="tel" name="account_phone" maxlength="16" pattern="\+?[1-9][0-9]{7,14}" required value="{{ old('account_phone') }}" placeholder="+228XXXXXXXX">
                    </label>
                    <label>Nom de la banque (si nécessaire)
                        <input class="form-control" type="text" name="bank_name" maxlength="64" value="{{ old('bank_name') }}">
                    </label>
                    <label class="funds-form-wide">Motif interne
                        <input class="form-control" type="text" name="note" maxlength="160" value="{{ old('note') }}" placeholder="Optionnel">
                    </label>
                </div>
                <p class="funds-sensitive-note">Les coordonnées du compte et l’e-mail sont envoyés à l’API mais ne sont pas enregistrés dans l’historique local. Seuls le nom et le numéro masqué sont conservés.</p>
                <label class="funds-confirm-label">
                    <input type="checkbox" name="confirmed" value="1" required>
                    J’ai vérifié les coordonnées et je confirme l’envoi du montant indiqué.
                </label>
                <button class="btn btn-primary funds-send-button" type="submit">Envoyer le virement à PPayPros</button>
            </form>
        @else
            <div class="funds-sensitive-note">L’envoi de virements est réservé au super-administrateur. Votre accès permet la consultation uniquement.</div>
        @endif
    </section>

    <section id="provider-history" class="funds-section">
        <div class="funds-section-heading">
            <div>
                <h3>Historique des virements API</h3>
                <p>Les références marchandes et les références réelles du fournisseur sont affichées ici.</p>
            </div>
        </div>
        @if(!$payoutHistoryAvailable)
            <div class="funds-sensitive-note">L’historique sera disponible après l’application de la migration dédiée.</div>
        @else
        <div class="funds-table-wrap">
            <table class="table funds-table">
                <thead>
                <tr>
                    <th>Date</th><th>Pays / opérateur</th><th>Destinataire</th><th>Montant</th>
                    <th>Statut</th><th>Référence marchande</th><th>Référence fournisseur</th><th>Action</th>
                </tr>
                </thead>
                <tbody>
                @forelse($payouts as $payout)
                    <tr>
                        <td>{{ $payout->created_at?->format('d/m/Y H:i') }}</td>
                        <td>{{ config('ppaypros.countries.' . $payout->country_code . '.name', $payout->country_code) }}<br><small>{{ $payout->operator_name }}</small></td>
                        <td>{{ $payout->recipient_name }}<br><small>{{ $payout->recipient_number_masked }}</small></td>
                        <td>{{ number_format((int) $payout->amount_fcfa, 0, ',', ' ') }} F</td>
                        <td>
                            <span class="funds-status-badge status-{{ $payout->status }}">
                                {{ $statusLabels[$payout->status] ?? $payout->status }}
                            </span>
                            @if(filled($payout->provider_error))
                                <small class="funds-provider-error">{{ $payout->provider_error }}</small>
                            @endif
                        </td>
                        <td>{{ $payout->merchant_order_id }}</td>
                        <td>
                            {{ $payout->transfer_id ?: 'Pas encore retournée' }}
                            @if(filled($payout->provider_voucher))
                                <br><small>Justificatif : {{ $payout->provider_voucher }}</small>
                            @endif
                        </td>
                        <td>
                            @if($canSendPayouts && $payout->status !== 'paid')
                                <form method="POST" action="{{ route('admin.fund.ppaypros.check', $payout) }}">
                                    @csrf
                                    <button class="btn btn-outline-secondary btn-sm" type="submit">Vérifier le statut</button>
                                </form>
                            @elseif($payout->status === 'paid')
                                <span class="text-success">Confirmé</span>
                            @else
                                <span>Consultation uniquement</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center">Aucun virement PPayPros enregistré.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @endif
    </section>

    <section id="legacy-funds" class="funds-section">
        <div class="funds-section-heading">
            <div>
                <h3>Produits Fonds</h3>
                <p>La gestion existante des produits d’investissement et les données associées sont conservées.</p>
            </div>
            <a href="{{ route('admin.fund.create') }}" class="btn btn-outline-primary">Ajouter un produit</a>
        </div>
        <div class="funds-table-wrap">
            <table class="table funds-table">
                <thead><tr><th>#</th><th>Nom</th><th>Investissement minimum</th><th>Durée</th><th>Commission</th><th>Statut</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse($funds as $key => $row)
                    <tr>
                        <td>{{ $key + 1 }}</td><td>{{ $row->name }}</td>
                        <td>{{ price($row->minimum_invest ?? $row->price ?? 0) }}</td><td>{{ $row->validity }} jours</td>
                        <td>{{ price($row->commission ?? 0) }}</td><td>{{ $row->status }}</td>
                        <td>
                            <a href="{{ route('admin.fund.create', $row->id) }}" class="btn btn-warning btn-sm" aria-label="Modifier {{ $row->name }}"><i class="bx bx-pencil"></i></a>
                            <form method="POST" action="{{ route('admin.fund.delete', $row->id) }}" class="d-inline">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm delete_confirm{{ $row->id }}" aria-label="Supprimer {{ $row->name }}"><i class="bx bx-trash"></i></button>
                                @include('admin.partials.delete-confirmation')
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center">Aucun produit Fonds.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</main>

<style>
    .admin-funds-page { --funds-ink:#182238; --funds-muted:#68717d; --funds-line:#dfe3e9; color:var(--funds-ink); padding:0 1.25rem 2rem; }
    .funds-heading,.funds-section-heading { display:flex; align-items:flex-start; justify-content:space-between; gap:1rem; }
    .funds-heading { margin:0 0 1rem; }
    .funds-heading h2,.funds-section-heading h3 { margin:0; color:#182238; font-weight:650; }
    .funds-heading p,.funds-section-heading p { margin:.35rem 0 0; color:var(--funds-muted); }
    .funds-alert { border-radius:12px; }
    .funds-section-tabs { display:flex; gap:.45rem; overflow-x:auto; padding:.65rem; margin:0 0 1.2rem; border-radius:12px; background:#eceef3; }
    .funds-section-tabs a { flex:0 0 auto; padding:.55rem .8rem; border-radius:8px; color:#45505e; text-decoration:none; background:#fff; white-space:nowrap; }
    .funds-section { margin-bottom:1.5rem; padding:1rem; border:1px solid var(--funds-line); border-radius:15px; background:#fff; box-shadow:0 2px 8px rgba(24,35,52,.035); scroll-margin-top:1rem; }
    .funds-section-heading { margin-bottom:1rem; }
    .funds-section-heading h3 { font-size:1.1rem; }
    .funds-country-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.85rem; }
    .funds-country-card { min-width:0; padding:1rem; border:1px solid var(--funds-line); border-radius:13px; background:#fafbfc; }
    .funds-country-header { display:flex; align-items:flex-start; justify-content:space-between; gap:.5rem; }
    .funds-country-header h4 { margin:.2rem 0 0; font-size:1.05rem; }
    .funds-country-code { color:#77818d; font-size:.74rem; font-weight:700; letter-spacing:.08em; }
    .funds-config-badge,.funds-status-badge { display:inline-flex; align-items:center; padding:.28rem .55rem; border-radius:999px; font-size:.75rem; font-weight:650; white-space:nowrap; }
    .funds-config-badge.is-ready,.status-paid { background:#e2f4e8; color:#267042; }
    .funds-config-badge.is-missing,.status-failed,.status-closed { background:#fde9e8; color:#a33a38; }
    .funds-balance-empty { min-height:2.4rem; margin:.9rem 0; color:var(--funds-muted); font-size:.88rem; }
    .funds-balance-result { display:grid; gap:.35rem; margin:.8rem 0; }
    .funds-balance-result div { display:flex; justify-content:space-between; gap:.7rem; }
    .funds-balance-result span,.funds-balance-result small { color:var(--funds-muted); font-size:.83rem; }
    .funds-balance-result strong { font-size:.93rem; }
    .funds-balance-result small { margin-top:.25rem; }
    .funds-operator-list { display:flex; flex-wrap:wrap; gap:.35rem; margin:.7rem 0; }
    .funds-operator-list span { padding:.22rem .48rem; border-radius:999px; background:#edf1f5; color:#536071; font-size:.73rem; }
    .funds-payout-form { padding:1rem; border:1px solid var(--funds-line); border-radius:12px; background:#fafbfc; }
    .funds-form-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.8rem 1rem; }
    .funds-form-grid label { display:grid; gap:.35rem; margin:0; color:#45505e; font-size:.87rem; font-weight:600; }
    .funds-form-grid .form-control { min-width:0; height:2.65rem; border:1px solid #d8dde5; border-radius:8px; background:#fff; }
    .funds-form-wide { grid-column:1/-1; }
    .funds-sensitive-note { margin:.85rem 0; padding:.75rem .9rem; border-left:3px solid #c28a2c; border-radius:6px; background:#fff8ea; color:#765b28; font-size:.84rem; }
    .funds-confirm-label { display:flex; align-items:flex-start; gap:.5rem; margin:.8rem 0; color:#313b49; font-size:.88rem; }
    .funds-confirm-label input { margin-top:.2rem; }
    .funds-send-button { background:#425c49; border-color:#425c49; }
    .funds-table-wrap { width:100%; overflow-x:auto; -webkit-overflow-scrolling:touch; }
    .funds-table { min-width:980px; margin:0; }
    .funds-table th { color:#596573; background:#f5f7f9; white-space:nowrap; }
    .funds-table td { vertical-align:middle; }
    .funds-table small { color:var(--funds-muted); }
    .funds-provider-error { display:block; max-width:260px; margin-top:.3rem; color:#a33a38 !important; white-space:normal; }
    .status-submitting,.status-pending,.status-unknown { background:#fff1d2; color:#765b28; }
    .status-processing { background:#e6f0fb; color:#345b87; }
    @media(max-width:767.98px) {
        .admin-funds-page { padding:0 .65rem 1.5rem; }
        .funds-heading,.funds-section-heading { flex-direction:column; }
        .funds-section { padding:.8rem; }
        .funds-country-grid,.funds-form-grid { grid-template-columns:1fr; }
        .funds-form-wide { grid-column:auto; }
        .funds-section-tabs { margin-right:-.1rem; }
    }
</style>

<script>
    (() => {
        const countrySelect = document.getElementById('fund-country');
        const operatorSelect = document.getElementById('fund-operator');
        const phoneInput = document.getElementById('fund-phone');
        if (!countrySelect || !operatorSelect) return;
        const updateCountryFields = () => {
            const country = countrySelect.value;
            let firstVisible = null;
            const previousSelection = operatorSelect.value || operatorSelect.dataset.oldValue || '';
            Array.from(operatorSelect.options).forEach((option, index) => {
                if (index === 0) return;
                const visible = option.dataset.country === country;
                option.hidden = !visible;
                if (visible && !firstVisible) firstVisible = option;
            });
            const selectedOptionIsVisible = Array.from(operatorSelect.options).some(option =>
                option.value === previousSelection && option.dataset.country === country
            );
            operatorSelect.value = selectedOptionIsVisible ? previousSelection : '';
            operatorSelect.dataset.oldValue = '';
            operatorSelect.disabled = !firstVisible;
            if (operatorSelect.options[0]) {
                operatorSelect.options[0].textContent = firstVisible ? 'Sélectionner un opérateur' : 'Aucun opérateur disponible';
            }
            if (phoneInput) {
                const phoneCode = countrySelect.selectedOptions[0]?.dataset.phoneCode || '';
                phoneInput.placeholder = phoneCode ? phoneCode + 'XXXXXXXX' : 'Téléphone international';
            }
        };
        countrySelect.addEventListener('change', updateCountryFields);
        updateCountryFields();

        const payoutForm = document.querySelector('.funds-payout-form');
        if (payoutForm) {
            payoutForm.addEventListener('submit', () => {
                const submitButton = payoutForm.querySelector('button[type="submit"]');
                if (submitButton) {
                    submitButton.disabled = true;
                    submitButton.textContent = 'Envoi en cours…';
                }
            });
        }
    })();
</script>
@endsection


