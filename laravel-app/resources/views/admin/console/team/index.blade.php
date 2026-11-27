@extends('admin.partials.master')
@section('admin_content')
<div class="console-shell container-fluid">
    @include('admin.console._styles')
    <header class="console-heading">
        <div><h2>Parrainage et équipes</h2><p>Consultation des relations de parrainage et des commissions enregistrées.</p></div>
    </header>
    @if($errors->any())<div class="alert alert-danger" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    <section class="card console-card mb-2">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.console.team.index') }}" class="form-row align-items-end">
                <div class="form-group col-md-7">
                    <label class="console-form-label" for="team-search">Identifiant de parrain, téléphone ou e-mail</label>
                    <input id="team-search" class="form-control" name="search" value="{{ data_get($filters,'search') }}" placeholder="Ex. identifiant ou téléphone" required>
                </div>
                <div class="form-group col-md-3">
                    <label class="console-form-label" for="team-level">Niveau affiché</label>
                    <select id="team-level" class="form-control" name="level">
                        @foreach([1,2,3] as $level)
                            <option value="{{ $level }}" @selected((string)data_get($filters,'level','1') === (string)$level)>Niveau {{ $level }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-2 d-flex">
                    <button class="btn btn-primary mr-1" type="submit">Rechercher</button>
                    <a class="btn btn-outline-secondary" href="{{ route('admin.console.team.index') }}">Effacer</a>
                </div>
            </form>
        </div>
    </section>
    @if($referrer)
        <section class="card console-card mb-2">
            <div class="card-body">
                <h4 class="console-subtitle">{{ $referrer->name ?? $referrer->username ?? 'Compte utilisateur' }}</h4>
                <p class="mb-0">Référence : {{ $referrer->ref_id }} · Téléphone : {{ $referrer->phone ?? '—' }}</p>
            </div>
        </section>
        <div class="row">
            @foreach([1 => 'first', 2 => 'second', 3 => 'third'] as $level => $commissionLevel)
                <div class="col-12 col-md-4 mb-1">
                    <div class="console-stat">
                        <span>Niveau {{ $level }} · {{ $levelCounts[$level] ?? 0 }} membres</span>
                        <strong>{{ price($commissionTotals[$commissionLevel] ?? 0) }}</strong>
                        <small>Commissions enregistrées</small>
                    </div>
                </div>
            @endforeach
        </div>
        <section class="card console-card mt-2">
            <div class="card-header"><h4 class="mb-0">Membres du niveau {{ data_get($filters,'level','1') }}</h4></div>
            <div class="card-body">
                @if($members->count())
                    <div class="console-table-wrap">
                        <table class="table table-striped console-table">
                            <thead><tr><th>Compte</th><th>Téléphone</th><th>E-mail</th><th>Identifiant</th><th>Parrain</th><th>Inscription</th></tr></thead>
                            <tbody>
                            @foreach($members as $member)
                                <tr>
                                    <td>{{ $member->name ?? $member->username ?? '—' }}</td>
                                    <td>{{ $member->phone ?? '—' }}</td>
                                    <td>{{ $member->email ?? '—' }}</td>
                                    <td>{{ $member->ref_id ?? '—' }}</td>
                                    <td>{{ $member->ref_by ?? '—' }}</td>
                                    <td>{{ $member->created_at?->format('d/m/Y') ?? '—' }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-2">{{ $members->appends(request()->query())->links('pagination::bootstrap-4') }}</div>
                @else
                    <div class="console-empty">Aucun membre trouvé à ce niveau.</div>
                @endif
            </div>
        </section>
    @elseif(!empty($filters['search']))
        <div class="alert alert-warning" role="status">Aucun compte correspondant n’a été trouvé.</div>
    @else
        <div class="console-empty">Recherchez un compte pour consulter son équipe et les commissions enregistrées à ses niveaux.</div>
    @endif
</div>
@endsection
