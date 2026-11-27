@extends('admin.partials.master')
@section('admin_content')
<div class="console-shell container-fluid">
    @include('admin.console._styles')
    <header class="console-heading">
        <div><h2>Fiche utilisateur</h2><p>Compte #{{ $user->id }} · vérifiez chaque changement avant validation.</p></div>
        <a href="{{ route('admin.console.users.index') }}" class="btn btn-outline-secondary">Retour aux comptes</a>
    </header>
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert"><strong>Vérifiez les informations saisies.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <section class="card console-card mb-2">
        <div class="card-body">
            <div class="row">
                <div class="col-md-7"><h4 class="console-subtitle mb-1">{{ $user->name ?? $user->username ?? 'Compte utilisateur' }}</h4><p class="mb-1">{{ $user->phone ?? 'Téléphone non renseigné' }} <span class="text-muted">·</span> {{ $user->email ?? 'E-mail non renseigné' }}</p><small class="text-muted">Référence : {{ $user->ref_id ?? '—' }} · Parrain : {{ $user->ref_by ?? '—' }} · Pays : {{ $countryName }}</small></div>
                <div class="col-md-5 mt-1 mt-md-0"><span class="badge {{ ($user->status ?? '') === 'active' ? 'badge-success' : 'badge-secondary' }}">{{ ($user->status ?? '') === 'active' ? 'Actif' : 'Inactif' }}</span><span class="ml-1 text-muted">Solde : {{ price($user->balance ?? 0) }}</span></div>
            </div>
        </div>
    </section>
    @if($canManageUsers)
    <div class="row">
        <div class="col-12 col-xl-6">
            <section class="card console-card mb-2"><div class="card-header"><h4 class="mb-0">Accès et statut</h4></div><div class="card-body">
                <form method="POST" action="{{ route('admin.console.users.status',$user->id) }}" onsubmit="return confirm('Confirmer le changement de statut de ce compte ?')">@csrf
                    <div class="form-group"><label class="console-form-label" for="account-status">Statut du compte</label><select class="form-control" id="account-status" name="status" required><option value="active" @selected(($user->status ?? '') === 'active')>Actif</option><option value="inactive" @selected(($user->status ?? '') !== 'active')>Inactif</option></select></div>
                    <div class="form-group"><label class="console-form-label" for="status-reason">Motif</label><textarea class="form-control" id="status-reason" name="reason" maxlength="1000" required></textarea></div>
                    <button type="submit" class="btn btn-primary">Mettre à jour le statut</button>
                </form>
                <hr>
                <form method="POST" action="{{ route('admin.console.users.withdrawal-access',$user->id) }}" onsubmit="return confirm('Confirmer la modification de l’accès aux retraits ?')">@csrf
                    <div class="form-group"><label class="console-form-label" for="withdrawal-access">Accès aux retraits</label><select class="form-control" id="withdrawal-access" name="withdrawal_access" required><option value="1" @selected((bool)($user->withdrawal_access ?? true))>Autorisé</option><option value="0" @selected(!(bool)($user->withdrawal_access ?? true))>Suspendu</option></select></div>
                    <div class="form-group"><label class="console-form-label" for="withdrawal-reason">Motif</label><textarea class="form-control" id="withdrawal-reason" name="reason" maxlength="1000" required></textarea></div>
                    <button type="submit" class="btn btn-outline-primary">Enregistrer l’accès</button>
                </form>
            </div></section>
            <section class="card console-card mb-2"><div class="card-header"><h4 class="mb-0">Rôle promoteur</h4></div><div class="card-body">
                <form method="POST" action="{{ route('admin.console.users.promoter',$user->id) }}" onsubmit="return confirm('Confirmer la modification du statut promoteur ?')">@csrf
                    <div class="form-group"><label class="console-form-label" for="promoter-status">Statut</label><select id="promoter-status" name="promoter" class="form-control" required><option value="1" @selected((bool)($user->promoter ?? false))>Promoteur</option><option value="0" @selected(!(bool)($user->promoter ?? false))>Utilisateur standard</option></select></div>
                    <div class="form-group"><label class="console-form-label" for="promoter-reason">Motif</label><textarea class="form-control" id="promoter-reason" name="reason" maxlength="1000" required></textarea></div>
                    <button class="btn btn-outline-primary" type="submit">Enregistrer le rôle</button>
                </form>
            </div></section>
            <section class="card console-card mb-2"><div class="card-header"><h4 class="mb-0">Réinitialiser le mot de passe</h4></div><div class="card-body">
                <div class="console-sensitive mb-1">Un nouveau mot de passe sera défini. Le mot de passe actuel n’est jamais affiché.</div>
                <form method="POST" action="{{ route('admin.console.users.password',$user->id) }}" onsubmit="return confirm('Confirmer la réinitialisation du mot de passe ?')">@csrf
                    <div class="form-group"><label class="console-form-label" for="new-password">Nouveau mot de passe</label><input id="new-password" name="password" type="password" class="form-control" autocomplete="new-password" required></div>
                    <div class="form-group"><label class="console-form-label" for="new-password-confirmation">Confirmer le nouveau mot de passe</label><input id="new-password-confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password" required></div>
                    <div class="form-group"><label class="console-form-label" for="password-reason">Motif</label><textarea class="form-control" id="password-reason" name="reason" maxlength="1000" required></textarea></div>
                    <button class="btn btn-outline-primary" type="submit">Définir le nouveau mot de passe</button>
                </form>
            </div></section>
        </div>
        <div class="col-12 col-xl-6">
            <section class="card console-card mb-2"><div class="card-header"><h4 class="mb-0">Compte bancaire associé</h4></div><div class="card-body">
                <form method="POST" action="{{ route('admin.console.users.bank',$user->id) }}" onsubmit="return confirm('Confirmer la mise à jour du compte bancaire associé ?')">@csrf
                    <div class="form-group"><label class="console-form-label" for="bank-name">Nom de la banque</label><input id="bank-name" name="bank_name" class="form-control" value="{{ $user->bank_name ?? '' }}" required></div>
                    <div class="form-group"><label class="console-form-label" for="bank-realname">Nom du titulaire</label><input id="bank-realname" name="realname" class="form-control" value="{{ $user->realname ?? '' }}" required></div>
                    <div class="form-group"><label class="console-form-label" for="bank-gateway-method">Opérateur ({{ $countryName }})</label><select id="bank-gateway-method" name="gateway_method" class="form-control" required><option value="">Sélectionner un opérateur</option>@foreach($withdrawalOperators as $operator)<option value="{{ $operator['code'] }}" @selected(($user->gateway_method ?? '') === $operator['code'])>{{ $operator['name'] }}</option>@endforeach</select></div>
                    <div class="form-group"><label class="console-form-label" for="bank-gateway-address">Adresse de paiement</label><input id="bank-gateway-address" name="gateway_address" class="form-control" value="{{ $user->gateway_address ?? '' }}" required></div>
                    <div class="form-group"><label class="console-form-label" for="bank-reason">Motif</label><textarea id="bank-reason" name="reason" class="form-control" maxlength="1000" required></textarea></div>
                    <button class="btn btn-outline-primary" type="submit">Enregistrer les coordonnées</button>
                </form>
            </div></section>
            <section class="card console-card mb-2"><div class="card-header"><h4 class="mb-0">Offrir un produit</h4></div><div class="card-body">
                <div class="console-sensitive mb-1">Le produit est attribué sans débit ni dépôt. Vérifiez les droits associés et indiquez un motif.</div>
                <form method="POST" action="{{ route('admin.console.users.gift',$user->id) }}" onsubmit="return confirm('Confirmer l’attribution du produit sélectionné à cet utilisateur ?')">@csrf
                    <div class="form-group"><label class="console-form-label" for="gift-package">Produit</label><select id="gift-package" name="package_id" class="form-control" required><option value="">Sélectionner un produit</option>@foreach($packages as $package)<option value="{{ $package->id }}">{{ $package->name }}{{ isset($package->price) ? ' · '.price($package->price) : '' }}</option>@endforeach</select></div>
                    <div class="form-group"><label class="console-form-label" for="gift-reason">Motif</label><textarea id="gift-reason" class="form-control" name="reason" rows="3" maxlength="1000" required></textarea></div>
                    <button class="btn btn-primary" type="submit">Confirmer l’attribution</button>
                </form>
            </div></section>
        </div>
    </div>
    @else
        <div class="alert alert-info" role="status">Votre rôle permet la consultation uniquement; aucune modification de compte n’est disponible.</div>
    @endif
    <section class="card console-card mb-2"><div class="card-header"><h4 class="mb-0">Produits et historique</h4></div><div class="card-body">
        @if($purchases->count())<div class="console-table-wrap"><table class="table table-striped console-table"><thead><tr><th>Produit</th><th>Montant</th><th>État</th><th>Date</th><th>Action</th></tr></thead><tbody>
            @foreach($purchases as $purchase)<tr><td>{{ data_get($purchase,'package.name',data_get($purchase,'package_name','—')) }}</td><td>{{ price($purchase->amount ?? 0) }}</td><td>{{ $purchase->status ?? '—' }}</td><td>{{ $purchase->created_at ? $purchase->created_at->format('d/m/Y H:i') : '—' }}</td><td>
                @if(($purchase->is_admin_gift ?? false) && $canManageUsers)
                    <form method="POST" action="{{ route('admin.console.users.revoke',[$user->id,$purchase->id]) }}" onsubmit="return confirm('Révoquer ce produit offert ? L’historique sera conservé.')">@csrf
                        <label class="sr-only" for="revoke-reason-{{ $purchase->id }}">Motif de révocation</label><textarea id="revoke-reason-{{ $purchase->id }}" name="reason" class="form-control mb-1" maxlength="1000" required></textarea>
                        <button type="submit" class="btn btn-sm btn-outline-danger">Révoquer</button>
                    </form>
                @else<span class="text-muted">Aucune action sur un achat utilisateur.</span>@endif
            </td></tr>@endforeach
        </tbody></table></div>@else<div class="console-empty">Aucun achat ni produit attribué à afficher.</div>@endif
    </div></section>
    @foreach([['Dépôts',$deposits],['Retraits',$withdrawals]] as [$title,$rows])
        <section class="card console-card mb-2"><div class="card-header"><h4 class="mb-0">{{ $title }}</h4></div><div class="card-body">
            @if($rows->count())<div class="console-table-wrap"><table class="table table-striped console-table"><thead><tr><th>Montant</th><th>État</th><th>Date</th></tr></thead><tbody>@foreach($rows as $row)<tr>
                <td>{{ price(data_get($row,'amount',0)) }}</td>
                <td>{{ data_get($row,'status','—') }}</td>
                <td>{{ data_get($row,'created_at') ? \Illuminate\Support\Carbon::parse(data_get($row,'created_at'))->format('d/m/Y H:i') : '—' }}</td>
            </tr>@endforeach</tbody></table></div>@else<div class="console-empty">Aucun enregistrement pour le moment.</div>@endif
        </div></section>
    @endforeach
    <section class="card console-card mb-2"><div class="card-header"><h4 class="mb-0">Journal du compte</h4></div><div class="card-body">
        @if($ledger->count())<div class="console-table-wrap"><table class="table table-striped console-table"><thead><tr><th>Motif</th><th>Détail</th><th>Montant</th><th>Crédit</th><th>Débit</th><th>État</th><th>Date</th></tr></thead><tbody>
            @foreach($ledger as $entry)<tr>
                <td>{{ data_get($entry,'reason','—') }}</td>
                <td>{{ data_get($entry,'perticulation','—') }}</td>
                <td>{{ data_get($entry,'amount') !== null ? price(data_get($entry,'amount')) : '—' }}</td>
                <td>{{ data_get($entry,'credit') !== null ? price(data_get($entry,'credit')) : '—' }}</td>
                <td>{{ data_get($entry,'debit') !== null ? price(data_get($entry,'debit')) : '—' }}</td>
                <td>{{ data_get($entry,'status','—') }}</td>
                <td>{{ data_get($entry,'date') ? \Illuminate\Support\Carbon::parse(data_get($entry,'date'))->format('d/m/Y H:i') : (data_get($entry,'created_at') ? \Illuminate\Support\Carbon::parse(data_get($entry,'created_at'))->format('d/m/Y H:i') : '—') }}</td>
            </tr>@endforeach
        </tbody></table></div>@else<div class="console-empty">Aucun mouvement de compte à afficher.</div>@endif
    </div></section>
    <section class="card console-card mb-2"><div class="card-header"><h4 class="mb-0">Équipe par niveau</h4></div><div class="card-body">
        @if($teamByLevel && count($teamByLevel))<div class="row">@foreach($teamByLevel as $level=>$members)<div class="col-12 col-md-6 mb-1"><div class="console-stat"><span>Niveau {{ $level }}</span><strong>{{ is_countable($members) ? count($members) : $members }}</strong></div></div>@endforeach</div>@else<div class="console-empty">Aucune équipe référée.</div>@endif
    </div></section>
</div>
@endsection
