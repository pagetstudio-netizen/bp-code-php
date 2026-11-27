<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>Buy Product_System</title>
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
        <p class="btn"><img width="20" height="20" src="https://img.icons8.com/ios-glyphs/30/chevron-left.png" alt="chevron-left"/></p>
        Buy Product </a>
</div>
<div class="product_details_main" style="margin-bottom: 200px; background: none">
    <img style="width: 100%;" data-cfsrc="{{asset($package->photo)}}" data-cfstyle="width: 100%;"
         src="{{asset($package->photo)}}">
    <div style="padding-left: 15px;padding-top: 15px">
        <p class="product_name">{{$package->name}}</p>
    </div>
    <div style="padding-left: 15px;padding-top: 5px">
        <p style="font-family: Arial, Arial;font-weight: 400;font-size: 14px;color: #999999;"> Limited to 100 purchase</p>
    </div>

    <div class="layui-row layui-col-space10" style="margin: 10px">
        <div class="layui-col-xs3">
            <div class="item">
                <p class="label">Each Price</p>
                <p class="value"><span class="position"><span class="unit"></span>{{price($package->price)}}</span></p>
            </div>
        </div>
        <div class="layui-col-xs3">
            <div class="item">
                <p class="label">Days</p>
                <p class="value">{{$package->validity}}</p>
            </div>
        </div>
        <div class="layui-col-xs3">
            <div class="item">
                <p class="label">Total Income</p>
                <p class="value"><span class="position"><span class="unit"></span>{{price($package->commission_with_avg_amount)}}</span></p>
            </div>
        </div>
    </div>
    <div class="product_details_card" style="background: #01539f;border-radius: 25px 25px 16px 16px;margin: 15px">
        <?php
        $buy = \App\Models\Purchase::where('user_id', user()->id)->where('package_id', $package->id)->first();
        $max_purchase_limit = 100; // Define your max purchase limit
        $purchased_count = \App\Models\Purchase::where('package_id', $package->id)->count();
        ?>
        <div style="padding: 15px">
            <div class="card_item">
                <p class="label">Payment</p>
                <p class="value price">{{price($package->price)}}</p>
            </div>
            <div class="flex_space">
                <div class="card_item" style="width: 50%">
                    <p class="label">Buy Share</p>
                    <p class="value buy_share price">1</p>
                </div>
                @if($package->type == 'tab1')
                    <div class="card_item" style="width: 50%">
                                                <p class="label">Daily Income</p>
                        <p class="value position price">{{price($package->commission_with_avg_amount / $package->validity)}}</p>
                    </div>
                @else
                    <div class="card_item" style="width: 50%">
                        <p class="label">Condition</p>
                        <p class="value position price" style="font-size: 16px;">Commission add after expired validity</p>
                    </div>
                @endif
            </div>

            <!-- Show "Success" button only if the purchase limit is reached -->
            @if($purchased_count >= $max_purchase_limit)
                <div class="flex_space">
                    <div class="card_item" style="width: 50%">
                        <p class="label">BuyDate</p>
                        <p class="value buy_share price">{{\Carbon\Carbon::parse($buy->created_at)->format('Y-m-d')}}</p>
                    </div>
                    <div class="card_item" style="width: 50%">
                        <p class="label">Expire</p>
                        <p class="value position price">{{\Carbon\Carbon::parse($buy->validity)->format('Y-m-d')}}</p>
                    </div>
                </div>

                <div class="layui-btn layui-btn-lg layui-btn-radius buy-btn layui-btn-fluid buy_btn">Success</div>
            @else
                <!-- Show "Buy Now" button if purchase limit has not been reached -->
                @if($purchased_count < $max_purchase_limit)
                    <div class="layui-btn layui-btn-lg layui-btn-radius buy-btn layui-btn-fluid buy_btn" onclick="buyConfirm()">Buy Now</div>
                @else
                    <div class="message_card">Purchase limit reached. Try again later.</div>
                @endif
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