@extends('admin.partials.master')
@section('admin_content')
<div class="console-shell container-fluid">
    @include('admin.console._styles')
    <header class="console-heading"><div><h2>Pays</h2><p>État opérationnel des pays pris en charge.</p></div></header>
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert"><strong>Vérifiez les informations saisies.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <section class="card console-card"><div class="card-header"><h4 class="mb-0">Pays configurés</h4></div><div class="card-body">
        @if($countries->count())<div class="console-table-wrap"><table class="table table-striped console-table"><thead><tr><th>Code pays</th><th>Nom</th><th>Indicatif</th><th>Devise</th><th>État</th><th>Action</th></tr></thead><tbody>
            @foreach($countries as $country)<tr><td>{{ $country->country_code }}</td><td>{{ $country->name }}</td><td>{{ $country->phone_code ?? '—' }}</td><td>{{ $country->currency ?? '—' }}</td><td>
                <form id="country-{{ $loop->index }}" method="POST" action="{{ route('admin.console.countries.update',$country->country_code) }}" onsubmit="return confirm('Confirmer la mise à jour de ce pays ?')">@csrf @method('PUT')
                    <label class="sr-only" for="country-active-{{ $loop->index }}">État de {{ $country->name }}</label><select id="country-active-{{ $loop->index }}" class="form-control" name="is_active"><option value="1" @selected((bool)$country->is_active)>Actif</option><option value="0" @selected(!(bool)$country->is_active)>Inactif</option></select>
                    <label class="sr-only" for="country-reason-{{ $loop->index }}">Motif de modification</label><input id="country-reason-{{ $loop->index }}" class="form-control form-control-sm mt-1" name="reason" maxlength="1000" placeholder="Motif obligatoire" required>
                </form>
            </td><td><button form="country-{{ $loop->index }}" class="btn btn-sm btn-outline-primary" type="submit">Enregistrer</button></td></tr>@endforeach
        </tbody></table></div>@else<div class="console-empty">Aucun pays configuré.</div>@endif
        <p class="small text-muted mt-1 mb-0">Les identifiants et paramètres de connexion des fournisseurs ne sont pas affichés dans cette interface.</p>
    </div></section>
</div>
@endsection
