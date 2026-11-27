@extends('admin.partials.master')
@section('admin_content')
<div class="console-shell container-fluid">
    @include('admin.console._styles')
    <style>
        .console-user-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr)); gap:1rem; }
        .console-user-card { border:1px solid #dfe5e8; border-radius:1rem; background:#fff; padding:1.1rem; box-shadow:0 2px 8px rgba(30,45,55,.04); }
        .console-user-card__top { display:flex; justify-content:space-between; gap:.75rem; }
        .console-user-card__name { font-size:1.08rem; font-weight:600; margin:0; overflow-wrap:anywhere; }
        .console-user-card__meta { color:#68727d; margin:.18rem 0; }
        .console-user-card__actions { display:flex; align-items:flex-start; gap:.45rem; flex-shrink:0; }
        .console-user-card__actions .btn { display:inline-flex; align-items:center; gap:.35rem; }
        .console-user-card__actions svg { width:17px; height:17px; }
        .console-user-card__stats { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.8rem 1rem; margin-top:1rem; }
        .console-user-card__stat span { display:block; color:#68727d; }
        .console-user-card__stat strong { display:block; margin-top:.12rem; color:#26352b; font-weight:600; overflow-wrap:anywhere; }
        .console-user-filter { display:flex; gap:.5rem; overflow-x:auto; padding:.25rem 0 .6rem; }
        .console-user-filter .btn { white-space:nowrap; }
        .console-bulk-reward > summary { display:inline-flex; align-items:center; cursor:pointer; }
        .console-bulk-reward > summary::-webkit-details-marker { display:none; }
        .console-bulk-reward__note { color:#68727d; font-size:.92rem; }
        @media(max-width:520px) {
            .console-user-card { padding:.9rem; }
            .console-user-card__top { flex-direction:column; }
            .console-user-card__actions { align-self:flex-end; }
        }
    </style>
    <header class="console-heading">
        <div><h2>Utilisateurs</h2><p>Comptes, équipe et solde principal.</p></div>
    </header>
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert"><strong>Une erreur empêche l’enregistrement.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    @if($canManageUsers)
        <details class="console-bulk-reward mb-3" @if(old('account_numbers')) open @endif>
            <summary class="btn btn-primary">Récompenses groupées</summary>
            <section class="card console-card mt-2" aria-label="Créditer, offrir un produit et marquer des promoteurs">
                <div class="card-body">
                    <p class="console-bulk-reward__note">Les actions choisies s’appliquent à chaque numéro valide. Si un compte est introuvable ou ambigu, aucune action n’est appliquée.</p>
                    <form method="POST" action="{{ route('admin.console.users.bulk-reward') }}" onsubmit="return confirm('Confirmer les actions choisies pour tous les comptes indiqués ?');">
                        @csrf
                        <div class="form-group">
                            <label class="console-form-label" for="bulk-account-numbers">Numéros des comptes</label>
                            <textarea id="bulk-account-numbers" class="form-control" name="account_numbers" rows="4" required placeholder="Un numéro par ligne, avec ou sans indicatif">{{ old('account_numbers') }}</textarea>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label class="console-form-label" for="bulk-amount">Montant à créditer par compte (FCFA)</label>
                                <input id="bulk-amount" class="form-control" type="number" name="amount_fcfa" min="1" max="1000000000" step="1" value="{{ old('amount_fcfa') }}">
                            </div>
                            <div class="form-group col-md-6">
                                <label class="console-form-label" for="bulk-reason">Motif du crédit</label>
                                <input id="bulk-reason" class="form-control" type="text" name="reason" maxlength="1000" value="{{ old('reason', 'Récompense de promotion') }}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="console-form-label" for="bulk-product">Produit à offrir à chaque compte</label>
                            <select id="bulk-product" class="form-control" name="product_id">
                                <option value="">Ne pas offrir de produit</option>
                                @foreach($bulkRewardProducts as $product)
                                    <option value="{{ $product->id }}" @selected((string) old('product_id') === (string) $product->id)>{{ $product->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-check mb-3">
                            <input id="bulk-mark-promoters" class="form-check-input" type="checkbox" name="mark_promoters" value="1" @checked(old('mark_promoters'))>
                            <label class="form-check-label" for="bulk-mark-promoters">Marquer tous ces comptes comme Promoteurs</label>
                        </div>
                        <button class="btn btn-success" type="submit">Appliquer à tous les comptes</button>
                    </form>
                </div>
            </section>
        </details>
    @endif

    <section class="card console-card mb-2">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.console.users.index') }}">
                <label class="console-form-label" for="user-search">Rechercher un compte</label>
                <div class="input-group">
                    <input id="user-search" class="form-control" type="search" name="search" value="{{ data_get($filters,'search') }}" placeholder="Téléphone, nom, e-mail ou code">
                    <div class="input-group-append"><button class="btn btn-primary" type="submit">Rechercher</button></div>
                </div>
                <div class="form-row mt-2">
                    <div class="form-group col-sm-6 mb-1">
                        <label class="console-form-label" for="user-country">Pays</label>
                        <select id="user-country" class="form-control" name="country">
                            <option value="">Tous les pays</option>
                            @foreach($countries as $country)<option value="{{ $country->id }}" @selected((string)data_get($filters,'country') === (string)$country->id)>{{ $country->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="form-group col-sm-6 mb-1">
                        <label class="console-form-label" for="user-status">Statut</label>
                        <select id="user-status" class="form-control" name="status">
                            <option value="">Tous les statuts</option>
                            <option value="active" @selected(data_get($filters,'status') === 'active')>Actif</option>
                            <option value="inactive" @selected(data_get($filters,'status') === 'inactive')>Inactif</option>
                        </select>
                    </div>
                </div>
                @if(data_get($filters,'filter'))<input type="hidden" name="filter" value="{{ data_get($filters,'filter') }}">@endif
            </form>
            <nav class="console-user-filter" aria-label="Filtres des utilisateurs">
                @foreach(['all'=>'Tous','banned'=>'Bannis','withdrawal_blocked'=>'Retrait bloqué','promoters'=>'Promoteurs'] as $key=>$label)
                    <a class="btn btn-sm {{ (data_get($filters,'filter','all') === $key) ? 'btn-primary' : 'btn-outline-secondary' }}"
                       href="{{ route('admin.console.users.index', array_filter(array_merge(request()->except('page','filter'), ['filter'=>$key]))) }}"
                       @if(data_get($filters,'filter','all') === $key) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <div class="d-flex justify-content-between flex-wrap text-muted small mt-1">
                <span>{{ number_format($users->total(), 0, ',', ' ') }} utilisateur{{ $users->total() > 1 ? 's' : '' }}</span>
                <span>Page {{ $users->currentPage() }} / {{ max(1,$users->lastPage()) }}</span>
            </div>
        </div>
    </section>

    @if($users->count())
        <section class="console-user-grid" aria-label="Résultats utilisateurs">
            @foreach($users as $user)
                <article class="console-user-card">
                    <div class="console-user-card__top">
                        <div>
                            <h3 class="console-user-card__name">{{ $user->name ?? $user->username ?? 'Compte utilisateur' }}</h3>
                            <div class="console-user-card__meta">{{ $user->phone ?? $user->email ?? 'Contact non renseigné' }} · {{ data_get($user,'country.name','—') }}</div>
                            <div class="console-user-card__meta">Code : {{ $user->ref_id ?? '—' }}</div>
                            @if(filled($user->ref_by))<div class="console-user-card__meta">Code parrain : {{ $user->ref_by }}</div>@endif
                        </div>
                        <div class="console-user-card__actions">
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.console.users.team',$user->id) }}">
                                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                Équipe
                            </a>
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.console.users.show',$user->id) }}" aria-label="{{ $canManageUsers ? 'Modifier' : 'Consulter' }} {{ $user->name ?? $user->username ?? 'le compte' }}">
                                @if($canManageUsers)
                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z"/></svg>
                                @else
                                    Consulter
                                @endif
                            </a>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap mt-2" style="gap:.35rem">
                        <span class="badge {{ $user->admin_is_banned ? 'badge-danger' : 'badge-success' }}">{{ $user->admin_is_banned ? 'Banni' : 'Actif' }}</span>
                        @if($user->is_promoter)<span class="badge badge-success">Promoteur</span>@endif
                        @if($user->admin_withdrawal_blocked)<span class="badge badge-warning">Retrait suspendu</span>@endif
                        @if($user->withdrawal_requires_invite)<span class="badge badge-info">Invitation requise</span>@endif
                    </div>
                    <div class="console-user-card__stats">
                        <div class="console-user-card__stat"><span>Solde</span><strong>{{ price($user->balance ?? 0) }}</strong></div>
                        <div class="console-user-card__stat"><span>Équipe</span><strong>{{ number_format($user->admin_team_size, 0, ',', ' ') }} membre{{ $user->admin_team_size === 1 ? '' : 's' }}</strong></div>
                        <div class="console-user-card__stat"><span>Commissions</span><strong>{{ price($user->admin_commissions) }}</strong></div>
                        <div class="console-user-card__stat"><span>Inscrit le</span><strong>{{ $user->created_at?->format('d/m/Y') ?? '—' }}</strong></div>
                    </div>
                </article>
            @endforeach
        </section>
        <div class="d-flex justify-content-between align-items-center flex-wrap mt-3">
            <small class="text-muted">{{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }} sur {{ $users->total() }}</small>
            {{ $users->appends(request()->query())->links('pagination::bootstrap-4') }}
        </div>
    @else
        <div class="console-empty">Aucun compte ne correspond à ces critères.</div>
    @endif
</div>
@endsection
