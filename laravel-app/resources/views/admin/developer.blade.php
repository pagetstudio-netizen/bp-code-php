@extends('admin.partials.master')
@section('admin_content')
    <style>
        .card-body {
            background: #425c49;
        }

        .text-muted {
            color: #fff !important;
        }

        h3 {
            color: #fff;
        }
    </style>
    <section id="dashboard-ecommerce">
        <div class="row">
            <div class="col-xl-12 col-12 dashboard-users">
                <div class="row  ">
                    <div class="col-12">
                        <div class="row">
                            <div class="col-sm-6 col-12 dashboard-users-danger">
                                <div class="card text-center">
                                    <div class="card-content">
                                        <div class="card-body py-1">
                                            <p class="text-muted">Lance le traitement des commissions échues. Chaque opération est verrouillée et traitée une seule fois.</p>
                                            <form action="{{route('admin.commission.process')}}" method="POST">
                                                @csrf
                                                <div class="form-group">
                                                    <label for="commission-reason">Motif</label>
                                                    <input id="commission-reason" name="reason" type="text" minlength="8" maxlength="1000" required class="form-control" placeholder="Motif du traitement">
                                                </div>
                                                <button type="submit" class="btn btn-success">Traiter les commissions</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
