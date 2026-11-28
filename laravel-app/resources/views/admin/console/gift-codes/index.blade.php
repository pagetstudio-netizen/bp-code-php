@extends('admin.partials.master')
@section('admin_content')
<div class="console-shell container-fluid">
    @include('admin.console._styles')
    <header class="console-heading"><div><h2>Codes cadeaux</h2><p>Création et activation des avantages disponibles.</p></div></header>
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert"><strong>Vérifiez les informations saisies.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <section class="card console-card mb-2"><div class="card-header"><h4 class="mb-0">Créer un code cadeau</h4></div><div class="card-body">
        <form method="POST" action="{{ route('admin.console.gifts.store') }}" onsubmit="return confirm('Créer ce code cadeau et son avantage associé ?')">@csrf
            <div class="form-row">
                <div class="form-group col-md-4"><label class="console-form-label" for="gift-code">Code</label><input id="gift-code" class="form-control" name="code" maxlength="80" required></div>
                <div class="form-group col-md-4"><label class="console-form-label" for="gift-label">Nom</label><input id="gift-label" class="form-control" name="bonus_name" maxlength="150" required></div>
                <div class="form-group col-md-4"><label class="console-form-label" for="gift-service-counter">Nombre maximal d’utilisateurs</label><input id="gift-service-counter" class="form-control" type="number" name="set_service_counter" min="1" max="1000000" step="1" required></div>
                <div class="form-group col-md-4"><label class="console-form-label" for="gift-expiration-hours">Expiration — heures</label><input id="gift-expiration-hours" class="form-control" type="number" name="expiration_hours" min="0" max="8760" step="1" value="0" required></div>
                <div class="form-group col-md-4"><label class="console-form-label" for="gift-expiration-minutes">Expiration — minutes</label><input id="gift-expiration-minutes" class="form-control" type="number" name="expiration_minutes" min="0" max="59" step="1" value="30" required></div>
                <div class="form-group col-12"><label class="console-form-label" for="gift-reason">Motif de création</label><textarea id="gift-reason" name="reason" class="form-control" maxlength="1000" required></textarea></div>
            </div><button type="submit" class="btn btn-primary">Créer le code</button>
        </form>
    </div></section>
    <section class="card console-card mb-2"><div class="card-header"><h4 class="mb-0">Codes enregistrés</h4></div><div class="card-body">
        @if($bonuses->count())<div class="console-table-wrap"><table class="table table-striped console-table"><thead><tr><th>Nom</th><th>Code</th><th>Utilisations</th><th>Expiration</th><th>État</th><th>Action</th></tr></thead><tbody>
            @foreach($bonuses as $bonus)<tr>
                <td>{{ $bonus->bonus_name ?? $bonus->name ?? '—' }}</td>
                <td><code>{{ $bonus->code ?? $bonus->bonus_code ?? '—' }}</code></td>
                <td>{{ (int) ($bonus->counter ?? 0) }} / {{ (int) ($bonus->set_service_counter ?? 0) }}</td>
                <td>
                    @if($bonus->expires_at)
                        {{ $bonus->expires_at->format('d/m/Y H:i') }}
                    @elseif($bonus->expiry_duration_minutes)
                        Après activation — {{ intdiv($bonus->expiry_duration_minutes, 60) }} h {{ $bonus->expiry_duration_minutes % 60 }} min
                    @else
                        Sans expiration (ancien code)
                    @endif
                </td>
                <td><span class="badge {{ ($bonus->status ?? '') === 'active' ? 'badge-success' : 'badge-secondary' }}">{{ ($bonus->status ?? '') === 'active' ? 'Actif' : 'Inactif' }}</span></td><td>
                <form method="POST" action="{{ route('admin.console.gifts.toggle',$bonus->id) }}" onsubmit="return confirm('Confirmer le changement de disponibilité de ce code ?')">@csrf @method('PUT')<input type="hidden" name="status" value="{{ ($bonus->status ?? '') === 'active' ? 'inactive' : 'active' }}"><input class="form-control form-control-sm mb-1" name="reason" maxlength="1000" placeholder="Motif obligatoire" required>
                    <button class="btn btn-sm btn-outline-primary" type="submit">{{ ($bonus->status ?? '') === 'active' ? 'Désactiver' : 'Activer' }}</button>
                </form>
            </td></tr>@endforeach
        </tbody></table></div>@else<div class="console-empty">Aucun code cadeau n’a été créé.</div>@endif
    </div></section>
    <section class="card console-card"><div class="card-header"><h4 class="mb-0">Utilisations</h4></div><div class="card-body">
        @if($uses->count())<div class="console-table-wrap"><table class="table table-striped console-table"><thead><tr><th>Code</th><th>Utilisateur</th><th>Gain</th><th>Date</th><th>État</th></tr></thead><tbody>
            @foreach($uses as $use)<tr><td>{{ data_get($use,'bonus.code',data_get($use,'bonus_code','—')) }}</td><td>{{ data_get($use,'user.name',data_get($use,'user.phone','—')) }}</td><td>{{ price($use->amount ?? 0) }}</td><td>{{ $use->created_at ? $use->created_at->format('d/m/Y H:i') : '—' }}</td><td>{{ $use->status ?? 'Utilisé' }}</td></tr>@endforeach
        </tbody></table></div>@else<div class="console-empty">Aucune utilisation de code à afficher.</div>@endif
    </div></section>
</div>
@endsection
