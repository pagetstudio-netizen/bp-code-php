<html>
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>Tasks</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/layui/2.5.7/css/layui.min.css"
    <link rel="stylesheet" href="/public/site/layui/css/layui.css">
    <link rel="stylesheet" href="/public/site/css/common.css">
    <style>
      .invite_btn {
        width: 47%;
        height: 40px;
        text-align: center;
        line-height: 40px;
        background: #396ED1;
        border-radius: 100px 100px 100px 100px;
        cursor: pointer;
      }
      .copy_link_btn {
        font-family: Arial, Arial;
        font-weight: 700;
        font-size: 14px;
        color: #FFFFFF;
      }
      .qr_code_btn {
        font-family: Arial, Arial;
        font-weight: 700;
        font-size: 14px;
        color: #FFFFFF;
        background: #29BE71;
      }
      .label {
        font-family: Arial, Arial;
        font-weight: 400;
        font-size: 14px;
        color: #95FCBE;
        line-height: 22px;
      }
      .value {
        font-family: Arial, Arial;
        font-weight: 700;
        font-size: 24px;
        color: #FFFB00;
        line-height: 28px;
      }
      .common_card .title {
        padding-left: 10px;
        font-family: Arial, Arial;
        font-weight: 700;
        font-size: 18px;
        color: #0F7A5A;
        height: 30px;
        line-height: 30px;
        display: flex;
        justify-content: space-between;
      }
      .reward_card {
        height: auto;
        background-image: url("/public/site/img/tasks/bg.png?t=222");
        background-size: 100%;
        background-repeat: no-repeat;
        border-radius: 15px;
        padding-top: 40px;
      }
      .reward_icon {
        height: 30px;
        width: 30px;
      }
      .reward_card .title {
        padding-left: 15px;
        font-family: Arial, Arial;
        font-weight: 400;
        font-size: 18px;
        color: #333333;
      }
      .reward_card .label {
        font-family: Arial, Arial;
        font-weight: 400;
        font-size: 14px;
        color: #333333;
        line-height: 16px;
      }
      .reward_card .value {
        font-family: Arial, Arial;
        font-weight: 400;
        font-size: 16px;
        color: #333333;
        line-height: 18px;
      }
      .reward_card .content {
        margin-bottom: 15px;
        margin-top: unset;
        width: 100%;
      }
      .reward_text {
        margin-top: 10px;
        font-family: Arial, Arial;
        font-weight: 400;
        font-size: 14px;
        color: #666666;
        line-height: 24px;
      }
      .link {
        padding-left: 10px;
        margin-bottom: 10px;
      }
    </style>
  </head>
  <body class="common_body">
    <div class="common_header common_header_order" style="height: 150px;">
      <a href="javascript:history.back(-1)" class="back position">
        <p class="btn"><i class="layui-icon layui-icon-left layui-font-20"></i></p> Tasks
      </a>
      <a href="//t.me/MB_TECH_A1" style="position: absolute; top: 15px; right: 15px; height: 36px; width: 36px; background: #20C57A; border-radius: 12px 12px 12px 12px; border: 1px solid #7DD8A2;">
        <img src="/public/site/img/common/service.png" style="height:22px;width: 22px;padding-top: 8px;padding-left: 8px">
      </a>
      <div style="padding: 10px 20px;">
        <p class="label">Total Commission Rate</p>
        <p class="value" style="margin-top: 10px">36%</p>
      </div>
    </div>
    <div style="padding: 15px; margin-bottom: 20px; position: relative; top: -80px">
      <div class="common_card" style="margin-bottom: 0px">
        <div class="flex_left">
          <img class="reward_icon" src="/public/site/img/tasks/reward_icon.png">
          <div class="title">
            Reward Description
          </div>
        </div>
        <p class="reward_text"> Every time you purchase a product or invite a valid member, you will get an additional chance to win a prize!
        </p>
      </div>
      <div class="common_card" style=" margin-top:20px;background: #FFFFFF;border-radius: 16px;">
        <div class="title">
          <p>Invite Link</p>
        </div>
        <p class="link">{{url('register').'?shareCode='.auth()->user()->ref_id}}</p>
        <div class="flex_space">
          <p class="invite_btn copy_link_btn" onclick="copyLink('{{url('register').'?shareCode='.auth()->user()->ref_id}}')">Copy invitation link</p>
          <p class="invite_btn qr_code_btn" id="poster">Invitation QR code</p>
        </div>
      </div>

 
@include('app.layout.menu')
  <script>
    function copyLink(text)
    {
        const body = document.body;
        const input = document.createElement("input");
        body.append(input);
        input.style.opacity = 0;
        input.value = text.replaceAll(' ', '');
        input.select();
        input.setSelectionRange(0, input.value.length);
        document.execCommand("Copy");
        input.blur();
        input.remove();

        loading()
        setTimeout(function (){
            loadingOff()
            msg('Successful')
            setTimeout(function (){
                msgOff()
            }, 1000)
        }, 500)
    }
  </script>
  </body>
</html>