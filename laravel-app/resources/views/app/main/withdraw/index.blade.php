<html>
  <head> 
    <meta charset="utf-8"> 
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1"> 
    <title>withdraw</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/layui/2.5.7/css/layui.min.css">
    <link rel="stylesheet" href="/public/site/layui/css/layui.css"> 
    <link rel="stylesheet" href="/public/site/css/common.css"> 
    <style>
      .layui-layer-page {
          background-color: #FFFFFf;
      }
      .layui-input{background: none}
      .header{
          border: none;
          background: none;
          background-image: url("/public/site/img/user/bill_bg.png");
          background-size: 100% 180px;
          background-repeat: no-repeat;
          height:180px;
          margin-bottom: 0px;
          padding-bottom: 0px;
      }
      .layui-collapse{ border: 5px solid #27C85D;border-radius: 15px;}
      .layui-colla-item{background-color:#27C85D; }
      .layui-colla-title{
          background-color: #27C85D;
          font-family: Arial, Arial;
          font-weight: 700;
          font-size: 16px;
          color: #ffffff;
      }
      .layui-colla-title .success{color: #2BE26C;}
      .layui-colla-title .progress{color: #ffffff;}
      .layui-colla-title .returned{color: #FFA559;}
      .layui-colla-content,.layui-colla-item {
          border-top: 1px solid #16b777;
          background: #16baaa;
      }
      .layui-colla-item .label {
          color: #FFFFFF;
      }
      .layui-colla-item .value {
          font-weight: 700;
          font-size: 16px;
          color: #ffffff;
          padding-left: 10px;
      }
    </style> 
  </head> 
  <body class="common_body"> 
    @php
      $withdrawalRules = $withdrawalRules ?? [
        'start_time' => '11:00',
        'end_time' => '17:00',
        'daily_limit' => 1,
        'minimum_fcfa' => 0,
        'maximum_fcfa' => 0,
        'fee_percent' => 0,
        'timezone_label' => 'heure locale',
      ];
      $formatWithdrawalTime = fn ($time) => str_replace(':', 'h', $time);
      $feeLabel = rtrim(rtrim(number_format((float) $withdrawalRules['fee_percent'], 2, ',', ' '), '0'), ',');
    @endphp
    <div class="common_header common_header_order" style=" "> 
      <a href="javascript:history.back(-1)" class="back position"> 
        <p class="btn"><i class="layui-icon layui-icon-left layui-font-20"></i></p> withdraw 
      </a> 
    </div> 
    <div style="position:relative;top: -80px;margin: 15px"> 
      <div class="common_card"> 
        <div class="common_card_content" style="background: #FFFFFF;"> 
          <p class="value" style="font-family: Arial, Arial;font-weight: 700;font-size: 18px;color: #0F7A5A;line-height: 21px;">{{price(\auth()->user()->balance)}}</p>
          <p class="label" style="font-family: Arial, Arial;font-weight: 400;font-size: 14px;color: #888888;line-height: 21px;">Solde disponible</p>
        </div> 
      </div> 
      <div class="common_card position"> 
        <div class="common_card_content" style="background: #FFFFFF;"> 
          @if($withdrawalsBlocked ?? false)
            <div role="alert" style="margin:15px;padding:14px;border-radius:8px;background:#fff2e5;color:#7a3d00">
              @if($withdrawalInviteBlocked ?? false)
                Invitez un membre direct qui investit dans un produit avant de demander un retrait.
              @else
                Les retraits de ce compte sont temporairement suspendus.
              @endif
              @if(!empty($withdrawalBlockReason))<br><small>Motif : {{ $withdrawalBlockReason }}</small>@endif
            </div>
          @endif
          <form class="layui-form" lay-filter="withdrawForm" method="post" action="{{route('user.withdraw.request')}}"> 
            @csrf
            <div class="demo-login-container"> 
              <div class="layui-form-item"> 
                <div class="layui-input-wrap"> 
                  <input style="background: none" type="number" name="amount" id="withdrawal_amount" min="{{ $withdrawalRules['minimum_fcfa'] }}" @if($withdrawalRules['maximum_fcfa'] > 0) max="{{ $withdrawalRules['maximum_fcfa'] }}" @endif value="" lay-verify="required" placeholder="Saisissez le montant en FCFA" autocomplete="off" class="layui-input" @disabled($withdrawalsBlocked ?? false)>
                </div> 
              </div> 
             <!-- <div class="layui-form-item"> 
                <div class="layui-input-wrap"> 
                  <select name="user_bank_id" class="layui-input" style="background: none" lay-filter="bank_card"> 
                    <option value="">Choose a bank card</option> 
                  </select> 
                  <div class="layui-unselect layui-form-select">
                    <div class="layui-select-title">
                      <input type="text" placeholder="Choose a bank card" value="" readonly class="layui-input layui-unselect">
                      <i class="layui-edge"></i>
                    </div>
                    <!--<dl class="layui-anim layui-anim-upbit">
                      <dd lay-value="{{\auth()->user()->gateway_address}}" class="layui-select-tips">
                        Choose a bank card
                      </dd>
                    </dl>
                  </div> 
                </div>
              </div>-->
              <div class="layui-form-item" style="margin-top: 30px"> 
                <button class="layui-btn layui-btn-lg layui-btn-fluid layui-btn-radius" id="withdraw" style="background: linear-gradient( 102deg, #27C85D 0%, #16baaa 100%);border: none;color: #FFFFFF!important;" lay-submit="" lay-filter="withdraw" @disabled($withdrawalsBlocked ?? false)>Apply Withdrawal</button>
              </div> 
              <div class="layui-form-item" style="margin-top: 30px"> 
                <a href="{{ route('withdraw.history') }}" class="layui-btn layui-btn-primary layui-btn-lg layui-btn-fluid layui-btn-radius" style="">Historique des retraits</a>
              </div> 
            </div> 
          </form> 
        </div> 
      </div> 
      <div class="common_card position"> 
        <div class="common_card_content"> 
          <div class="demo-login-container" style=""> 
            <p class="common_explain">Règles de retrait</p>
            <div class="common_content"> 
              <p>Retraits disponibles de {{ $formatWithdrawalTime($withdrawalRules['start_time']) }} à {{ $formatWithdrawalTime($withdrawalRules['end_time']) }} ({{ $withdrawalRules['timezone_label'] }}).</p>
              <p>{{ $withdrawalRules['daily_limit'] }} retrait{{ $withdrawalRules['daily_limit'] > 1 ? 's' : '' }} maximum par jour.</p>
              <p>Montant minimum : {{ number_format($withdrawalRules['minimum_fcfa'], 0, ',', ' ') }} FCFA.</p>
              <p>Un produit actif est requis pour effectuer un retrait. Un produit acheté ou offert par l’administrateur est accepté.</p>
              @if($withdrawalRules['maximum_fcfa'] > 0)
                <p>Montant maximum : {{ number_format($withdrawalRules['maximum_fcfa'], 0, ',', ' ') }} FCFA.</p>
              @endif
              <p>Frais de retrait : {{ $feeLabel }} %.</p>
            </div> 
          </div> 
        </div> 
      </div> 
    </div> 
    <a href="/help" id="service"> 
      <img src="/public/site/img/common/service.png" style="width: 40px;height: 40px"> 
    </a>
  </div>
  @include('alert-message')
  <div class="layui-layer-move"></div>
  <img style="position: fixed;
    display: none;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 100%;" src="{{asset('public/loading.gif')}}" class="loading" alt="">
  <script>
    function submitWithdraw(){
      document.querySelector('.loading').style.display = 'block';
      document.querySelector('form').submit();
    }
  </script>
</body> 
</html>