@extends('admin.partials.master')
@section('admin_content')
<div class="console-shell container-fluid">
    @include('admin.console._styles')
    <header class="console-heading">
        <div><h2>Vue d’ensemble</h2><p>Activité opérationnelle et mouvements récents.</p></div>
    </header>
    @if(session('success')) <div class="alert alert-success" role="status">{{ session('success') }}</div> @endif
    @if($errors->any()) <div class="alert alert-danger" role="alert"><strong>Vérifiez les informations saisies.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
    <form method="GET" action="{{ route('admin.console.dashboard') }}" class="card console-card mb-2">
        <div class="card-body"><div class="form-row align-items-end">
            <div class="form-group col-sm-4 col-md-3 mb-1"><label class="console-form-label" for="filter-from">Du</label><input id="filter-from" class="form-control" type="date" name="from" value="{{ data_get($filters, 'from') }}"></div>
            <div class="form-group col-sm-4 col-md-3 mb-1"><label class="console-form-label" for="filter-to">Au</label><input id="filter-to" class="form-control" type="date" name="to" value="{{ data_get($filters, 'to') }}"></div>
            <div class="form-group col-sm-4 col-md-3 mb-1"><label class="console-form-label" for="filter-country">Pays</label><select id="filter-country" name="country" class="form-control"><option value="">Tous les pays</option>@foreach($countries as $country)<option value="{{ $country->id }}" @selected((string)data_get($filters, 'country') === (string)$country->id)>{{ $country->name }}</option>@endforeach</select></div>
            <div class="form-group col-md-3 mb-1 d-flex"><button class="btn btn-primary mr-1" type="submit">Appliquer</button><a class="btn btn-outline-secondary" href="{{ route('admin.console.dashboard') }}">Réinitialiser</a></div>
        </div></div>
    </form>
    <div class="row">
        @foreach([['Utilisateurs',data_get($stats,'users',0)],['Nouveaux utilisateurs',data_get($stats,'new_users',0)],['Dépôts en attente',data_get($stats,'pending_deposits',0)],['Retraits en attente',data_get($stats,'pending_withdrawals',0)],['Total des dépôts',data_get($stats,'deposits_total',0)],['Total des retraits',data_get($stats,'withdrawals_total',0)]] as [$label,$value])
            <div class="col-12 col-sm-6 col-xl-4 mb-1"><div class="console-stat"><span>{{ $label }}</span><strong>{{ in_array($label, ['Total des dépôts','Total des retraits'], true) ? price($value) : number_format((float) $value) }}</strong></div></div>
        @endforeach
    </div>
    @foreach([['Utilisateurs récents',$recentUsers,['name'=>'Nom','phone'=>'Téléphone','email'=>'E-mail','created_at'=>'Inscrit le']],['Dépôts récents',$recentDeposits,['user'=>'Compte','amount'=>'Montant','status'=>'État','created_at'=>'Date']],['Retraits récents',$recentWithdrawals,['user'=>'Compte','amount'=>'Montant','status'=>'État','created_at'=>'Date']]] as [$title,$items,$columns])
        <section class="card console-card mt-2">
            <div class="card-header"><h4 class="mb-0">{{ $title }}</h4></div>
            <div class="card-body p-0">
                @if($items && count($items))
                    <div class="console-table-wrap"><table class="table table-striped console-table"><thead><tr>@foreach($columns as $heading)<th scope="col">{{ $heading }}</th>@endforeach</tr></thead><tbody>
                    @foreach($items as $item)<tr>
                        @foreach($columns as $key=>$heading)<td>
                            @if($key === 'user'){{ data_get($item,'user.name',data_get($item,'user.phone','—')) }}
                            @elseif($key === 'amount'){{ price(data_get($item,'amount',0)) }}
                            @elseif($key === 'created_at'){{ data_get($item,$key) ? \Illuminate\Support\Carbon::parse(data_get($item,$key))->format('d/m/Y H:i') : '—' }}
                            @else{{ data_get($item,$key,'—') }}@endif
                        </td>@endforeach
                    </tr>@endforeach
                    </tbody></table></div>
                @else<div class="console-empty m-1">Aucune donnée récente pour cette période.</div>@endif
            </div>
        </section>
    @endforeach
</div>
@endsection
