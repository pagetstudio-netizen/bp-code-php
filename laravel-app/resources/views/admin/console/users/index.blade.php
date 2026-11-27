@extends('admin.partials.master')
@section('admin_content')
<div class="console-shell container-fluid">
    @include('admin.console._styles')
    <header class="console-heading"><div><h2>Comptes utilisateurs</h2><p>Recherche et consultation des comptes Mining Site.</p></div></header>
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert"><strong>Une erreur empêche l’enregistrement.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <section class="card console-card">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.console.users.index') }}" class="mb-2">
                <div class="form-row align-items-end">
                    <div class="form-group col-md-5"><label class="console-form-label" for="user-search">Téléphone, e-mail ou identifiant de parrainage</label><input id="user-search" class="form-control" type="search" name="search" value="{{ data_get($filters,'search') }}" placeholder="Saisir un terme de recherche"></div>
                    <div class="form-group col-sm-6 col-md-3"><label class="console-form-label" for="user-status">État</label><select id="user-status" class="form-control" name="status"><option value="">Tous</option><option value="active" @selected(data_get($filters,'status') === 'active')>Actif</option><option value="inactive" @selected(data_get($filters,'status') === 'inactive')>Inactif</option></select></div>
                    <div class="form-group col-sm-6 col-md-2"><label class="console-form-label" for="user-country">Pays</label><select id="user-country" class="form-control" name="country"><option value="">Tous</option>@foreach($countries as $country)<option value="{{ $country->id }}" @selected((string)data_get($filters,'country') === (string)$country->id)>{{ $country->name }}</option>@endforeach</select></div>
                    <div class="form-group col-md-2 d-flex"><button class="btn btn-primary mr-1" type="submit">Filtrer</button><a class="btn btn-outline-secondary" href="{{ route('admin.console.users.index') }}">Effacer</a></div>
                </div>
            </form>
            @if($users->count())
                <div class="console-table-wrap"><table class="table table-striped console-table">
                    <thead><tr><th scope="col">Compte</th><th scope="col">Téléphone</th><th scope="col">E-mail</th><th scope="col">Référence</th><th scope="col">Pays</th><th scope="col">État</th><th scope="col"><span class="sr-only">Action</span></th></tr></thead>
                    <tbody>@foreach($users as $user)<tr>
                        <td><strong>{{ $user->name ?? $user->username ?? '—' }}</strong><small class="d-block text-muted">#{{ $user->id }}</small></td>
                        <td>{{ $user->phone ?? '—' }}</td><td>{{ $user->email ?? '—' }}</td><td>{{ $user->ref_id ?? '—' }}</td>
                        <td>{{ data_get($user,'country.name','—') }}</td><td><span class="badge {{ ($user->status ?? '') === 'active' ? 'badge-success' : 'badge-secondary' }}">{{ ($user->status ?? '') === 'active' ? 'Actif' : 'Inactif' }}</span></td>
                        <td><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.console.users.show',$user->id) }}">Consulter<span class="sr-only"> le compte de {{ $user->name ?? $user->username ?? $user->id }}</span></a></td>
                    </tr>@endforeach</tbody>
                </table></div>
                <div class="d-flex justify-content-between align-items-center flex-wrap mt-2"><small class="text-muted">{{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }} sur {{ $users->total() }}</small>{{ $users->appends(request()->query())->links('pagination::bootstrap-4') }}</div>
            @else<div class="console-empty">Aucun compte ne correspond à ces critères.</div>@endif
        </div>
    </section>
</div>
@endsection
