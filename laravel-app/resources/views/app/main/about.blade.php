<html>
 <head> 
  <meta charset="utf-8"> 
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1"> 
  <title>About Us_First</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/layui/2.5.7/css/layui.min.css">
  <link rel="stylesheet" href="/public/site/layui/css/layui.css"> 
  <link rel="stylesheet" href="/public/site/css/common.css"> 
  <style>
        p{font-family: PingFang SC, PingFang SC;font-weight: 400;font-size: 14px;color: #666666;line-height: 24px;}
       .about_img{
           width: 100%;margin-top: 10p
       }
       .about_title{
           font-family: Helvetica, Helvetica;font-weight: 700;font-size: 24px;color: #3D3D3D;line-height: 28px;
       }
        .about_sub_title{
            font-family: Arial, Arial;
            font-weight: 700;
            font-size: 16px;
            color: #3D3D3D;
            line-height: 28px;
            text-align: left;
            margin: 10px 0;
        }
        .about_text{
            font-family: Arial, Arial;
            font-weight: 400;
            font-size: 14px;
            color: #3D3D3D;
            line-height: 28px;
            text-align: left;
       }
        .common_card{
            padding: 15px;
        }
    </style> 
 </head> 
 <body class="common_body" style="background-image: url(/public/site/img/about/a1.jpg);background-size: 100%;background-repeat: no-repeat"> 
  <div class="common_header" style="background: none"> 
   <a href="javascript:history.back(-1)" class="back position" style="color: #FFFFFF"> <p class="btn" style="background: rgba(255,255,255,0.2);border-radius: 12px 12px 12px 12px;border: 1px solid rgba(255,255,255,0.2);color: #ffffff"><i class="layui-icon layui-icon-left layui-font-20"></i></p> About Us </a> 
  </div> 
  <div class="common_card position" style="margin: 15px;margin-top: 50px;"> 
   <div class="common_card_content" style="background: #FFFFFF;"> 
    <p class="about_title">Who We Are</p> 
    <p class="about_sub_title">Our purpose</p> 
    <img src="/public/site/img/about/a2.jpg" class="about_img"> 
    <div class="about_text">
      Our purpose is reimagining energy for people and our planet. We want to help the world reach net zero and improve people’s lives. 
    </div> 
    <div class="about_text">
      We will aim to dramatically reduce carbon in our operations and in our production, and grow new low carbon businesses, products and services. 
    </div> 
    <div class="about_text">
      We will advocate for fundamental and rapid progress towards Paris and strive to be a leader in transparency. 
    </div> 
    <img src="/public/site/img/about/a3.jpg" class="about_img"> 
    <div class="about_text">
      We know we don’t have all the answers and will listen and work with others. 
    </div> 
    <div class="about_text">
      We want to be an energy company with purpose; one that is trusted by society, valued by shareholders and motivating for everyone who works at bp. 
    </div> 
    <div class="about_text">
      We believe we have the experience and expertise, the relationships and the reach, the skill and the will, to do this. 
    </div> 
   </div> 
  </div> 
  <div class="common_card position" style="margin: 15px;"> 
   <div class="common_card_content" style="background: #FFFFFF;"> 
    <p class="about_title">Our strategy</p> 
    <img src="/public/site/img/about/s1.png" class="about_img"> 
    <div class="about_text">
      We are transforming from an international oil company to an integrated energy company. Our strategy is focused on three key areas of activity, which include our five transition growth engines. Our sustainability frame and the power of integration underpins and connects it all.
    </div> 
    <div class="about_text">
      a Bioenergy includes customer-facing and midstream biofuels activities that form part of convenience and mobility. 
    </div> 
    <div class="about_text">
      Since we set out our strategy in 2020, our track record of delivery has given us increased confidence as we invest in bp's transition and the energy transition. 
    </div> 
    <img src="/public/site/img/about/s2.jpg" class="about_img"> 
    <div class="about_sub_title">
      Resilient hydrocarbons
    </div> 
    <img src="/public/site/img/about/s3.jpg" class="about_img"> 
    <div class="about_sub_title">
      Convenience and mobility
    </div> 
    <img src="/public/site/img/about/s4.jpg" class="about_img"> 
    <div class="about_sub_title">
      Low carbon energy
    </div> 
   </div> 
  </div> 
  <div class="common_card position" style="margin: 15px;"> 
   <div class="common_card_content" style="background: #FFFFFF;"> 
    <p class="about_title">What makes us different</p> 
    <div class="about_text">
      We believe we have the scale and expertise to navigate complex markets and manage increasingly integrated energy systems. 
    </div> 
    <img src="/public/site/img/about/s5.jpg" class="about_img"> 
    <div class="about_text">
      Integrating energy systems – harnessing our collective capabilities as the energy system transitions, helping more customers get the energy they want and creating value for our shareholders. 
    </div> 
    <img src="/public/site/img/about/s6.jpg" class="about_img"> 
    <div class="about_text">
      Partnering with countries, cities and industries – by leveraging relationships and building new partnerships we aim to provide integrated energy and mobility solutions to help cities and industries reduce carbon emissions while creating exciting business opportunities. 
    </div> 
    <img src="/public/site/img/about/s7.jpg" class="about_img"> 
    <div class="about_text">
      Driving digital innovation – we innovate with a strong focus on digital to drive operational efficiencies, empower our workforce and engage better with our customers. This includes building new businesses through bp ventures and Launchpad. 
    </div> 
   </div> 
  </div> 
  <!--	底部内容-开始	  --> 
  <a href="https://t.me/JayDinTech" id="service"> <img src="/public/site/img/common/service.png" style="width: 40px;height: 40px"> </a> 
  <!--	底部内容-结束	  --> 
  <!-- body 末尾处引入 layui --> 
  <script src="{{ asset('public') }}/public/site/layui/layui.js"></script>
  <script>
    layui.use(function(){
        var  $= layui.jquery;
        var  layer= layui.layer;

        $('.product_type').click(function () {
            var type = $(this).attr('data-type')
            $('.product_type').removeClass('active');
            $(this).addClass('active')
            $('.product_list').removeClass('layui-hide')
            $('.product_list').removeClass('layui-show')
            $('.product_list').addClass('layui-hide')
            $('.product_type_'+type).removeClass('layui-hide').addClass('layui-show')
        })

    });
</script> 
 </body>
</html>