@php
    $minimumRechargeFcfa = (int) config('currency.minimum_recharge_fcfa', 3000);
@endphp
<html>
<head> 
    <meta charset="utf-8"> 
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1"> 
    <title>First_recharge</title> 
   <!-- <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/layui/2.5.7/css/layui.min.css">-->
    <link rel="stylesheet" href="/public/site/layui/css/layui.css"> 
    <link rel="stylesheet" href="/public/site/css/common.css">
     
    <style> 
        .quick {
            background: none;
            border-radius: 4px 4px 4px 4px;
            border: 1px solid #E8E8E8;
            padding: 10px;
            color: #B5B5B5;
            text-align: center;
            cursor: pointer; /* Add cursor pointer */
        }
        .quick p {
            font-family: PingFang SC, PingFang SC;
            font-weight: 400;
            font-size: 16px;
            color: #888888;
            line-height: 22px;
        }
        .quick_active {
            background: none;
            border-radius: 4px 4px 4px 4px;
            border: 1px solid #45A8E5;
            padding: 10px;
            color: #45A8E5;
            text-align: center;
            cursor: pointer; /* Add cursor pointer */
        }
        .quick_active p {
            font-family: PingFang SC, PingFang SC;
            font-weight: 400;
            font-size: 16px;
            color: #45A8E5;
            line-height: 22px;
        }
        .layui-panel-window {
            background: #FFFFFF !important;
            border-top: none;
        }
        .layui-input {
            background: none;
            color: #49494F;
            border: none;
        }
        .recharge-amount-field {
            display: flex;
            align-items: center;
            gap: 12px;
            min-height: 52px;
            padding: 0 16px;
            background: #FAFAFA;
            border: 1px solid #DEDEDE;
            border-radius: 4px;
        }
        .recharge-currency {
            flex: 0 0 auto;
            color: #49494F;
            font-weight: 700;
            white-space: nowrap;
        }
        .recharge-amount-field .layui-input {
            flex: 1 1 auto;
            width: 100%;
            min-width: 0;
            height: 50px;
            padding: 0;
            text-align: left;
        }
        .header {
            border: none;
            background: none;
            background-image: url("/public/site/img/user/bill_bg.png");
            background-size: 100% 180px;
            background-repeat: no-repeat;
            height: 180px;
            margin-bottom: 0px;
            padding-bottom: 0px;
        }
        .recharge_header {
            position: relative;
            z-index: 1;
        }
        .recharge_header_title {
            margin: 0;
            padding-top: 20px;
            color: #FFFFFF;
            font-family: Arial, Arial;
            font-size: 20px;
            font-weight: 700;
            line-height: 36px;
            text-align: center;
        }
        .recharge_back_button {
            position: absolute;
            z-index: 3;
            top: 20px;
            left: 15px;
            display: flex;
            width: 38px;
            height: 38px;
            align-items: center;
            justify-content: center;
            border: 1px solid #74BC8E;
            border-radius: 12px;
            background: #2FAB86;
            color: #FFFFFF;
            text-decoration: none;
        }
        .recharge_back_button svg {
            display: block;
            width: 20px;
            height: 20px;
        }
        .recharge_back_button:focus-visible {
            outline: 3px solid #FEDD4D;
            outline-offset: 3px;
        }
        .recharge-submit-button:disabled {
            cursor: wait;
            opacity: .65;
        }
    </style> 
</head>  
<body class="common_body"> 
    <div class="common_header common_header_order recharge_header">
        <a href="/home" class="recharge_back_button" aria-label="Back to home">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M15 18l-6-6 6-6" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </a>
        <h1 class="recharge_header_title">Recharge</h1>
    </div> 
    <div style="position:relative;top: -80px;margin: 15px"> 
        <div class="common_card"> 
            <div class="common_card_content" style="background: #FFFFFF;"> 
                <p class="value" style="font-family: Arial, Arial;font-weight: 700;font-size: 18px;color: #0F7A5A;line-height: 21px;">{{price(user()->balance)}}</p> 
                <p class="label" style="font-family: Arial, Arial;font-weight: 400;font-size: 14px;color: #888888;line-height: 21px;">Account balance</p> 
            </div> 
        </div> 
        <div class="common_card position"> 
            <div class="common_card_content" style="background: #FFFFFF;">
                <form class="layui-form" lay-filter="withdrawForm"> 
                    <div class="demo-login-container"> 
                        <h3 style="font-family: Arial, Arial;font-weight: 400;font-size: 18px;color: #3D3D3D; line-height: 22px;">Recharge amount</h3>
                        <div class="layui-form-item recharge-amount-field" style="margin-top: 20px;">
                            <span class="recharge-currency">FCFA</span>
                            <input
                                type="number"
                                name="amount"
                                id="recharge_amount"
                                value="{{ $minimumRechargeFcfa }}"
                                min="{{ $minimumRechargeFcfa }}"
                                step="1"
                                required
                                aria-label="Montant du rechargement en FCFA"
                                placeholder="À partir de {{ number_format($minimumRechargeFcfa, 0, ',', ' ') }}"
                                autocomplete="off"
                                class="layui-input">
                        </div>
                        <h3 style="font-family: Arial, Arial;font-weight: 400;font-size: 18px;color: #3D3D3D; line-height: 22px;">Quick Amount</h3> 
                        <div class="layui-row layui-col-space10" style="margin-top: 15px"> 
                            <div class="layui-col-xs4 layui-col-md4"> 
                                <div class="quick quick_active" data-value="{{ $minimumRechargeFcfa }}" onclick="getAmount(this, {{ $minimumRechargeFcfa }})">
                                    <p>{{ number_format($minimumRechargeFcfa, 0, ',', ' ') }}</p>
                                </div> 
                            </div> 
                            <div class="layui-col-xs4 layui-col-md4"> 
                                <div class="quick" data-value="18000" onclick="getAmount(this, 18000)">
                                    <p>18 000</p>
                                </div> 
                            </div> 
                            <div class="layui-col-xs4 layui-col-md4"> 
                                <div class="quick" data-value="30000" onclick="getAmount(this, 30000)">
                                    <p>30 000</p>
                                </div> 
                            </div> 
                            <div class="layui-col-xs4 layui-col-md4"> 
                                <div class="quick" data-value="60000" onclick="getAmount(this, 60000)">
                                    <p>60 000</p>
                                </div> 
                            </div> 
                            <div class="layui-col-xs4 layui-col-md4"> 
                                <div class="quick" data-value="240000" onclick="getAmount(this, 240000)">
                                    <p>240 000</p>
                                </div> 
                            </div> 
                            <div class="layui-col-xs4 layui-col-md4"> 
                                <div class="quick" data-value="300000" onclick="getAmount(this, 300000)">
                                    <p>300 000</p>
                                </div> 
                            </div> 
                        </div> 
                        <div style="position: fixed;bottom: 0px;width: 100%;margin: 0;left: 0px;border: none;padding: 0px; z-index: 99999"> 
                            <div style="padding: 15px;background: #FFFFFF"> 
                                <button id="recharge-submit-button" class="layui-btn layui-btn-lg layui-btn-fluid layui-btn-radius recharge-submit-button" 
                                    style="background: linear-gradient(102deg, #27C85D 0%, #24A196 100%); box-shadow: 0px 4px 10px 0px rgba(36,165,144,0.3); color: #FFFFFF !important; font-weight: 700" 
                                    onclick="goPayment(event)">Recharge Now</button> 
                            </div> 
                        </div> 
                    </div> 
                </form> 
            </div> 
        </div> 
        <div class="common_card position"> 
            <div class="common_card_content" style="background: #FFFFFF;"> 
                <div class="demo-login-container"> 
                    <h3 style="font-family: PingFang SC, PingFang SC;font-weight: 400;font-size: 16px;color: #1D5076;">Channel</h3> 
                    @foreach(($ppayprosCountries ?? collect()) as $country)
                    @php
                        $matchesAccountCountry = (auth()->user()->phone_code ?? null) === ($country['phone_code'] ?? null);
                        $channelReady = $matchesAccountCountry && ($country['configured'] ?? false);
                    @endphp
                    <label style="margin-top: 15px;padding:16px;background: #FFFFFF;border-radius: 8px;border: 1px solid {{ $channelReady ? '#2FAB86' : '#F0F0F0' }};display: flex;justify-content: space-between;align-items:center;gap:12px;cursor:pointer">
                        <span>
                            <strong>{{ $country['name'] }}</strong><br>
                            <small style="color:#888">
                                @if(!$matchesAccountCountry)
                                    Disponible uniquement pour les comptes enregistrés dans ce pays
                                @elseif(!$channelReady)
                                    Canal de paiement temporairement indisponible
                                @else
                                    Paiement mobile
                                @endif
                            </small>
                        </span>
                        <input
                            type="radio"
                            name="payment_method"
                            value="ppaypros:{{ $country['country_code'] }}"
                            style="width:20px;height:20px"
                        >
                    </label>
                    @endforeach
                    @foreach(($paymentMethods ?? collect()) as $el)
                    <div style="margin-top: 15px;padding:20px;background: #FFFFFF;border-radius: 8px 8px 8px 8px;border: 1px solid #F0F0F0;display: flex;justify-content: space-between"> 
                        <div lay-radio=""> 
                            <span>{{$el->name}}</span> 
                        </div> 
                        <input type="radio" name="payment_method" value="{{$el->name}}" style="width: 20px;height: 20px;"> 
                    </div> 
                    @endforeach
                </div> 
            </div> 
        </div> 
        <div class="common_card position"> 
            <div class="common_card_content"> 
                <div class="demo-login-container" style=""> 
                    <p class="common_explain">Explain</p> 
                    <div class="common_content"> 
                        <p> 1. Please do not modify the deposit amount. Unauthorized modification of the deposit amount will result in the deposit not being credited </p> 
                        <p> 2. Each deposit requires payment to be initiated through this page, please do not save the payment </p> 
                        <p> 3. Deposit received within 5 minutes, if not received within 5 minutes, please contact online customer service for processing </p> 
                        <p> 4. Due to too many deposit users, please try multiple times to obtain the deposit link or try again after a period of time </p>
                                            </div> 
                </div> 
            </div> 
        </div> 
    </div> 
    <form id="ppayprosPaymentForm" method="POST" action="{{ route('ppaypros.payment.initiate') }}" style="display:none">
        @csrf
        <input type="hidden" name="amount" id="ppayprosAmount">
        <input type="hidden" name="country" id="ppayprosCountry">
    </form>
    <a href="/help" id="service"> 
        <img src="/public/site/img/common/service.png" style="width: 40px;height: 40px"> 
    </a> 

    @include('alert-message')

    <script>
        function getAmount(_this, amount) {
            document.querySelector('input[name="amount"]').value = amount;

            var elements = document.querySelectorAll('.quick');
            for (let i = 0; i < elements.length; i++) {
                if (elements[i].classList.contains('quick_active')) {
                    elements[i].classList.remove('quick_active');
                }
            }
            _this.classList.add('quick_active');
        }

        function goPayment(event) {
            event.preventDefault(); // Prevent default form submission behavior

            var amountInput = document.getElementById('recharge_amount');
            var amount = Number(amountInput.value);
            var minimumAmount = {{ $minimumRechargeFcfa }};
            var methods = document.querySelector('input[name="payment_method"]:checked');
            
            if (!methods) {
                message("Choisissez un canal de paiement.");
                return 0;
            }
            if (!Number.isInteger(amount) || amount < minimumAmount) {
                message("Le dépôt minimum est de " + minimumAmount.toLocaleString('fr-FR') + " FCFA.");
                return 0;
            }

            if (methods.value.indexOf('ppaypros:') === 0) {
                var paymentForm = document.getElementById('ppayprosPaymentForm');
                var submitButton = document.getElementById('recharge-submit-button');
                if (paymentForm.dataset.submitting === 'true') {
                    return;
                }

                paymentForm.dataset.submitting = 'true';
                submitButton.disabled = true;
                submitButton.textContent = 'Redirection en cours…';
                document.getElementById('ppayprosAmount').value = amount;
                document.getElementById('ppayprosCountry').value = methods.value.split(':')[1];
                paymentForm.submit();
                return;
            }

            // Proceed with the payment redirection
            window.location.href = '{{url('user/payment')}}' + "/" + amount + "/" + methods.value;
        }
    </script>
</body>
</html>