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
    </div></section>
    <section class="card console-card mt-3">
        <div class="card-header"><h4 class="mb-0">Opérateurs disponibles pour les retraits</h4></div>
        <div class="card-body">
            <p class="small text-muted">Cette liste contrôle les opérateurs proposés sur la carte bancaire de retrait. Le code fournisseur sert aux virements PPayPros. Retirer une ligne la masque aux clients et bloque son utilisation pour les nouvelles demandes.</p>
            <div class="country-operators-grid">
                @foreach($countries as $country)
                    @php
                        $operatorRows = old('country_code') === $country->country_code
                            ? old('operators', $country->withdrawal_operators)
                            : $country->withdrawal_operators;
                        $operatorRows = array_values(is_array($operatorRows) ? $operatorRows : []);
                    @endphp
                    <section class="country-operator-card" data-next-index="{{ count($operatorRows) }}">
                        <header><div><span>{{ $country->country_code }}</span><h5>{{ $country->name }}</h5></div></header>
                        <form method="POST" action="{{ route('admin.console.countries.operators.update', $country->country_code) }}"
                              onsubmit="return confirm('Enregistrer les opérateurs disponibles pour ce pays ?')">
                            @csrf @method('PUT')
                            <input type="hidden" name="country_code" value="{{ $country->country_code }}">
                            <input type="hidden" name="operators_present" value="1">
                            <div class="country-operator-rows" data-country-operator-rows>
                                @foreach($operatorRows as $index => $operator)
                                    <div class="country-operator-row">
                                        <label>Code interne
                                            <input class="form-control" name="operators[{{ $index }}][code]" value="{{ $operator['code'] }}" maxlength="64" pattern="[a-z0-9_]+" required>
                                        </label>
                                        <label>Nom affiché
                                            <input class="form-control" name="operators[{{ $index }}][name]" value="{{ $operator['name'] }}" maxlength="80" required>
                                        </label>
                                        <label>Code fournisseur
                                            <input class="form-control" name="operators[{{ $index }}][provider_code]" value="{{ $operator['provider_code'] ?? '' }}" maxlength="64" required>
                                        </label>
                                        <button class="btn btn-outline-danger btn-sm" type="button" data-remove-operator aria-label="Supprimer cet opérateur">Supprimer</button>
                                    </div>
                                @endforeach
                            </div>
                            <div class="form-group mt-2">
                                <label for="country-reason-operators-{{ $country->country_code }}">Motif de modification</label>
                                <input id="country-reason-operators-{{ $country->country_code }}" class="form-control" name="reason" maxlength="1000" minlength="8" required>
                            </div>
                            <div class="d-flex flex-wrap align-items-center" style="gap:.5rem">
                                <button class="btn btn-sm btn-outline-primary" type="button" data-add-operator>Ajouter un opérateur</button>
                                <button class="btn btn-sm btn-primary" type="submit">Enregistrer la liste</button>
                            </div>
                        </form>
                    </section>
                @endforeach
            </div>
            <p class="small text-muted mt-2 mb-0">Les identifiants et paramètres de connexion des fournisseurs ne sont pas affichés dans cette interface.</p>
        </div>
    </section>
</div>
<style>
    .country-operators-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr)); gap:1rem; }
    .country-operator-card { min-width:0; padding:1rem; border:1px solid var(--console-line); border-radius:.6rem; background:#fff; }
    .country-operator-card header { display:flex; justify-content:space-between; margin-bottom:.75rem; }
    .country-operator-card header span { color:var(--console-muted); font-size:.75rem; font-weight:700; letter-spacing:.08em; }
    .country-operator-card h5 { margin:.15rem 0 0; color:var(--console-forest); font-weight:600; }
    .country-operator-row { display:grid; grid-template-columns:1fr 1.2fr 1fr auto; gap:.5rem; align-items:end; margin-bottom:.65rem; padding:.7rem; border:1px solid var(--console-line); border-radius:.5rem; background:var(--console-wash); }
    .country-operator-row label { min-width:0; margin:0; color:var(--console-muted); font-size:.75rem; }
    .country-operator-row .form-control { min-width:0; height:2.35rem; padding:.35rem .5rem; font-size:.84rem; }
    @media(max-width:767.98px) { .country-operator-row { grid-template-columns:1fr 1fr; } .country-operator-row button { grid-column:1/-1; } }
</style>
<script>
    (() => {
        document.querySelectorAll('.country-operator-card').forEach(card => {
            const rows = card.querySelector('[data-country-operator-rows]');
            let nextIndex = Number(card.dataset.nextIndex || 0);
            card.querySelector('[data-add-operator]')?.addEventListener('click', () => {
                const index = nextIndex++;
                const row = document.createElement('div');
                row.className = 'country-operator-row';
                row.innerHTML = `
                    <label>Code interne<input class="form-control" name="operators[${index}][code]" maxlength="64" pattern="[a-z0-9_]+" placeholder="ex: ci_wave" required></label>
                    <label>Nom affiché<input class="form-control" name="operators[${index}][name]" maxlength="80" placeholder="ex: Wave" required></label>
                    <label>Code fournisseur<input class="form-control" name="operators[${index}][provider_code]" maxlength="64" placeholder="Code API" required></label>
                    <button class="btn btn-outline-danger btn-sm" type="button" data-remove-operator>Supprimer</button>`;
                rows.appendChild(row);
            });
            card.addEventListener('click', event => {
                if (event.target.closest('[data-remove-operator]')) {
                    event.target.closest('.country-operator-row')?.remove();
                }
            });
        });
    })();
</script>
@endsection
