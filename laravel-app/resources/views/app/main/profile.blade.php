<html>
 <head> 
  <meta charset="utf-8"> 
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1"> 
  <title>My</title> 
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/layui/2.5.7/css/layui.min.css"
  <link rel="stylesheet" href="/public/site/layui/css/layui.css"> 
  <link rel="stylesheet" href="/public/site/css/common.css"> 
  <style>
        .header{
            height: 220px;

        }
        .info_card{
            height: 50px;
            background: none;
            border-radius: 8px 8px 8px 8px;

            padding: 15px;
            margin-top: 20px;
        }
        .info_card .username{
            margin: 0;
            padding: 0;
            padding-left: 10px;
            line-height: 1;
        }
        .info_card .username .nickname{
            font-family: Arial, Arial;
            font-weight: 400;
            font-size: 16px;
            color: #FFFFFF;
            font-weight: 700;
            line-height: 20px;
        }
        .info_card .username .account{
            margin-top: 8px;
            font-family: Arial, Arial;
            font-weight: 400;
            font-size: 14px;
            color: #FFFFFF;
        }
        .info_card .avatar{
            width: 50px;
            height: 50px;
            border-radius: 50%;
            border: 3px solid #EEEEEE;
        }
        .balance_card{
            background: rgba(255,255,255,0.95);
            border-radius: 8px 8px 8px 8px;
            border: 1px solid #FFFFFF;
            padding:20px 15px;
            margin-top: 20px;
        }
        .balance_card .balance_left .value{
            font-family: PingFang SC, PingFang SC;
            font-weight: 400;
            font-size: 18px;
            color: #0F7A5A;
            line-height: 1;
            margin-bottom: 6px;
        }
        .balance_card .balance_left .label{
            font-family: Arial, Arial;
            font-weight: 400;
            font-size: 14px;
            color: #666666;
            line-height: 1;
        }
        .balance_card .balance_right .go_btn{
            height: 32px;
            background: linear-gradient( 101deg, #47CD6E 0%, #6FD022 53%, #15C8B3 100%);
            border-radius: 100px;
            line-height: 32px;
            text-align: center;
            font-family: PingFang SC, PingFang SC;
            font-weight: 400;
            font-size: 16px;
            color: #FFFFFF;
            display: inline-block;
            padding:0 15px;
        }
        .user_main{
            padding: 15px;
            position:unset;
            top: unset;
            z-index: 111;
            background: linear-gradient( 180deg, #F7FDF9 0%, rgba(248,255,248,0) 100%);
            border-radius: 20px 20px 0px 0px;
            margin-bottom: 80px;
            margin-top: 190px;
        }
        .item_card {
            background: #FFFFFF;
            border-radius: 8px;
            padding: 15px;
            margin: 15px;
        }
        .item_card .item {
           width: 50%;
        }
        .item_card .item .value {
            font-family: Arial, Arial;
            font-weight: 700;
            font-size: 16px;
            color: #428D53;
            text-align: center;

        }
        .item_card .item .label {
            font-family: Arial, Arial;
            font-weight: 400;
            font-size: 13px;
            color: #428D53;
            text-align: center;
        }
        .item_card .user_list {
            margin-top: 15px;
            background: #2B5CB9;
            border-radius: 16px 16px 16px 16px;
            border: 1px solid #3769C7;
        }
        .card_title{
            font-family: Arial, Arial;
            font-weight: 700;
            font-size: 16px;
            color: #2C2C2C;
            line-height: 18px;
            text-align: left;
            margin-bottom: 20px;
        }
        .user_main .user_list {
            margin: 0;
            margin-bottom: 15px;
            background: #FFFFFF;
            box-shadow: 0px 4px 10px 0px rgba(0,0,0,0.01);
            border-radius: 16px 16px 16px 16px;
            border: none;
        }
        .user_main .user_card{
            margin: 0 15px;
            padding: 15px 0;
            border-bottom: 1px solid #EEEEEE;
        }
        .user_main .user_card .item{
            display: flex;
            justify-content: space-between;

        }
        .user_main .user_card .item .title{
            display: inline-block;
            padding-left: 10px;
            font-family: Arial, Arial;
            font-weight: 700;
            font-size: 16px;
            color:#333333;
            line-height: 18px;
        }
        .user_main .user_card .item img{
            width: 32px;
            height: 32px;
        }
        .user_main .user_card .item .right_icon{
            color: #D6D6D6;
            line-height: 32px;
            font-weight: bold;
        }
        .logout{
            padding: 10px;
            background: #FFFFFF;
            box-shadow: 0px 4px 10px 0px rgba(0,0,0,0.01);
            border-radius: 10px 10px 10px 10px;
        }
        .logout a{
            font-family: Arial, Arial;
            font-weight: 700;
            font-size: 16px;
            color: #FF6F47;
            line-height: 30px;
        }
        .logout button{
            border: 0;
            background: transparent;
            cursor: pointer;
            font-family: Arial, Arial;
            font-weight: 700;
            font-size: 16px;
            color: #FF6F47;
            line-height: 30px;
            padding: 0;
        }
        .logout img{
            height: 24px;
            width: 24px;
        }
        .layui-progress-text {
            position: relative;
            top: 10px;
            line-height: 18px;
            font-size: 12px;
            color: #5f5f5f;
            width: 200px;
            display: block;
            font-weight: 700;
        }
        .common_card .value{
            font-family: Arial, Arial;font-weight: 700;font-size: 14px;color: #0F7A5A;line-height: 24px
        }
        .common_card .label{
            font-family: PingFang SC, PingFang SC;font-weight: 400;font-size: 13px;color: #888888;line-height: 20px
        }
    </style> 
 </head> 
 <body style="background-image: url(/public/site/img/user/bg.png);background-size: 100%;background-repeat: no-repeat"> 
  <div class="header" style="height: 290px"> 
   <div class="info_card flex_space" style="margin-top: 0"> 
    <div class="flex_left"> 
     <a href="/my-personal-details"><img src="/public/uploads/user/avatar.png" class="avatar"></a> 
     <div class="username"> 
      <a href="/my-personal-details" class="nickname"> {{user()->phone}} </a> 
      <p class="account">{{substr(auth()->user()->phone, 0, 3)}}******{{substr(strrev(auth()->user()->phone), 0, 2)}} ID:{{user()->ref_id}}</p> 
     </div> 
    </div> 
    <div style="border-radius: 50%;width: 40px;height: 40px;text-align: center;"> 
     <a href="/my-personal-details"> <img src="/public/site/img/user/notice.png" style="width: 30px;height: 30px;"> </a> 
    </div> 
   </div> 
   <div class="common_card" style="background: #FFFFFF;border-radius:8px;background-image: url(/public/site/img/user/bank_card_bg.png);background-size: 100% 90px;background-repeat: no-repeat;"> 
    <div class="flex_space" style="height: 90px"> 
     <a href="/add-bank"> 
      <div style="font-family: Arial, Arial;font-weight: 400;font-size: 16px;">
       No bank card
      </div> 
      <div style="font-family: Arial, Arial;font-weight: 400;font-size: 16px;color: #6A6A6A;">
       Please add bank card
      </div> </a> 
     <div style="padding: 5px"> 
      <img src="/public/site/img/user/bank_card.png" style="width: 43px;height: 43px"> 
     </div> 
    </div> 
    <div class="layui-row"> 
     <div class="layui-col-xs4"> 
      <div style="text-align: left"> 
       <p class="value">{{price(user()->balance)}}</p> 
       <p class="label">Balance</p> 
      </div> 
     </div> 
     <div class="layui-col-xs4"> 
      <div style="text-align: left"> 
       <p class="value">{{price(user()->balance)}}</p> 
       <p class="label">Recharge</p> 
      </div> 
     </div> 
     <div class="layui-col-xs4"> 
      <div style="text-align: left"> 
       <p class="value">{{price(user()->balance)}}</p> 
       <p class="label">Withdrawal</p> 
      </div> 
     </div> 
    </div> 
    <div class="layui-row" style="margin-top: 15px;"> 
     <div class="layui-col-xs4"> 
      <div style="text-align: left"> 
       <p class="value">{{price(\App\Models\Purchase::where('user_id', user()->id)->sum('amount'))}}</p> 
       <div class="label"> 
        <p class="label"> Total Buy </p> 
        <!--<p class="label">(frozen amount)</p>--> 
       </div> 
      </div> 
     </div> 
     <div class="layui-col-xs4"> 
      <div style="text-align: left"> 
       <p class="value">{{\App\Models\Purchase::where('user_id', user()->id)->count()}}</p> 
       <p class="label">My Orders</p> 
      </div> 
     </div> 
    </div> 
    <div class="layui-row layui-col-space15" style="margin-top: 15px;"> 
     <div class="layui-col-xs6"> 
      <a href="/user/recharge" class="layui-btn layui-btn-lg layui-btn-fluid layui-btn-radius" style="background: #F4D53D;"> Recharge </a> 
     </div> 
     <div class="layui-col-xs6"> 
      <a href="/withdraw" class="layui-btn layui-btn-lg layui-btn-fluid layui-btn-radius" style="background: #349B59;"> Withdrawal </a> 
     </div> 
    </div> 
   </div> 
   <div class="balance_card flex_space" style="margin-top: 5px;"> 
    <div class="my_vip">
     <img src="/public/site/img/vip/lv0.png" style="width: 30px;height: 30px;margin-right: 10px">
    </div> 
    <div class="layui-progress" lay-showpercent="true" lay-filter="demo-filter-progress" style="width: 90%;height: 10px;margin-top: 5px"> 
     <div class="layui-progress-bar" lay-percent="0 / 320.00" style="width: 0%; height: 10px; background: linear-gradient(102deg, rgb(36, 161, 150) 0%, rgb(39, 200, 93) 100%);"></div> 
    </div> 
    <div class="next_vip">
     <img src="/public/site/img/vip/lv1.png" style="width: 30px;height: 30px;margin-left: 10px;">
    </div>
   </div> 
  </div>
  <div class="user_main" style="background: linear-gradient( 180deg, #F7FDF9 0%, rgba(248,255,248,0) 100%);">
   <div class="card_title">
     Application service
   </div> 
   <div class="user_list"> 
    <!--        <div class="user_card">--> 
    <!--            <div class="item">--> 
    <!--                <a href="/recharge" style="width: 100%">--> 
    <!--                    <img src="/public/site/img/user/recharge.png" style="display: inline">--> 
    <!--                    <p class="title">Recharge</p>--> 
    <!--                </a>--> 
    <!--                <p class="right_icon"><i class="layui-icon layui-icon-right"></i></p>--> 
    <!--            </div>--> 
    <!--        </div>--> 
    <!--        <div class="user_card">--> 
    <!--            <div class="item">--> 
    <!--                <a href="/withdraw" style="width: 100%">--> 
    <!--                    <img src="/public/site/img/user/bank_card.png" style="display: inline">--> 
    <!--                    <p class="title">Withdrawal</p>--> 
    <!--                </a>--> 
    <!--                <p class="right_icon"><i class="layui-icon layui-icon-right"></i></p>--> 
    <!--            </div>--> 
    <!--        </div>--> 
    <div class="user_card"> 
     <div class="item"> 
      <a href="{{ route('products', ['tab' => 'mine']) }}" style="width: 100%"> <img src="/public/site/img/user/orders.png" style="display: inline"> <p class="title">Orders</p> </a>
      <p class="right_icon"><i class="layui-icon layui-icon-right"></i></p> 
     </div> 
    </div> 
    <div class="user_card"> 
     <div class="item"> 
      <a href="/my-team" style="width: 100%"> <img src="/public/site/img/user/team.png" style="display: inline"> <p class="title">Team</p> </a> 
      <p class="right_icon"><i class="layui-icon layui-icon-right"></i></p> 
     </div> 
    </div> 
    <!--<div class="user_card"> 
     <div class="item"> 
      <a href="/vip" style="width: 100%"> <img src="/public/site/img/user/vip.png" style="display: inline"> <p class="title">VIP</p> </a> 
      <p class="right_icon"><i class="layui-icon layui-icon-right"></i></p> 
     </div> 
    </div>-->
    <div class="user_card"> 
     <div class="item"> 
      <a href="/add-bank" style="width: 100%"> <img src="/public/site/img/user/bank_card.png" style="display: inline"> <p class="title">Bank Card</p> </a> 
      <p class="right_icon"><i class="layui-icon layui-icon-right"></i></p> 
     </div> 
    </div> 
    <div class="user_card"> 
     <div class="item"> 
      <a href="/history" style="width: 100%"> <img src="/public/site/img/user/bill.png" style="display: inline"> <p class="title">Bill</p> </a> 
      <p class="right_icon"><i class="layui-icon layui-icon-right"></i></p> 
     </div> 
    </div> 
    <div class="user_card"> 
     <div class="item"> 
      <a href="/about" style="width: 100%"> <img src="/public/site/img/user/about.png" style="display: inline"> <p class="title">About</p> </a> 
      <p class="right_icon"><i class="layui-icon layui-icon-right"></i></p> 
     </div> 
    </div> 
    <div class="user_card"> 
     <div class="item"> 
      <a href="/help" style="width: 100%"> <img src="/public/site/img/user/help.png" style="display: inline"> <p class="title">Help Center</p> </a> 
      <p class="right_icon"><i class="layui-icon layui-icon-right"></i></p> 
     </div> 
    </div> 
   </div> 
   <div class="user_list"> 
    <div class="user_card"> 
     <div class="item"> 
      <a href="/my-personal-details" style="width: 100%"> <img src="/public/site/img/user/info.png" style="display: inline"> <p class="title">Info</p> </a> 
      <p class="right_icon"><i class="layui-icon layui-icon-right"></i></p> 
     </div>
    </div> 
    <div class="user_card"> 
     <div class="item"> 
      <a href="/setting" style="width: 100%"> <img src="/public/site/img/user/trade_password.png" style="display: inline"> <p class="title">Trade Password</p> </a> 
      <p class="right_icon"><i class="layui-icon layui-icon-right"></i></p> 
     </div> 
    </div> 
    <div class="user_card"> 
     <div class="item"> 
      <a href="/change/password" style="width: 100%"> <img src="/public/site/img/user/password.png" style="display: inline"> <p class="title">Password</p> </a> 
      <p class="right_icon"><i class="layui-icon layui-icon-right"></i></p> 
     </div> 
    </div> 
    @php
     $linkedAdmin = \App\Models\Admin::where('email', auth()->user()->email)->first();
    @endphp
    @if($linkedAdmin && in_array($linkedAdmin->type ?? null, ['admin','super_admin'], true) && ($linkedAdmin->is_active ?? true))
    <div class="user_card">
     <div class="item">
      <a href="{{ route('admin.login') }}" style="width: 100%">
       <i class="layui-icon layui-icon-console" style="font-size: 22px;display: inline-block;width: 24px;color:#0F7A5A"></i>
       <p class="title">Espace administrateur</p>
      </a>
      <p class="right_icon"><i class="layui-icon layui-icon-right"></i></p>
     </div>
    </div>
    @endif
   </div> 
    <div class="logout" style="border-radius:20px;text-align: center;">
     <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button type="submit" style="line-height: 20px;font-size: 18px"><i class="layui-icon layui-icon-logout layui-font-18"></i> Déconnexion</button>
     </form>
    </div>
  </div>
  @include('app.layout.menu')
  <!--	底部内容-开始	  -
  <div class="footer_menu"> 
   <div class="content"> 
    <a href="/" class="item "> <img src="/public/site/img/footer/home.png"> <p>Home</p> </a> 
    <a href="/blog" class="item "> <img src="/public/site/img/footer/mboard.png"> <p>Blog</p> </a> 
    <a href="/notice" class="item "> <img src="/public/site/img/footer/notice.png"> <p>Notice</p> </a> 
    <a href="/my" class="item active"> <img src="/public/site/img/footer/account_active.png"> <p>Account</p> </a> 
   </div> 
  </div> 
  <!--	底部内容-结束	  --> 
  <!-- body 末尾处引入 layui --> 
  <script>
    layui.use(function(){
        var  $= layui.jquery;
        var  layer= layui.layer;
        var flow = layui.flow;
        // 渲染进度条组件
        element.render('progress', 'demo-filter-progress');
        $('#copy').click(function () {
            var copyText = document.getElementById("copyTxt");
            copyText.select(); // 选择对象
            document.execCommand("Copy");
            layer.msg('copy success');
        })
        $('#poster').click(function () {
            // var json_data =JSON.parse( "[{"alt":"Qrcode","pid":1,"src":"https:\/\/realjoinus.com\/public\/uploads\/poster\/h5\/poster_882125_1.jpg"}]");
            var json_data =[{"alt":"Qrcode","pid":1,"src":"https:\/\/realjoinus.com\/public\/uploads\/poster\/h5\/poster_882125_1.jpg"}];
            layer.photos({
                photos: {
                    "title": "Photos Demo",
                    "start": 0,
                    "data": json_data
                }
            });
        })
        $('.recharge').click(function () {
            layer.msg('Please contact customer service to recharge');
        })
    });
</script> 
 </body>
</html> 