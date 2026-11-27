@extends('admin.partials.master')
@section('admin_content')
@php($canOperate = in_array(auth('admin')->user()->access_level ?? 'support', ['super_admin','operations'], true))
<style>
    div#DataTables_Table_0_wrapper .btn {
    padding: 0 1.5rem;
    margin: 9px !important;
}
</style>
    <section id="dashboard-ecommerce">
        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header pb-0">
                        <h4 class="card-title">
                            <div class="d-flex justify-content-between">
                                 <div>Dépôts {{ $title }}</div>
                            </div>
                        </h4>
                    </div>
                    <div class="card-content">
                        <div class="card-body card-dashboard">
                            @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
                            @if(session('error'))<div class="alert alert-danger" role="alert">{{ session('error') }}</div>@endif
                            @if($errors->any())<div class="alert alert-danger" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
                            <form method="GET" class="form-row align-items-end mb-2">
                                <div class="form-group col-md-4"><label for="payment-search">Recherche</label><input id="payment-search" class="form-control" name="search" value="{{ data_get($filters,'search') }}" placeholder="Téléphone, e-mail, référence ou transaction"></div>
                                <div class="form-group col-md-3"><label for="payment-country">Pays</label><select id="payment-country" class="form-control" name="country"><option value="">Tous</option>@foreach($countries as $country)<option value="{{ $country->code }}" @selected(data_get($filters,'country') === $country->code)>{{ $country->name }}</option>@endforeach</select></div>
                                <div class="form-group col-md-2"><label for="payment-from">Du</label><input id="payment-from" type="date" class="form-control" name="from" value="{{ data_get($filters,'from') }}"></div>
                                <div class="form-group col-md-2"><label for="payment-to">Au</label><input id="payment-to" type="date" class="form-control" name="to" value="{{ data_get($filters,'to') }}"></div>
                                <div class="form-group col-md-1"><button class="btn btn-primary" type="submit">Filtrer</button></div>
                            </form>
                            <div class="table-responsive">
                                <table class="table table-striped dataex-html5-selectors">
                                    <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Utilisateur</th>
                                        <th>Dépôt</th>
                                        <th>Montant</th>
                                        <th>État</th>
                                        <th>Action</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($payments as $key => $row)
                                        <tr>
                                            <td>{{$key + 1}}</td>
                                            <td>
                                                <small>
                                                    {{ $row->user->name ?? $row->user->username ?? '—' }}<br>
                                                    {{ $row->user->phone ?? '—' }}<br>
                                                    Référence : {{ $row->user->ref_id ?? '—' }}
                                                </small>
                                            </td>
                                            <td>
                                                <small>
                                                    Méthode : {{ $row->method_name ?? '—' }}<br>
                                                    Date : {{ $row->created_at?->format('d/m/Y H:i') ?? $row->date ?? '—' }}
                                                </small>
                                            </td>
                                            <td>
                                                <small>
                                                    Transaction : <strong>{{ $row->transaction_id ?? '—' }}</strong><br>
                                                    Crédit : {{ price($row->final_amount ?? $row->amount ?? 0) }}
                                                </small>
                                            </td>
                                            <td>
                                                <small>
                                                    <span class="badge @if($row->status == 'pending') badge-warning @elseif($row->status == 'approved') badge-success @elseif($row->status == 'rejected') badge-danger @endif">{{ $row->status }}</span>
                                                </small>
                                            </td>
                                            <td>
                                                @if($row->status == 'approved')
                                                    <span class="text-success">Dépôt approuvé</span>
                                                @elseif($row->status == 'pending')
                                                    @if($canOperate)
                                                    <form method="POST" action="{{ route('payment.status.change.approved', $row->id) }}" class="mb-1" onsubmit="return confirm('Créditer le compte et approuver ce dépôt ?')">@csrf
                                                        <label class="sr-only" for="approve-reason-{{ $row->id }}">Motif d’approbation</label><input id="approve-reason-{{ $row->id }}" class="form-control form-control-sm mb-1" name="reason" maxlength="1000" placeholder="Motif obligatoire" required>
                                                        <button type="submit" class="btn btn-success btn-sm">Approuver</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('payment.status.change.rejected', $row->id) }}" onsubmit="return confirm('Refuser ce dépôt ? Aucun solde ne sera modifié.')">@csrf
                                                        <label class="sr-only" for="reject-reason-{{ $row->id }}">Motif de refus</label><input id="reject-reason-{{ $row->id }}" class="form-control form-control-sm mb-1" name="reason" maxlength="1000" placeholder="Motif obligatoire" required>
                                                        <button type="submit" class="btn btn-danger btn-sm">Refuser</button>
                                                    </form>
                                                    @else<span class="text-muted">Consultation uniquement</span>@endif
                                                @elseif($row->status == 'rejected')
                                                    <span class="text-danger">Dépôt refusé</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @if(method_exists($payments, 'links'))<div class="mt-2">{{ $payments->appends(request()->query())->links('pagination::bootstrap-4') }}</div>@endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection


