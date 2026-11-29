<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>Détails du produit</title>
    <link rel="stylesheet" href="{{asset('public')}}/public/site/layui/css/layui.css">
    <link rel="stylesheet" href="{{asset('public')}}/public/site/css/common.css">
    <link rel="stylesheet" href="{{asset('public')}}/public/web/css/common.css">
    <style>
        .product_name {
            font-family: Arial, Arial;
            font-weight: 700;
            font-size: 20px;
            color: #FFFFFF;
            line-height: 24px;
        }

        .dashed {
            border-top: 1px dashed #cccccc;
            height: 1px;
            overflow: hidden;
        }

        .dashed:before, .dashed:after {
            display: block;
            position: absolute;
            content: "";
            width: 20px;
            height: 20px;
            background-color: #f3f5f9;
            border-radius: 50%;
            top: -10px;
        }

        .dashed:before {
            left: -10px;
        }

        .dashed:after {
            right: -10px;
        }

        .common_body {
            background-image: url({{asset('public')}}/public/uploads/product/20240922232820810992.jpg);
            background-repeat: no-repeat;
            background-size: 100%;
        }

        .product-detail-image {
            display: block;
            width: 100%;
            height: clamp(180px, 58vw, 280px);
            object-fit: contain;
            object-position: center;
            background: #fff;
        }

        @media (min-width: 768px) {
            .product-detail-image {
                height: 360px;
            }
        }

        .label {
            font-family: Arial, Arial;
            font-weight: 700;
            font-size: 12px;
            color: #359C5A;
        }

        .value {
            margin-top: 10px;
            font-family: Arial, Arial;
            font-weight: 700;
            font-size: 16px;
            color: #333333;
        }

        .item {
            text-align: center;
            background: #F4F3EE;
            border-radius: 8px 8px 8px 8px;
            height: 60px;
            padding-top: 20px;
            padding-bottom: 0px;
        }

        .unit {
            left: -8px;
            top: -5px;
        }

        .card_item {
            margin-bottom: 20px;
        }

        .card_item .label {
            font-family: Arial, Arial;
            font-weight: 700;
            font-size: 14px;
            color: #FFFFFF;
        }

        .card_item .value {
            font-family: Arial, Arial;
            font-weight: 400;
            font-size: 16px;
            color: #D3FDE2;
        }

        .card_item .price {
            font-family: Arial, Arial;
            font-weight: 700;
            font-size: 22px;
            color: #FBFF00;
        }

        .product_details_card .purchase-copy {
            font-size: 14px;
            line-height: 1.45;
            overflow-wrap: anywhere;
        }

        .product_details_card .buy_btn {
            background: #ABE8C1;
            color: #428D53;
        }

        .message_card {
            background: rgba(255, 249, 211, 0.9);
            border-radius: 8px 8px 8px 8px;
            font-family: Arial, Arial;
            font-weight: 400;
            font-size: 12px;
            color: #FF8400;
            line-height: 20px;
            padding: 10px 15px;
            margin-bottom: 10px;
        }

        .login_body .main .login_form .form_container .layui-input-wrap .layui-input, .layui-input-affix {
            height: 45px !important;
            line-height: 45px !important;
        }

        .layui-col-xs3 {
            width: 33%;
        }

        .common_body {
            padding: 0px;
            margin: 0px;
            margin-top: 50px;
            background: #fff !important;
        }
    </style>
</head>
<body class="common_body" style="margin-top: 0px; ">
<div class="common_header" style=" ">
    <a href="javascript:history.back(-1)" class="back position" style="color: #0b0f13 !important;">
        <p class="btn"><img width="20" height="20" src="https://img.icons8.com/ios-glyphs/30/chevron-left.png" alt="Retour"/></p>
        Détails du produit </a>
</div>
<div class="product_details_main" style="margin-bottom: 200px; background: none">
    <img class="product-detail-image" data-cfsrc="{{asset($package->photo)}}"
         src="{{asset($package->photo)}}" alt="{{ $package->name }}">
    <div style="padding-left: 15px;padding-top: 15px">
        <p class="product_name">{{$package->name}}</p>
    </div>
    @if($activePurchases->isNotEmpty())
        <div style="padding-left: 15px;padding-top: 5px">
            <p style="font-family: Arial, Arial;font-weight: 400;font-size: 14px;color: #999999;">Produits actifs achetés : {{ $activePurchases->count() }}</p>
        </div>
    @endif

    <div class="layui-row layui-col-space10" style="margin: 10px">
        <div class="layui-col-xs3">
            <div class="item">
                <p class="label">Prix du produit</p>
                <p class="value"><span class="position"><span class="unit"></span>{{price($package->price)}}</span></p>
            </div>
        </div>
        <div class="layui-col-xs3">
            <div class="item">
                <p class="label">Cycle</p>
                <p class="value">{{$package->validity}} jours</p>
            </div>
        </div>
        <div class="layui-col-xs3">
            <div class="item">
                <p class="label">Gain total</p>
                <p class="value"><span class="position"><span class="unit"></span>{{price(\App\Support\ProductEarnings::cycleTotal((float)$package->commission_with_avg_amount))}}</span></p>
            </div>
        </div>
    </div>
    <div class="product_details_card" style="background: #01539f;border-radius: 25px 25px 16px 16px;margin: 15px">
        <div style="padding: 15px">
            <div class="card_item">
                <p class="label">Montant à payer</p>
                <p class="value price">{{price($package->price)}}</p>
            </div>
            <div class="card_item">
                <p class="label">Achats multiples</p>
                <p class="value purchase-copy">Vous pouvez acheter plusieurs produits pour augmenter vos revenus.</p>
            </div>
            <div class="card_item">
                <p class="label">Conditions</p>
                <p class="value purchase-copy">Les gains sont crédités automatiquement sur votre compte toutes les 24 heures.</p>
            </div>

            @if($buy)
                <div class="flex_space">
                    <div class="card_item" style="width: 50%">
                        <p class="label">Date du dernier achat</p>
                        <p class="value buy_share price">{{\Carbon\Carbon::parse($buy->created_at)->format('d/m/Y')}}</p>
                    </div>
                    <div class="card_item" style="width: 50%">
                        <p class="label">Fin du dernier cycle</p>
                        <p class="value position price">{{\Carbon\Carbon::parse($buy->validity)->format('d/m/Y')}}</p>
                    </div>
                </div>
            @endif
            @if (($package->status ?? 'active') === 'active')
                <div class="layui-btn layui-btn-lg layui-btn-radius buy-btn layui-btn-fluid buy_btn" onclick="buyConfirm()">Acheter maintenant</div>
            @else
                <div class="layui-btn layui-btn-lg layui-btn-radius layui-btn-fluid" role="status" aria-disabled="true" style="background:#fff4f4;color:#c62828;border:1px solid #e7b7b7;cursor:not-allowed">Épuisé</div>
            @endif
        </div>
    </div>
</div>

<div class="loading" style="position: fixed; top: 50%; left: 50%; width: 100%; height: 100%; display: none; transform: translate(-50%, -50%); z-index: 22;">
    <img style="width: 120px;position: absolute;top: 50%; transform: translate(-50%, -50%); left: 50%;" src="{{asset('public/loading.gif')}}" alt="">
</div>

@include('alert-message')
@include('alert-message')

<form id="purchase-confirm-form" action="{{route('purchase.confirmation', $package->id)}}" method="POST" style="display:none">
    @csrf
</form>

<script>
    function buyConfirm(){
        document.querySelector('.loading').style.display = 'block';
        document.getElementById('purchase-confirm-form').submit();
    }
</script>

</body>
</html>