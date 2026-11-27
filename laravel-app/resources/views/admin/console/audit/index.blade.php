@extends('admin.partials.master')
@section('admin_content')
<div class="console-shell container-fluid">
    @include('admin.console._styles')
    <header class="console-heading"><div><h2>Journal d’audit</h2><p>Traçabilité des opérations administratives, sans données confidentielles.</p></div></header>
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <section class="card console-card"><div class="card-body">
        <form method="GET" action="{{ route('admin.console.audit.index') }}" class="mb-2">
            <div class="form-row align-items-end">
                <div class="form-group col-md-4"><label class="console-form-label" for="audit-search">Recherche</label><input id="audit-search" class="form-control" name="search" value="{{ data_get($filters,'search') }}" placeholder="Acteur, action ou cible"></div>
                <div class="form-group col-sm-6 col-md-3"><label class="console-form-label" for="audit-outcome">Résultat</label><select id="audit-outcome" class="form-control" name="outcome"><option value="">Tous</option><option value="success" @selected(data_get($filters,'outcome') === 'success')>Réussi</option><option value="failure" @selected(data_get($filters,'outcome') === 'failure')>Échec</option></select></div>
                <div class="form-group col-sm-6 col-md-3"><label class="console-form-label" for="audit-action">Action</label><input id="audit-action" class="form-control" name="action" value="{{ data_get($filters,'action') }}"></div>
                <div class="form-group col-md-2 d-flex"><button class="btn btn-primary mr-1" type="submit">Filtrer</button><a class="btn btn-outline-secondary" href="{{ route('admin.console.audit.index') }}">Effacer</a></div>
            </div>
        </form>
        @if($logs->count())
            <div class="console-table-wrap"><table class="table table-striped console-table"><thead><tr><th>Acteur</th><th>Action</th><th>Cible</th><th>Date et heure</th><th>Résultat</th></tr></thead><tbody>
                @foreach($logs as $log)<tr>
                    <td>{{ data_get($log,'actor.name',data_get($log,'actor.email','—')) }}</td>
                    <td>{{ $log->action ?? '—' }}</td>
                    <td>{{ $log->target_type ?? '—' }}{{ $log->target_id ? ' · #'.$log->target_id : '' }}</td>
                    <td>{{ $log->created_at ? $log->created_at->format('d/m/Y H:i:s') : '—' }}</td>
                    <td><span class="badge {{ in_array(($log->outcome ?? ''),['success','réussi'],true) ? 'badge-success' : 'badge-secondary' }}">{{ $log->outcome ?? '—' }}</span></td>
                </tr>@endforeach
            </tbody></table></div>
            <div class="d-flex justify-content-between align-items-center flex-wrap mt-2"><small class="text-muted">{{ $logs->firstItem() ?? 0 }}–{{ $logs->lastItem() ?? 0 }} sur {{ $logs->total() }}</small>{{ $logs->appends(request()->query())->links('pagination::bootstrap-4') }}</div>
        @else<div class="console-empty">Aucune entrée d’audit ne correspond aux critères.</div>@endif
    </div></section>
</div>
@endsection
