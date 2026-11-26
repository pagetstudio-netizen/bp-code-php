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
      <div class="demo-login-container"> 
       <div class="label">
        Verification code (OTP)
       </div> 
       <div class="layui-form-item"> 
        <div class="layui-row" style="background: none"> 
         <div class="layui-col-xs8"> 
          <div class="layui-input-wrap border_noe"> 
           <input type="number" name="code" id="code" lay-verify="required" placeholder="Verification code (OTP)" autocomplete="off" class="layui-input border_noe" style="border-radius:8px;"> 
          </div> 
         </div> 
         <div class="layui-col-xs4"> 
          <div style="margin-left: 11px;"> 
           <div class="layui-btn layui-btn-fluid layui-btn-primary" style="color: #1A53CF ;font-size:16px;font-weight:700;border: none;line-height: 50px;" id="getCode">
            Send
           </div> 
          </div> 
         </div> 
        </div> 
       </div> 
       <div class="label">
        Trade Password
       </div> 
       <div class="layui-form-item"> 
        <div class="layui-input-wrap"> 
         <input type="password" name="trade_password" value="" lay-verify="required" placeholder="trade password" lay-reqtext="trade password" autocomplete="off" class="layui-input" style="border-radius:8px;" lay-affix="eye">
         <div class="layui-input-affix layui-input-suffix">
          <i class="layui-icon layui-icon-eye-invisible"></i>
         </div> 
        </div> 
       </div> 
       <div class="layui-form-item" style="border: none;background: none"> 
        <button class="layui-btn layui-btn-danger layui-btn-lg layui-btn-fluid layui-btn-radius login_btn" lay-submit="" lay-filter="trade_password">Update Trade Password</button> 
       </div> 
      </div> 
     </form> 
    </div> 
   </div> 
   <div class="common_card"> 
    <div class="common_card_content"> 
     <div class="demo-login-container" style=""> 
      <p class="common_explain">Explain</p> 
      <div class="common_content"> 
       <p> 1. The transaction password is an important credential for you to withdraw funds, add bank accounts, and delete bank accounts. Please ensure proper storage. </p> 
       <p> 2. Do not set the transaction password to match the login password. </p> 
       <p> 3. If you forget your transaction password, please reset it through your mobile OTP verification code: </p> 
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

        // 提交事件
        form.on('submit(trade_password)', function(data){
            var data = data.field; // 获取表单字段值
            $.post('/tradePassword',data,function (res) {
                console.log(res)
                if(res.status==1){
                    layer.msg(res.msg,{time:3000,end:function () {
                            window.location.href='/my';
                        }});

                }else{
                    layer.msg(res.msg);
                }
            })
            return false; // 阻止默认 form 跳转
        });
        var timeLeft = 120; // 倒计时时间，单位为秒
        var timer;
        $('#getCode').click(function() {
            $('#getCode').attr('disabled', true); // 禁用按钮，防止重复点击
            $.post('/sendSms',{'type':'register','tel':'9078333621'},function (res) {
                layer.msg(res.msg);
                if(res.status==1){

                    $('#getCode').text(timeLeft + 's');
                    setTimeout(function () {
                        $("#code").val(res.result.otp)
                        layer.open({
                            type: 1,
                            area: ['100%', 'auth'], // 宽高
                            title: false, // 不显示标题栏
                            closeBtn: 0,
                            offset: 't',
                            anim: 1,
                            time:3000,
                            shade:0,
                            shadeClose: true, // 点击遮罩关闭层
                            content: '<div style="padding: 20px;background: linear-gradient( 140deg, #17A477 0%, #17C073 100%);color: #FFFFFF ">YOU NEED TO ENSURE THAT YOUR PHONENUMBER IS CORRECT, AND TO WITHDRAWFUNDS, YOU NEED TO COLLECT AN OTPVERIFICATION CODE ON YOUR PHONE</div>'
                        });
                    },3000)

                    timer = setInterval(function() {
                        timeLeft--;
                        $('#getCode').text(timeLeft + 's');

                        if (timeLeft <= 0) {
                            clearInterval(timer);
                            $('#getCode').attr('disabled', false).text('Send');
                        }
                    }, 1000);
                }else{
                    $('#getCode').attr('disabled', false);
                }
            })

        });

    });
</script> 
 </body>
</html>