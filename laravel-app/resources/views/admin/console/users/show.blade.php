@extends('admin.partials.master')
@section('admin_content')
<div class="console-shell container-fluid">
    @include('admin.console._styles')
    <style>
        .console-edit-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,390px),1fr)); gap:1rem; }
        .console-edit-section { border:1px solid var(--console-line); border-radius:.8rem; background:#fff; padding:1rem; }
        .console-edit-section h4 { margin:0 0 .4rem; color:var(--console-forest); font-size:1.05rem; font-weight:600; }
        .console-edit-section > p { color:var(--console-muted); font-size:.9rem; }
        .console-edit-section .btn { margin-top:.25rem; }
        .console-account-summary { display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); gap:.75rem; }
        .console-account-summary > div { padding:.8rem; border-radius:.6rem; background:var(--console-wash); }
        .console-account-summary span { display:block; color:var(--console-muted); font-size:.82rem; }
        .console-account-summary strong { display:block; margin-top:.2rem; overflow-wrap:anywhere; }
    </style>
    <header class="console-heading">
        <div>
            <h2>{{ $user->name ?? $user->username ?? 'Compte utilisateur' }}</h2>
            <p>{{ $user->phone ?? 'Téléphone non renseigné' }} · {{ $countryName }} · Compte #{{ $user->id }}</p>
        </div>
        <div class="d-flex flex-wrap" style="gap:.5rem">
            <a href="{{ route('admin.console.users.team',$user->id) }}" class="btn btn-outline-primary">Équipe</a>
            <a href="{{ route('admin.console.users.index') }}" class="btn btn-outline-secondary">Retour aux utilisateurs</a>
        </div>
    </header>
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger" role="alert">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert"><strong>Vérifiez les informations saisies.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <section class="card console-card mb-3">
        <div class="card-body">
            <div class="console-account-summary">
                <div><span>Solde</span><strong>{{ price($user->balance ?? 0) }}</strong></div>
                <div><span>Code utilisateur</span><strong>{{ $user->ref_id ?? '—' }}</strong></div>
                <div><span>Code parrain</span><strong>{{ $user->ref_by ?? '—' }}</strong></div>
                <div><span>Statut</span><strong>{{ ($user->status ?? '') === 'active' && ($user->ban_unban ?? 'unban') !== 'ban' ? 'Actif' : 'Banni' }}</strong></div>
                <div><span>Niveaux 1 / 2 / 3</span><strong>{{ $teamByLevel[1] ?? 0 }} / {{ $teamByLevel[2] ?? 0 }} / {{ $teamByLevel[3] ?? 0 }}</strong></div>
            </div>
        </div>
    </section>

    @if($canManageUsers)
        <div class="console-edit-grid">
            <section class="console-edit-section">
                <h4>Pays du compte</h4>
                <p>Le pays détermine les opérateurs proposés pour le retrait. Vérifiez le compte associé après modification.</p>
                <form method="POST" action="{{ route('admin.console.users.country',$user->id) }}" onsubmit="return confirm('Confirmer le changement de pays ?')">@csrf
                    <div class="form-group">
                        <label class="console-form-label" for="account-country">Pays d’inscription</label>
                        <select id="account-country" name="country" class="form-control" required>
                            @foreach($countries as $country)
                                <option value="{{ $country->id }}" @selected($user->phone_code === $country->phone_code)>{{ $country->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group"><label class="console-form-label" for="country-reason">Motif</label><textarea id="country-reason" name="reason" class="form-control" minlength="8" maxlength="1000" required></textarea></div>
                    <button class="btn btn-outline-primary" type="submit">Enregistrer le pays</button>
                </form>
            </section>

            <section class="console-edit-section">
                <h4>Modifier le solde</h4>
                <p>Le montant remplace le solde principal. Chaque différence est inscrite au journal du compte.</p>
                <form method="POST" action="{{ route('admin.console.users.balance',$user->id) }}" onsubmit="return confirm('Confirmer la mise à jour du solde ?')">@csrf
                    <div class="form-group"><label class="console-form-label" for="account-balance">Nouveau solde (FCFA)</label><input id="account-balance" name="balance" type="number" min="0" max="1000000000" step="1" class="form-control" value="{{ old('balance', number_format((float)($user->balance ?? 0),0,'.','')) }}" required></div>
                    <div class="form-group"><label class="console-form-label" for="balance-reason">Motif</label><textarea id="balance-reason" name="reason" class="form-control" minlength="8" maxlength="1000" required></textarea></div>
                    <button class="btn btn-primary" type="submit">Enregistrer le solde</button>
                </form>
            </section>

            <section class="console-edit-section">
                <h4>Compte bancaire de retrait</h4>
                <p>Les opérateurs proposés correspondent au pays actuellement enregistré : {{ $countryName }}.</p>
                <form method="POST" action="{{ route('admin.console.users.bank',$user->id) }}" onsubmit="return confirm('Confirmer la mise à jour du compte de retrait ?')">@csrf
                    <div class="form-group"><label class="console-form-label" for="bank-realname">Nom réel du titulaire</label><input id="bank-realname" name="realname" class="form-control" value="{{ $user->realname ?? '' }}" required></div>
                    <div class="form-group"><label class="console-form-label" for="bank-name">Établissement / opérateur</label>
                        <select id="bank-name" name="gateway_method" class="form-control" required>
                            <option value="">Choisir un opérateur configuré</option>
                            @foreach($withdrawalOperators as $operator)<option value="{{ $operator['code'] }}" @selected(($user->gateway_method ?? '') === $operator['code'])>{{ $operator['name'] }}</option>@endforeach
                        </select>
                    </div>
                    <div class="form-group"><label class="console-form-label" for="bank-account-number">Numéro de compte ou portefeuille</label><input id="bank-account-number" name="gateway_address" class="form-control" value="{{ $user->gateway_address ?? '' }}" required></div>
                    <div class="form-group"><label class="console-form-label" for="bank-reason">Motif</label><textarea id="bank-reason" name="reason" class="form-control" minlength="8" maxlength="1000" required></textarea></div>
                    <button class="btn btn-outline-primary" type="submit">Enregistrer le compte de retrait</button>
                </form>
            </section>

            <section class="console-edit-section">
                <h4>Mot de passe de connexion</h4>
                <p>Le mot de passe actuel n’est jamais affiché. Utilisez au moins 12 caractères.</p>
                <form method="POST" action="{{ route('admin.console.users.password',$user->id) }}" onsubmit="return confirm('Confirmer la réinitialisation du mot de passe de connexion ?')">@csrf
                    <div class="form-group"><label class="console-form-label" for="new-login-password">Nouveau mot de passe</label><input id="new-login-password" name="password" type="password" class="form-control" autocomplete="new-password" minlength="12" required></div>
                    <div class="form-group"><label class="console-form-label" for="new-login-password-confirmation">Confirmer le mot de passe</label><input id="new-login-password-confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password" minlength="12" required></div>
                    <div class="form-group"><label class="console-form-label" for="login-password-reason">Motif</label><textarea id="login-password-reason" name="reason" class="form-control" maxlength="1000" required></textarea></div>
                    <button class="btn btn-outline-primary" type="submit">Réinitialiser le mot de passe</button>
                </form>
            </section>

            <section class="console-edit-section">
                <h4>Statut du compte</h4>
                <p>La suspension du compte empêche l’utilisateur de poursuivre ses opérations.</p>
                <form method="POST" action="{{ route('admin.console.users.status',$user->id) }}" onsubmit="return confirm('Confirmer le changement de statut ?')">@csrf
                    <div class="form-group"><label class="console-form-label" for="account-status">Accès au compte</label>
                        <select id="account-status" name="status" class="form-control" required>
                            <option value="active" @selected(($user->status ?? '') === 'active' && ($user->ban_unban ?? 'unban') !== 'ban')>Actif</option>
                            <option value="inactive" @selected(($user->status ?? '') !== 'active' || ($user->ban_unban ?? '') === 'ban')>Banni / suspendu</option>
                        </select>
                    </div>
                    <div class="form-group"><label class="console-form-label" for="status-reason">Motif</label><textarea id="status-reason" name="reason" class="form-control" maxlength="1000" required></textarea></div>
                    <button class="btn btn-outline-danger" type="submit">Enregistrer le statut</button>
                </form>
            </section>

            <section class="console-edit-section">
                <h4>Blocage manuel des retraits</h4>
                <p>Permet de suspendre ou de rétablir l’accès aux retraits, indépendamment des autres conditions.</p>
                <form method="POST" action="{{ route('admin.console.users.withdrawal-access',$user->id) }}" onsubmit="return confirm('Confirmer la modification de l’accès aux retraits ?')">@csrf
                    <div class="form-group"><label class="console-form-label" for="withdrawal-access">Retraits</label>
                        <select id="withdrawal-access" name="withdrawal_access" class="form-control" required>
                            <option value="1" @selected(!$user->withdrawals_blocked)>Autorisés</option>
                            <option value="0" @selected((bool)$user->withdrawals_blocked)>Bloqués par l’administration</option>
                        </select>
                    </div>
                    <div class="form-group"><label class="console-form-label" for="withdrawal-reason">Motif</label><textarea id="withdrawal-reason" name="reason" class="form-control" maxlength="1000" required></textarea></div>
                    <button class="btn btn-outline-primary" type="submit">Enregistrer l’accès</button>
                </form>
            </section>

            <section class="console-edit-section">
                <h4>Condition d’invitation</h4>
                <p>Si elle est activée, un filleul direct doit avoir acheté un produit avant que les retraits soient autorisés.</p>
                @if($user->withdrawal_invite_blocked)<div class="alert alert-warning py-2">Condition active : aucun achat admissible d’un filleul direct n’a été trouvé.</div>@endif
                <form method="POST" action="{{ route('admin.console.users.withdrawal-invite',$user->id) }}" onsubmit="return confirm('Confirmer cette condition de retrait ?')">@csrf
                    <div class="form-group"><label class="console-form-label" for="invite-gate">Condition d’accès</label>
                        <select id="invite-gate" name="required" class="form-control" required>
                            <option value="0" @selected(!$user->withdrawal_requires_invite)>Désactivée</option>
                            <option value="1" @selected((bool)$user->withdrawal_requires_invite)>Exiger un filleul investisseur</option>
                        </select>
                    </div>
                    <div class="form-group"><label class="console-form-label" for="invite-gate-reason">Motif</label><textarea id="invite-gate-reason" name="reason" class="form-control" maxlength="1000" required></textarea></div>
                    <button class="btn btn-outline-primary" type="submit">Enregistrer la condition</button>
                </form>
            </section>

            <section class="console-edit-section">
                <h4>Rôle promoteur</h4>
                <p>Attribue ou retire le statut promoteur.</p>
                <form method="POST" action="{{ route('admin.console.users.promoter',$user->id) }}" onsubmit="return confirm('Confirmer le changement de rôle ?')">@csrf
                    <div class="form-group"><label class="console-form-label" for="promoter-status">Rôle</label>
                        <select id="promoter-status" name="promoter" class="form-control" required>
                            <option value="0" @selected(!$user->promoter)>Utilisateur standard</option>
                            <option value="1" @selected((bool)$user->promoter)>Promoteur</option>
                        </select>
                    </div>
                    <div class="form-group"><label class="console-form-label" for="promoter-reason">Motif</label><textarea id="promoter-reason" name="reason" class="form-control" maxlength="1000" required></textarea></div>
                    <button class="btn btn-outline-primary" type="submit">Enregistrer le rôle</button>
                </form>
            </section>

            <section class="console-edit-section">
                <h4>Attribuer un produit</h4>
                <p>Le produit est offert sans débit du solde; l’action est enregistrée avec son motif.</p>
                <form method="POST" action="{{ route('admin.console.users.gift',$user->id) }}" onsubmit="return confirm('Confirmer l’attribution du produit ?')">@csrf
                    <div class="form-group"><label class="console-form-label" for="gift-package">Produit</label>
                        <select id="gift-package" name="package_id" class="form-control" required><option value="">Choisir un produit</option>@foreach($packages as $package)<option value="{{ $package->id }}">{{ $package->name }} · {{ price($package->price) }}</option>@endforeach</select>
                    </div>
                    <div class="form-group"><label class="console-form-label" for="gift-reason">Motif</label><textarea id="gift-reason" name="reason" class="form-control" maxlength="1000" required></textarea></div>
                    <button class="btn btn-primary" type="submit">Attribuer le produit</button>
                </form>
            </section>
        </div>
    @else
        <div class="alert alert-info" role="status">Votre rôle permet la consultation uniquement; les modifications sont réservées au super administrateur.</div>
    @endif

    @if($canManageUsers && $deletionPreview)
        <section class="card console-card mt-3 mb-3 border-danger">
            <div class="card-header bg-light">
                <h4 class="mb-0 text-danger">Suppression définitive du compte</h4>
            </div>
            <div class="card-body">
                <p class="mb-2"><strong>Cette action est irréversible.</strong> Elle efface les données de ce compte et révoque ses accès. Les comptes des filleuls et leurs historiques financiers sont conservés; leurs liens de parrainage avec ce compte seront neutralisés.</p>

                <h5 class="mt-3">Aperçu des enregistrements concernés</h5>
                <ul class="mb-3">
                    @foreach($deletionPreview['owned_records'] as $label => $count)
                        <li>{{ $label }} : <strong>{{ number_format($count, 0, ',', ' ') }}</strong></li>
                    @endforeach
                    <li>Jetons d’accès : <strong>{{ number_format($deletionPreview['access_tokens'], 0, ',', ' ') }}</strong></li>
                    <li>Demandes de réinitialisation : <strong>{{ number_format($deletionPreview['password_reset_records'], 0, ',', ' ') }}</strong></li>
                    <li>Notifications : <strong>{{ number_format($deletionPreview['notifications'], 0, ',', ' ') }}</strong></li>
                    <li>Liens de parrainage à neutraliser : <strong>{{ number_format($deletionPreview['referral_links'], 0, ',', ' ') }}</strong></li>
                    <li>Références de commissions chez d’autres utilisateurs à neutraliser : <strong>{{ number_format($deletionPreview['ledger_source_references'], 0, ',', ' ') }}</strong></li>
                </ul>

                @if($deletionPreview['pending_deposits'] > 0 || $deletionPreview['pending_withdrawals'] > 0)
                    <div class="alert alert-warning" role="alert">
                        Suppression indisponible : {{ $deletionPreview['pending_deposits'] }} dépôt(s) et {{ $deletionPreview['pending_withdrawals'] }} retrait(s) restent à traiter.
                    </div>
                @else
                    <form method="POST" action="{{ route('admin.console.users.delete', $user->id) }}" onsubmit="return confirm('Confirmer la suppression définitive de ce compte et de ses données ?')">
                        @csrf
                        @method('DELETE')
                        <div class="form-group">
                            <label class="console-form-label" for="delete-account-confirmation">Saisissez SUPPRIMER pour confirmer</label>
                            <input id="delete-account-confirmation" name="confirmation" class="form-control" autocomplete="off" pattern="SUPPRIMER" required>
                        </div>
                        <div class="form-group">
                            <label class="console-form-label" for="delete-account-admin-password">Mot de passe administrateur actuel</label>
                            <input id="delete-account-admin-password" name="current_password" type="password" class="form-control" autocomplete="current-password" required>
                        </div>
                        <button type="submit" class="btn btn-danger">Supprimer définitivement ce compte</button>
                    </form>
                @endif
            </div>
        </section>
    @endif

    <section class="card console-card mt-3 mb-2"><div class="card-header"><h4 class="mb-0">Produits et historique</h4></div><div class="card-body">
        @if($purchases->count())
            <div class="console-table-wrap"><table class="table table-striped console-table">
                <thead><tr><th>Produit</th><th>Montant</th><th>État</th><th>Date</th><th>Action</th></tr></thead>
                <tbody>@foreach($purchases as $purchase)<tr>
                    <td>{{ data_get($purchase,'package.name',data_get($purchase,'package_name','—')) }}@if($purchase->is_admin_gift)<small class="d-block text-muted">Attribué par l’administration</small>@endif</td>
                    <td>{{ price($purchase->amount ?? 0) }}</td>
                    <td>{{ $purchase->status ?? '—' }}</td>
                    <td>{{ $purchase->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                    <td>
                        @if(($purchase->is_admin_gift ?? false) && $canManageUsers)
                            <form method="POST" action="{{ route('admin.console.users.revoke',[$user->id,$purchase->id]) }}" onsubmit="return confirm('Révoquer ce produit offert ? L’historique sera conservé.')">@csrf
                                <label class="sr-only" for="revoke-reason-{{ $purchase->id }}">Motif de révocation</label>
                                <textarea id="revoke-reason-{{ $purchase->id }}" name="reason" class="form-control mb-1" maxlength="1000" required></textarea>
                                <button type="submit" class="btn btn-sm btn-outline-danger">Révoquer le produit</button>
                            </form>
                        @else<span class="text-muted">Aucune action disponible sur cet achat.</span>@endif
                    </td>
                </tr>@endforeach</tbody>
            </table></div>
        @else<div class="console-empty">Aucun achat ni produit attribué à afficher.</div>@endif
    </div></section>

    @foreach([['Dépôts',$deposits],['Retraits',$withdrawals]] as [$title,$rows])
        <section class="card console-card mb-2"><div class="card-header"><h4 class="mb-0">{{ $title }}</h4></div><div class="card-body">
            @if($rows->count())<div class="console-table-wrap"><table class="table table-striped console-table"><thead><tr><th>Montant</th><th>État</th><th>Date</th></tr></thead><tbody>@foreach($rows as $row)<tr>
                <td>{{ price(data_get($row,'amount',0)) }}</td><td>{{ data_get($row,'status','—') }}</td>
                <td>{{ data_get($row,'created_at') ? \Illuminate\Support\Carbon::parse(data_get($row,'created_at'))->format('d/m/Y H:i') : '—' }}</td>
            </tr>@endforeach</tbody></table></div>@else<div class="console-empty">Aucun enregistrement pour le moment.</div>@endif
        </div></section>
    @endforeach
    <section class="card console-card mb-2"><div class="card-header"><h4 class="mb-0">Journal du compte</h4></div><div class="card-body">
        @if($ledger->count())<div class="console-table-wrap"><table class="table table-striped console-table"><thead><tr><th>Motif</th><th>Détail</th><th>Montant</th><th>Crédit</th><th>Débit</th><th>État</th><th>Date</th></tr></thead><tbody>@foreach($ledger as $entry)<tr>
            <td>{{ $entry->reason ?? '—' }}</td><td>{{ $entry->perticulation ?? '—' }}</td><td>{{ $entry->amount !== null ? price($entry->amount) : '—' }}</td>
            <td>{{ $entry->credit !== null ? price($entry->credit) : '—' }}</td><td>{{ $entry->debit !== null ? price($entry->debit) : '—' }}</td><td>{{ $entry->status ?? '—' }}</td>
            <td>{{ $entry->date ? \Illuminate\Support\Carbon::parse($entry->date)->format('d/m/Y H:i') : ($entry->created_at?->format('d/m/Y H:i') ?? '—') }}</td>
        </tr>@endforeach</tbody></table></div>@else<div class="console-empty">Aucun mouvement de compte à afficher.</div>@endif
    </div></section>
</div>
@endsection
