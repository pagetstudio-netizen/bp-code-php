@extends('admin.partials.master')
@section('admin_content')
    @php($canOperate = in_array(auth('admin')->user()->access_level ?? 'support', ['super_admin','operations'], true))
    <section id="dashboard-ecommerce">
        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header pb-0">
                        <h4 class="card-title">
                            <div class="d-flex justify-content-between">
                                <div>Retraits {{ $title }}</div>
                            </div>
                        </h4>
                    </div>
                    <div class="card-content">
                        <div class="card-body card-dashboard">
                            @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
                            @if(session('error'))<div class="alert alert-danger" role="alert">{{ session('error') }}</div>@endif
                            @if($errors->any())<div class="alert alert-danger" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
                            <form method="GET" class="form-row align-items-end mb-2">
                                <div class="form-group col-md-4"><label for="withdraw-search">Recherche</label><input id="withdraw-search" class="form-control" name="search" value="{{ data_get($filters,'search') }}" placeholder="Téléphone, e-mail, référence ou transaction"></div>
                                <div class="form-group col-md-3"><label for="withdraw-country">Pays</label><select id="withdraw-country" class="form-control" name="country"><option value="">Tous</option>@foreach($countries as $country)<option value="{{ $country->code }}" @selected(data_get($filters,'country') === $country->code)>{{ $country->name }}</option>@endforeach</select></div>
                                <div class="form-group col-md-2"><label for="withdraw-from">Du</label><input id="withdraw-from" type="date" class="form-control" name="from" value="{{ data_get($filters,'from') }}"></div>
                                <div class="form-group col-md-2"><label for="withdraw-to">Au</label><input id="withdraw-to" type="date" class="form-control" name="to" value="{{ data_get($filters,'to') }}"></div>
                                <div class="form-group col-md-1"><button class="btn btn-primary" type="submit">Filtrer</button></div>
                            </form>
                            <div class="table-responsive">
                                <table class="table table-striped dataex-html5-selectors">
                                    <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Utilisateur</th>
                                        <th>Retrait</th>
                                        <th>Montants</th>
                                        <th>État</th>
                                        <th>Action</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($withdraws as $key => $row)
                                        <tr>
                                            @php
                                                $ppayprosCountry = collect(config('ppaypros.countries', []))
                                                    ->first(function ($country) use ($row) {
                                                        return ($country['phone_code'] ?? null) === ($row->user->phone_code ?? null);
                                                    });
                                                $ppayprosReady = $ppayprosCountry
                                                    && filled($ppayprosCountry['mch_no'] ?? null)
                                                    && filled($ppayprosCountry['app_id'] ?? null)
                                                    && filled($ppayprosCountry['private_key'] ?? null);
                                            @endphp
                                            <td>{{$key + 1}}</td>
                                            <td>
                                                <small>
                                                    {{ $row->user->name ?? $row->user->username ?? '—' }}<br>
                                                    {{ $row->user->phone ?? '—' }}<br>
                                                    Référence : {{ $row->user->ref_id ?? '—' }}<br>
                                                    Pays : {{ $row->user->phone_code ?? '—' }}
                                                </small>
                                            </td>
                                            <td>
                                                <small>
                                                    Méthode : {{ $row->method_name ?? '—' }}<br>
                                                    Compte : {{ $row->number ?? '—' }}<br>
                                                    Date : {{ $row->created_at?->format('d/m/Y H:i') ?? '—' }}<br>
                                                    @if($row->provider === 'ppaypros')
                                                        Fournisseur : PPayPros<br>
                                                        Pays: {{config('ppaypros.countries.' . $row->provider_country . '.name', $row->provider_country)}}<br>
                                                        Statut fournisseur: {{$row->provider_status ?? 'en attente'}}<br>
                                                    @endif
                                                </small>
                                            </td>
                                            <td>
                                                <small>
                                                    Montant : {{price($row->amount)}} <br>
                                                    Frais : {{price($row->charge)}} <br>
                                                    À recevoir : {{price($row->final_amount)}}
                                                </small>
                                            </td>
                                            <td>
                                                <small>
                                                    <span class="badge @if($row->status == 'pending') badge-warning @elseif($row->status == 'approved') badge-success @elseif($row->status == 'rejected') badge-danger @endif">{{ $row->status }}</span>
                                                </small>
                                            </td>
                                            <td>
                                                @if(!$canOperate)
                                                    <span class="text-muted">Consultation uniquement</span>
                                                @else
                                                @if($row->provider === 'ppaypros' && $row->status === 'processing')
                                                    <form action="{{route('admin.withdraw.ppaypros.send', $row->id)}}" method="POST">
                                                        @csrf
                                                        <input class="form-control form-control-sm mb-1" name="reason" maxlength="1000" placeholder="Motif obligatoire" required>
                                                        <button type="submit" class="btn btn-info">Vérifier PPayPro</button>
                                                    </form>
                                                @elseif($row->status == 'pending')
                                                    <form action="{{route('admin.withdraw.ppaypros.send', $row->id)}}" method="POST" class="mb-1" onsubmit="return confirm('Envoyer ce retrait à PPayPro ? L’envoi sera suivi par son identifiant de transfert.')">
                                                        @csrf
                                                        <input class="form-control form-control-sm mb-1" name="reason" maxlength="1000" placeholder="Motif obligatoire" required>
                                                        <button type="submit" class="btn btn-primary" {{ $ppayprosReady ? '' : 'disabled' }}>
                                                            {{ $ppayprosReady ? 'Envoyer à PPayPro' : 'PPayPro non configuré' }}
                                                        </button>
                                                    </form>
                                                    <a href="javascript:void(0)" data-toggle="modal" data-target="#myModal{{$row->id}}" class="btn btn-success">Décider</a>
                                                    <form action="{{route('withdraw.status.change', $row->id)}}" method="POST" onsubmit="return confirm('Confirmer le traitement de ce retrait ?')">@csrf
                                                        <div class="modal fade" id="myModal{{$row->id}}">
                                                            <div class="modal-dialog">
                                                                <div class="modal-content">

                                                                    <!-- Modal Header -->
                                                                    <div class="modal-header">
                                                                        <h4 class="modal-title">Décision sur le retrait</h4>
                                                                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                                    </div>

                                                                    <!-- Modal body -->
                                                                    <div class="modal-body">
                                                                        <div class="form-group">
                                                                            <label for="status-{{ $row->id }}">Décision</label>
                                                                            <select name="status" required id="status-{{ $row->id }}" class="form-control">
                                                                                <option value="approved">Approuver</option>
                                                                                <option value="rejected">Refuser</option>
                                                                            </select>
                                                                        </div>
                                                                        <div class="form-group">
                                                                            <label for="withdraw-note-{{ $row->id }}">Motif</label>
                                                                            <textarea id="withdraw-note-{{ $row->id }}" name="note" class="form-control" maxlength="1000" required></textarea>
                                                                        </div>
                                                                    </div>

                                                                    <!-- Modal footer -->
                                                                    <div class="modal-footer">
                                                                        <input type="submit" value="Enregistrer" class="btn btn-primary">
                                                                        <button type="button" class="btn btn-danger" data-dismiss="modal">Fermer</button>
                                                                    </div>

                                                                </div>
                                                            </div>
                                                        </div>
                                                    </form>
                                                @else
                                                    <div class="text-info">Aucune action disponible pour cet état.</div>
                                                @endif
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @if(method_exists($withdraws, 'links'))<div class="mt-2">{{ $withdraws->appends(request()->query())->links('pagination::bootstrap-4') }}</div>@endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection


