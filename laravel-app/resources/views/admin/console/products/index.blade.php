@extends('admin.partials.master')
@section('admin_content')
<div class="console-shell container-fluid">
    @include('admin.console._styles')
    <header class="console-heading"><div><h2>Produits</h2><p>Gestion des offres disponibles aux utilisateurs.</p></div></header>
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert"><strong>Vérifiez les informations saisies.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <section class="card console-card mb-2"><div class="card-header"><h4 class="mb-0">Ajouter un produit</h4></div><div class="card-body">
        <form method="POST" action="{{ route('admin.console.products.store') }}" enctype="multipart/form-data" onsubmit="return confirm('Créer ce produit et appliquer son prix aux nouvelles souscriptions ?')">@csrf
            <div class="form-row">
                <div class="form-group col-md-5"><label class="console-form-label" for="new-product-name">Nom</label><input id="new-product-name" class="form-control" name="name" maxlength="150" required></div>
                <div class="form-group col-md-3"><label class="console-form-label" for="new-product-price">Prix (FCFA)</label><input id="new-product-price" class="form-control" type="number" name="price" min="0" step="1" required></div>
                <div class="form-group col-md-4"><label class="console-form-label" for="new-product-duration">Cycle (jours)</label><input id="new-product-duration" class="form-control" type="number" name="duration" min="1" step="1" value="180" required></div>
                <div class="form-group col-md-4"><label class="console-form-label" for="new-product-commission">Gain total du cycle (FCFA)</label><input id="new-product-commission" class="form-control" type="number" name="commission_with_avg_amount" min="0" step="1" required><small class="form-text text-muted">Configuration du produit, sans garantie de rendement.</small></div>
                <div class="form-group col-md-4"><label class="console-form-label">Catégorie</label><div class="form-control-plaintext">Produit</div></div>
                <div class="form-group col-12"><label class="console-form-label" for="new-product-photo">Photo du produit</label><input id="new-product-photo" class="form-control-file d-block" type="file" name="photo" accept="image/*" required></div>
                <div class="form-group col-12"><label class="console-form-label" for="new-product-reason">Motif de création</label><textarea id="new-product-reason" class="form-control" name="reason" maxlength="1000" required></textarea></div>
            </div>
            <button type="submit" class="btn btn-primary">Créer le produit</button>
        </form>
    </div></section>
    <section class="card console-card"><div class="card-header"><h4 class="mb-0">Catalogue</h4></div><div class="card-body">
        @if($packages->count())
            <div class="console-table-wrap"><table class="table table-striped console-table"><thead><tr><th>Produit</th><th>Prix</th><th>Cycle</th><th>Disponibilité</th><th>Actions</th></tr></thead><tbody>
            @foreach($packages as $package)<tr><td colspan="3"><form id="product-{{ $package->id }}" method="POST" action="{{ route('admin.console.products.update',$package->id) }}" enctype="multipart/form-data" onsubmit="return confirm('Confirmer la mise à jour de ce produit ? Les paramètres économiques sont conservés.')">@csrf @method('PUT')
                <div class="form-row align-items-center mb-0">
                    <div class="form-group col-md-5 mb-1"><label class="sr-only" for="product-name-{{ $package->id }}">Nom du produit</label><input id="product-name-{{ $package->id }}" class="form-control" name="name" value="{{ $package->name }}" required></div>
                    <div class="form-group col-md-3 mb-1"><label class="sr-only" for="product-price-{{ $package->id }}">Prix en FCFA</label><input id="product-price-{{ $package->id }}" class="form-control" type="number" name="price" min="0" step="1" value="{{ number_format((float)($package->price ?? 0),0,'.','') }}" required></div>
                    <div class="form-group col-md-4 mb-1"><label class="sr-only" for="product-duration-{{ $package->id }}">Cycle en jours</label><input id="product-duration-{{ $package->id }}" class="form-control" type="number" name="duration" min="1" value="{{ $package->duration ?? 1 }}" required></div>
                    <div class="form-group col-md-4 mb-1"><label class="console-form-label" for="product-commission-{{ $package->id }}">Gain total du cycle (FCFA)</label><input id="product-commission-{{ $package->id }}" class="form-control" type="number" name="commission_with_avg_amount" min="0" step="1" value="{{ number_format(\App\Support\ProductEarnings::cycleTotal((float)($package->commission_with_avg_amount ?? 0)),0,'.','') }}" required><small class="form-text text-muted">Gain total prévu sur tout le cycle de 180 jours.</small></div>
                    <div class="form-group col-md-4 mb-1"><label class="console-form-label">Catégorie</label><div class="form-control-plaintext">Produit</div></div>
                    <div class="form-group col-12 mb-1"><label class="console-form-label" for="product-photo-{{ $package->id }}">Remplacer la photo (facultatif)</label><input id="product-photo-{{ $package->id }}" class="form-control-file d-block" type="file" name="photo" accept="image/*"></div>
                    <div class="form-group col-12 mb-1"><label class="console-form-label" for="product-reason-{{ $package->id }}">Motif de modification</label><input id="product-reason-{{ $package->id }}" class="form-control" name="reason" maxlength="1000" required></div>
                </div></form></td><td class="text-center">
                    <span class="badge {{ $package->status === 'active' ? 'badge-success' : 'badge-secondary' }}">{{ $package->status === 'active' ? 'Ouvert' : 'Fermé' }}</span>
                    <form class="mt-1" method="POST" action="{{ route('admin.console.products.availability',$package->id) }}" onsubmit="return confirm('{{ $package->status === 'active' ? 'Fermer' : 'Ouvrir' }} la vente de ce produit ?')">@csrf @method('PUT')
                        <input type="hidden" name="status" value="{{ $package->status === 'active' ? 'inactive' : 'active' }}">
                        <button type="submit" class="btn btn-sm btn-light" aria-label="{{ $package->status === 'active' ? 'Fermer la vente' : 'Ouvrir la vente' }}" title="{{ $package->status === 'active' ? 'Fermer la vente' : 'Ouvrir la vente' }}">
                            @if($package->status === 'active')
                                <img src="{{ asset('public') }}/public/site/img/product-status/sold-out.png" alt="" style="width:72px;height:21px;object-fit:contain">
                            @else
                                <img src="{{ asset('public') }}/public/site/img/product-status/available.png" alt="" style="width:30px;height:30px;object-fit:contain">
                            @endif
                        </button>
                    </form>
                </td><td>
                    <button form="product-{{ $package->id }}" type="submit" class="btn btn-sm btn-outline-primary mb-1">Enregistrer</button>
                    <form method="POST" action="{{ route('admin.console.products.delete',$package->id) }}" onsubmit="return confirm('Supprimer ce produit ? S’il possède des achats, il sera désactivé pour préserver leur historique.')">@csrf @method('DELETE')<input class="form-control form-control-sm mb-1" name="reason" maxlength="1000" placeholder="Motif obligatoire" required><button class="btn btn-sm btn-outline-danger" type="submit">Supprimer</button></form>
                </td></tr>@endforeach
            </tbody></table></div>
        @else<div class="console-empty">Aucun produit n’est configuré.</div>@endif
    </div></section>
</div>
@endsection
