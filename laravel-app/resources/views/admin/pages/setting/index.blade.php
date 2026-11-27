@extends('admin.partials.master')
@section('admin_content')
    @php
        $settingDefaults = [
            'withdraw_charge' => 0,
            'minimum_recharge' => 0,
            'maximum_recharge' => 0,
            'minimum_withdraw' => 0,
            'maximum_withdraw' => 0,
            'w_time_status' => 'inactive',
            'withdrawal_start_time' => '11:00',
            'withdrawal_end_time' => '17:00',
            'withdrawal_daily_limit' => 1,
            'checkin' => 0,
            'registration_bonus' => fcfa_to_usd(800),
            'telegram' => '',
            'channel' => '',
            'total_member_register_reword' => 0,
            'total_member_register_reword_amount' => 0,
        ];
        $settingValue = fn ($key) => old($key, data_get($data, $key, $settingDefaults[$key] ?? ''));
        $settingMoneyValue = fn ($key) => old(
            $key,
            number_format(usd_to_fcfa((float) data_get($data, $key, $settingDefaults[$key] ?? 0)), 0, '.', '')
        );
        $commissionValue = fn ($key, $default) => old($key, data_get($rebate, $key, $default));
    @endphp
    <style>
        label {
            text-transform: unset;
        }
    </style>
    <section id="dashboard-ecommerce">
        @if(!$data)
            <div class="alert alert-warning" role="alert">
                Aucun réglage n’est encore enregistré. Les champs affichent des valeurs initiales sûres ;
                ajoutez le logo avant le premier enregistrement.
            </div>
        @endif
        <div class="row">
            <div class="col-12">
                <form action="{{route('admin.setting.insert')}}" method="POST" enctype="multipart/form-data">@csrf
                    <input type="hidden" name="id" value="{{$data ? $data->id : ''}}">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">
                                <div class="d-flex justify-content-between">
                                    <div>{{$data ? 'Update' : 'Create New'}} Settings</div>
                                </div>
                            </h4>
                        </div>
                        <div class="card-content">
                            <div class="card-body">
                                <div class="row">

                                    <div class="col-sm-12 mt-2">
                                        <div class="row">
                                            <div class="col-12 col-sm-6">
                                                <fieldset class="form-group">
                                                    <label for="basicInputFile">Upload Photo <small>{Suggestion:
                                                            size 200X200(px)}</small> </label>
                                                    <div class="custom-file">
                                                        <input type="file" name="logo"
                                                               class="custom-file-input is-valid" id="inputGroupFile01"
                                                        @if(!$data) required
                                                               @else @endif onchange="showPreview(event)">
                                                        <label class="custom-file-label" for="inputGroupFile01">Choose
                                                            file</label>
                                                        <div class="valid-feedback">
                                                            <i class="bx bx-radio-circle"></i>
                                                            Note: Logo image mandatory
                                                        </div>
                                                    </div>
                                                </fieldset>
                                            </div>
                                            <div class="col-12 col-sm-6">
                                                <div class="image_preview">
                                                    <img
                                                        src="{{$data && $data->logo ? asset(view_image($data->logo)) : asset(not_found_img())}}"
                                                        id="file-ip-1-preview" class="rounded" alt="Preview Image"
                                                        style="width: 100px;height: 100px">
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-sm-12 mt-2">
                                        <div class="row">
                                            <div class="col-sm-6">
                                                <label for="withdraw_charge">Frais de retrait (%)</label>
                                                <input type="number" class="form-control is-valid"
                                                       name="withdraw_charge" id="withdraw_charge"
                                                       min="0" max="100" step="0.01" required
                                                       placeholder="Frais de retrait"
                                                        value="{{$settingValue('withdraw_charge')}}">
                                                <div class="valid-feedback">
                                                    <i class="bx bx-radio-circle"></i>
                                                    Pourcentage prélevé sur chaque demande de retrait.
                                                </div>
                                            </div>

                                            <div class="col-sm-6">
                                                <label for="minimum_recharge">Dépôt minimum (FCFA)</label>
                                                <input type="number" class="form-control is-valid"
                                                       name="minimum_recharge" id="minimum_recharge"
                                                       placeholder="Minimum Recharge"
                                                        value="{{$settingMoneyValue('minimum_recharge')}}">
                                                <div class="valid-feedback">
                                                    <i class="bx bx-radio-circle"></i>
                                                    Note: This is filed is optional
                                                </div>
                                            </div>

                                            <div class="col-sm-6">
                                                <label for="maximum_recharge">Dépôt maximum (FCFA)</label>
                                                <input type="number" class="form-control is-valid"
                                                       name="maximum_recharge" id="maximum_recharge"
                                                       placeholder="Maximum Recharge"
                                                        value="{{$settingMoneyValue('maximum_recharge')}}">
                                                <div class="valid-feedback">
                                                    <i class="bx bx-radio-circle"></i>
                                                    Note: This is filed is optional
                                                </div>
                                            </div>

                                            <div class="col-sm-6">
                                                <label for="minimum_withdraw">Retrait minimum (FCFA)</label>
                                                <input type="number" class="form-control is-valid"
                                                       name="minimum_withdraw" id="minimum_withdraw"
                                                       min="0" step="1" required placeholder="Minimum retrait"
                                                        value="{{$settingMoneyValue('minimum_withdraw')}}">
                                                <div class="valid-feedback">
                                                    <i class="bx bx-radio-circle"></i>
                                                    Note: This is filed is optional
                                                </div>
                                            </div>

                                            <div class="col-sm-6">
                                                <label for="maximum_withdraw">Retrait maximum (FCFA)</label>
                                                <input type="number" class="form-control is-valid"
                                                       name="maximum_withdraw" id="maximum_withdraw"
                                                       placeholder="Maximum Withdraw"
                                                        value="{{$settingMoneyValue('maximum_withdraw')}}">
                                                <div class="valid-feedback">
                                                    <i class="bx bx-radio-circle"></i>
                                                    Note: This is filed is optional
                                                </div>
                                            </div>

                                            <div class="col-sm-6">
                                                <label for="site_title">Withdraw Switch</label>
                                                <select class="form-control" name="w_time_status">
                                                    <option value="active" @if($settingValue('w_time_status') === 'active') selected @endif>START</option>
                                                    <option value="inactive" @if($settingValue('w_time_status') !== 'active') selected @endif>OFF</option>
                                                </select>
                                                <div class="valid-feedback">
                                                    <i class="bx bx-radio-circle"></i>
                                                    Note: This is filed is required
                                                </div>
                                            </div>

                                            <div class="col-12 mt-4">
                                                <h5>Disponibilité des retraits</h5>
                                                <p class="text-muted">Ces règles sont appliquées dès l’enregistrement. Les heures de référence sont celles du Togo et de la Côte d’Ivoire ; le Bénin et le Cameroun ont automatiquement une heure de plus.</p>
                                            </div>
                                            <div class="col-sm-4">
                                                <label for="withdrawal_start_time">Heure de début</label>
                                                <input type="time" class="form-control" name="withdrawal_start_time"
                                                       id="withdrawal_start_time" required
                                                       value="{{ $settingValue('withdrawal_start_time') }}">
                                            </div>
                                            <div class="col-sm-4">
                                                <label for="withdrawal_end_time">Heure de fin</label>
                                                <input type="time" class="form-control" name="withdrawal_end_time"
                                                       id="withdrawal_end_time" required
                                                       value="{{ $settingValue('withdrawal_end_time') }}">
                                            </div>
                                            <div class="col-sm-4">
                                                <label for="withdrawal_daily_limit">Nombre maximum par jour</label>
                                                <input type="number" class="form-control" name="withdrawal_daily_limit"
                                                       id="withdrawal_daily_limit" min="1" max="100" step="1" required
                                                       value="{{ $settingValue('withdrawal_daily_limit') }}">
                                            </div>

                                            <div class="col-sm-6">
                                                <label for="checkin">Récompense quotidienne (FCFA)</label>
                                                <input type="number" class="form-control is-valid"
                                                       name="checkin" id="checkin"
                                                       placeholder="Daily Checkin"
                                                        value="{{$settingMoneyValue('checkin')}}">
                                                <div class="valid-feedback">
                                                    <i class="bx bx-radio-circle"></i>
                                                    Note: This is filed is optional
                                                </div>
                                            </div>

                                            <div class="col-sm-6">
                                                <label for="registration_bonus">Bonus d’inscription (FCFA)</label>
                                                <input type="number" class="form-control is-valid"
                                                       name="registration_bonus" id="registration_bonus"
                                                       min="0" step="1" placeholder="800"
                                                        value="{{$settingMoneyValue('registration_bonus')}}">
                                                <div class="valid-feedback">
                                                    Bonus crédité aux nouveaux comptes. Les comptes déjà inscrits ne sont pas modifiés.
                                                </div>
                                            </div>

                                            <div class="col-12 mt-4">
                                                <h5>Commissions de parrainage</h5>
                                                <p class="text-muted">Ces taux s’appliquent aux achats futurs et restent modifiables ici.</p>
                                            </div>
                                            <div class="col-sm-4">
                                                <label for="team_commission1">Niveau 1 (%)</label>
                                                <input type="number" class="form-control" name="team_commission1" id="team_commission1"
                                                       min="0" max="100" step="0.01" required
                                                       value="{{ $commissionValue('team_commission1', 30) }}">
                                            </div>
                                            <div class="col-sm-4">
                                                <label for="team_commission2">Niveau 2 (%)</label>
                                                <input type="number" class="form-control" name="team_commission2" id="team_commission2"
                                                       min="0" max="100" step="0.01" required
                                                       value="{{ $commissionValue('team_commission2', 3) }}">
                                            </div>
                                            <div class="col-sm-4">
                                                <label for="team_commission3">Niveau 3 (%)</label>
                                                <input type="number" class="form-control" name="team_commission3" id="team_commission3"
                                                       min="0" max="100" step="0.01" required
                                                       value="{{ $commissionValue('team_commission3', 2) }}">
                                            </div>

                                            <div class="col-sm-6">
                                                <label for="telegram">telegram</label>
                                                <input type="text" class="form-control is-valid"
                                                       name="telegram" id="telegram"
                                                       placeholder="telegram"
                                                        value="{{$settingValue('telegram')}}">
                                                <div class="valid-feedback">
                                                    <i class="bx bx-radio-circle"></i>
                                                    Note: This is filed is optional
                                                </div>
                                            </div>

                                            <div class="col-sm-6">
                                                <label for="channel">channel</label>
                                                <input type="text" class="form-control is-valid"
                                                       name="channel" id="channel"
                                                       placeholder="channel"
                                                        value="{{$settingValue('channel')}}">
                                                <div class="valid-feedback">
                                                    <i class="bx bx-radio-circle"></i>
                                                    Note: This is filed is optional
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <div class="row">
                                <div class="col-sm-6">
                                    <label for="total_member_register_reword">Total Member Register Reword</label>
                                    <input type="number" class="form-control is-valid"
                                           name="total_member_register_reword" id="total_member_register_reword"
                                           placeholder="Total Member Register Reword"
                                            value="{{$settingValue('total_member_register_reword')}}">
                                    <div class="valid-feedback">
                                        <i class="bx bx-radio-circle"></i>
                                        Note: This is filed is optional
                                    </div>
                                </div>

                                <div class="col-sm-6">
                                    <label for="total_member_register_reword_amount">Montant de la récompense (FCFA)</label>
                                    <input type="number" class="form-control is-valid"
                                           name="total_member_register_reword_amount" id="total_member_register_reword_amount"
                                           placeholder="Total Member Register Reword Amount"
                                            value="{{$settingMoneyValue('total_member_register_reword_amount')}}">
                                    <div class="valid-feedback">
                                        <i class="bx bx-radio-circle"></i>
                                        Note: This is filed is optional
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h6 class="card-title">
                                <div class="d-flex justify-content-between">
                                    <div style="margin-top: .7rem !important">
                                        Submit Your Setting Information
                                    </div>
                                    <div>
                                        <div class="form-group mb-0">
                                            <button type="submit" class="btn btn-success"><i
                                                    class="bx bx-plus"></i>{{$data ? 'Update' : 'Submit'}} </button>
                                        </div>
                                    </div>
                                </div>
                            </h6>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </section>
    <script>
        function showPreview(event){
            if(event.target.files.length > 0){
                var src = URL.createObjectURL(event.target.files[0]);
                var preview = document.getElementById("file-ip-1-preview");
                preview.src = src;
                preview.style.display = "block";
            }
        }
        function calculateHour(_this){
            document.getElementById('hours').value = _this.value * 24
        }
    </script>
@endsection
