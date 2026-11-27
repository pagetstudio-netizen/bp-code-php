<html>
 <head> 
  <meta charset="utf-8"> 
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1"> 
  <title>Update Trade Password</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/layui/2.5.7/css/layui.min.css">
  <link rel="stylesheet" href="/public/site/layui/css/layui.css"> 
  <link rel="stylesheet" href="/public/site/css/common.css"> 
  <style>
        .layui-panel-window{background:#ffffff!important;border-top: none }
        .login_btn{
            background: linear-gradient( 102deg, #27C85D 0%, #24A196 100%);
            box-shadow: 0px 4px 10px 0px rgba(36,165,144,0.3);
            font-family: Arial, Arial;
            font-weight: 700;
            font-size: 18px;
            color: #FFFFFF;
            margin-top: 10px;
        }
         .layui-form-item{
            border-radius: 8px;
            border: 1px solid #CFD0D9;
            margin-bottom: 20px;
            height: 50px;background: #FFFFFf;

        }
         .layui-form-label{
            width: 80px;
            padding-top: 14px;
            border: none;
            background: none;
            border-right: 1px solid #CFD0D9;
            height: 30px;
            font-weight: 400;
            font-size: 18px;
            color: #2A415C;

        }
         .layui-input-block{
            margin-left: 80px;
            height: 50px;
            line-height: 50px;
        }
         .layui-input-wrap{
            border-radius:8px;
        }
         .layui-input-wrap .layui-input,.layui-input-affix {
            font-family: Arial, Arial;
            font-weight: 400;
            font-size: 16px;
            color: #2A415C !important;
        }
         .layui-input-wrap .layui-input,.layui-input-affix {
            height: 50px !important;
            line-height: 50px !important;
        }
        .label{
            font-family: Arial, Arial;
            font-weight: 400;
            font-size: 16px;
            color: #888888;
            line-height: 18px;
            margin-bottom: 5px;
        }
        .common_card .common_card_content {
            background: #ffffff;
            border-radius: 16px 16px 16px 16px;
            padding: 0px;
        }
        .common_explain{
            border-left: 4px solid #FC9137;padding-left: 10px;
            font-family: Arial, Arial;
            font-weight: 700;
            font-size: 18px;
            color: #268649;
            line-height: 21px;
        }
        .common_content{
            margin-top: 15px;
            font-family: Arial, Arial;
            font-weight: 400;
            font-size: 14px;
            color: #6F6F6F;
            line-height: 22px;
        }
        .common_content p{
            margin-bottom: 15px;
        }
    </style> 
 </head> 
 <body class="common_body"> 
  <div class="common_header common_header_order" style="height: 150px"> 
   <a href="javascript:history.back(-1)" class="back position"> <p class="btn"><i class="layui-icon layui-icon-left layui-font-20"></i></p> Update Trade Password </a> 
  </div> 
  <div class="position" style="margin: 15px;top: -80px"> 
   <div class="common_card"> 
    <div class="common_card_content"> 
      <form class="layui-form"> 
       @csrf
      <div class="demo-login-container"> 
        <div class="label">Mot de passe du compte</div>
        <div class="layui-form-item">
         <div class="layui-input-wrap">
          <input type="password" name="account_password" lay-verify="required" placeholder="Confirmez votre mot de passe du compte" autocomplete="current-password" class="layui-input" style="border-radius:8px;">
         </div>
        </div>
       <div class="label">
         Mot de passe de transaction
       </div> 
       <div class="layui-form-item"> 
        <div class="layui-input-wrap"> 
          <input type="password" name="trade_password" value="" minlength="12" lay-verify="required" placeholder="Au moins 12 caractères" lay-reqtext="Mot de passe de transaction" autocomplete="new-password" class="layui-input" style="border-radius:8px;" lay-affix="eye">
         <div class="layui-input-affix layui-input-suffix">
          <i class="layui-icon layui-icon-eye-invisible"></i>
         </div> 
        </div> 
       </div> 
       <div class="layui-form-item" style="border: none;background: none"> 
         <button class="layui-btn layui-btn-danger layui-btn-lg layui-btn-fluid layui-btn-radius login_btn" lay-submit="" lay-filter="trade_password">Mettre à jour</button> 
       </div> 
      </div> 
     </form> 
    </div> 
   </div> 
   <div class="common_card"> 
    <div class="common_card_content"> 
     <div class="demo-login-container" style=""> 
       <p class="common_explain">Informations</p> 
      <div class="common_content"> 
        <p> 1. Le mot de passe de transaction est requis pour enregistrer un moyen de retrait et demander un retrait. </p> 
        <p> 2. Choisissez un mot de passe différent de celui de votre compte. </p> 
        <p> 3. Pour le modifier, confirmez votre mot de passe de compte ci-dessus. </p> 
      </div> 
     </div> 
    </div> 
   </div> 
  </div> 
  <a href="/help" id="service"> <img src="/public/site/img/common/service.png" style="width: 40px;height: 40px"> </a> 
  <!-- body 末尾处引入 layui --> 
  <script>
    layui.use(function(){
        var $ = layui.jquery;
        var layer = layui.layer;
        var form = layui.form;
        var laydate = layui.laydate;
        var slider = layui.slider;
        var element = layui.element;

        form.on('submit(trade_password)', function(data){
            $.ajax({
                url: '{{route('user.trade-password.update')}}',
                type: 'POST',
                data: data.field,
                headers: {'Accept': 'application/json'},
                success: function(response) {
                    layer.msg(response.msg || 'Mot de passe de transaction mis à jour.');
                    document.querySelector('input[name="account_password"]').value = '';
                    document.querySelector('input[name="trade_password"]').value = '';
                },
                error: function(xhr) {
                    layer.msg(xhr.responseJSON && xhr.responseJSON.msg
                        ? xhr.responseJSON.msg
                        : 'La mise à jour a échoué.');
                }
            });
            return false;
        });

    });
</script> 
 </body>
</html>