<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>Team</title>
    <link rel="stylesheet" href="{{asset('public')}}/public/site/layui/css/layui.css">
    <link rel="stylesheet" href="{{asset('public')}}/public/site/css/swiper-bundle.min.css">
    <link rel="stylesheet" href="{{asset('public')}}/public/site/css/common.css">
    <link rel="stylesheet" href="{{asset('public')}}/public/web/css/common.css">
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
            background-image: url("{{asset('public')}}/public/site/img/tasks/bg.png?t=222");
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

        .swiper {
            /*padding: 15px;*/
        }

        .swiper-container {
            width: 100%;
            height: 186px;
            margin: 10px auto;
        }

        .swiper-slide {
            width: 160px;
            height: 170px;
            background: linear-gradient(180deg, #E6FFEF 0%, #FFFFFF 100%);
            border-radius: 12px 12px 12px 12px;
            padding: 10px;
            margin: auto;
        }

        .team_title {
            font-family: Arial, Arial;
            font-weight: 400;
            font-size: 14px;
            color: #248947;
            margin-top: 5px;
        }

        .team_invite {
            height: 32px;
            background: #FFFFFF;
            box-shadow: 0px 4px 10px 0px rgba(53, 155, 90, 0.1);
            border-radius: 10px 10px 10px 10px;
            margin-top: 10px;
            line-height: 32px;
            font-family: Arial, Arial;
            font-weight: 400;
            font-size: 13px;
            color: #369758;
        }

        .team_invite img {
            height: 20px;
            width: 20px;
            margin: 0 10px
        }

        .team_btn {
            display: inline-block;
            width: 100%;
            height: 32px;
            line-height: 32px;
            background: #359B5A;
            box-shadow: 0px 4px 10px 0px rgba(53, 155, 90, 0.1);
            border-radius: 10px 10px 10px 10px;
            font-family: Arial, Arial;
            font-weight: 400;
            font-size: 18px;
            color: #FFFFFF;
            text-align: center;
            margin-top: 10px;
        }

        .team_value {
            font-family: Arial, Arial;
            font-weight: 400;
            font-size: 18px;
            color: #369758;
            margin-top: 10px;
        }

        .team_label {
            font-family: Arial, Arial;
            font-weight: 400;
            font-size: 14px;
            color: #248947;
            margin-top: 10px;
        }
        .invite_btn {
            width: 49%;
            height: 40px;
            text-align: center;
            line-height: 40px;
            background: #396ED1;
            border-radius: 0;
            cursor: pointer;
        }
        .swiper-container {
            width: 100%;
            height: 250px;
            margin: 10px auto;
        }
        .swiper-slide {
            width: 160px;
            height: 204px;
            background: linear-gradient(180deg, #E6FFEF 0%, #FFFFFF 100%);
            border-radius: 12px 12px 12px 12px;
            padding: 10px;
            margin: auto;
        }
        .common_body {
            background: #e7e7e7 !important;
        }
        .swiper-container {
            width: 100%;
            height: 100%;
            margin: 10px auto;
        }
        .swiper-wrapper {
            display: unset;
        }
        .swiper-slide {
            width: 90%;
            height: 204px;
            padding: 10px;
            margin: 10px auto;
        }
        .team_btn {
            background: #01539f;
        }
        .top {
            background: #01539f;
        }
    </style>
</head>
<body class="common_body" style="margin-top: 0">
<div class="common_header" style="background: none;padding-top: 50px">
    <div style="padding: 10px 20px;margin-top: 0px;">
        <p class="label" style="color: #000000;">Product buy commission</p>
        <p class="value" style="color: #000000;margin-top: 10px">%</p>
    </div>
    <div style="padding: 10px 20px;margin-top: 0px;">
        <p class="label" style="color: #000000;">Interest commission</p>
        <p class="value" style="color: #000000;margin-top: 10px">%</p>
    </div>
</div>


<div style=" margin-bottom: 0px !important; ">
    <div class="common_card" style="margin: 15px;">
        <div class="flex_space">
            <div>

                <p class="value" style="margin-bottom: 10px;color: #0F7A5A;text-align: center ">{{$team_size}}</p>
                <p class="label" style="color: #000000 !important;">Total Member of team</p>
            </div>
            <div>
                <p class="value" style="margin-bottom: 10px;color: #0F7A5A;text-align: center ">{{$first_level_users->where('investor', 1)->count() + $second_level_users->where('investor', 1)->count() + $third_level_users->where('investor', 1)->count()}}</p>
                <p class="label" style="color: #666666">Total valid member of team</p>
            </div>
        </div>
        <div class="flex_space" style="margin-top: 15px">
            <p class="invite_btn copy_link_btn" onclick="copyLink('{{url('account/macker').'?inviteCode='.auth()->user()->ref_id}}')">Copy invitation link</p>
            <p class="invite_btn qr_code_btn" onclick="copyLink('{{('').''.auth()->user()->ref_id}}')">Copy invitation code</p>
        </div>
    </div>

    <div class="swiper" style="margin-bottom: 0px">
        <div class="swiper-container mySwiper swiper-initialized swiper-horizontal swiper-free-mode swiper-backface-hidden">
            <div class="swiper-wrapper" id="swiper-wrapper-106d9abf28a8b5924" aria-live="polite"
                 style="transition-duration: 0ms; transition-delay: 0ms; transform: translate3d(-83px, 0px, 0px);">
                <div class="swiper-slide swiper-slide-prev" role="group" aria-label="1 / 3" style="margin-right: 10px;">
                    <div class="team_title"> LEVEL-01</div>
                    <div class="team_invite">
                        <script type="text/javascript"
                                src="https://ajax.cloudflare.com/cdn-cgi/scripts/04b3eb47/cloudflare-static/mirage2.min.js"></script>
                        <img data-cfsrc="{{asset('public')}}/public/site/img/team/team.png"
                             src="{{asset('public')}}/public/site/img/team/team.png">Valid {{$first_level_users->where('investor', 1)->count()}} / {{$first_level_users->count()}}
                    </div>
                    <p class="team_value"></p>
                    <p class="team_label">Commission</p>
                    <p class="team_value" style="font-size: 14px;">Deposit:（{{price($lv1Recharge)}}）</p>
                    <div style="margin: auto;text-align: center">
                        <a href="#" class="team_btn">Team Members</a>
                    </div>

                </div>
                <div class="swiper-slide swiper-slide-active" role="group" aria-label="2 / 3"
                     style="margin-right: 10px;">
                    <div class="team_title"> LEVEL-02</div>
                    <div class="team_invite"><img data-cfsrc="{{asset('public')}}/public/site/img/team/team.png"
                                                  src="{{asset('public')}}/public/site/img/team/team.png">Valid
                        {{$second_level_users->where('investor', 1)->count()}} / {{$second_level_users->count()}}
                    </div>
                    <p class="team_value">vv</p>
                    <p class="team_label">Commission</p>
                    <p class="team_value" style="font-size: 14px;">Deposit:（{{price($lv2Recharge)}}）</p>
                    <a href="#" class="team_btn">Team Members</a>
                </div>
                <div class="swiper-slide swiper-slide-next" role="group" aria-label="3 / 3" style="margin-right: 10px;">
                    <div class="team_title"> LEVEL-03</div>
                    <div class="team_invite"><img data-cfsrc="{{asset('public')}}/public/site/img/team/team.png"
                                                  src="{{asset('public')}}/public/site/img/team/team.png">Valid
                        {{$third_level_users->where('investor', 1)->count()}} / {{$third_level_users->count()}}
                    </div>
                    <p class="team_value"></p>
                    <p class="team_label">Commissio</p>

                    <p class="team_value" style="font-size: 14px;">Deposit:（{{price($lv3Recharge)}}）</p>
                    <a href="#" class="team_btn">Team Members</a></div>
            </div>
            <span class="swiper-notification" aria-live="assertive" aria-atomic="true"></span></div>
    </div>
</div>


<textarea style="height: 1px;opacity: 0" name="copyTxt" id="copyTxt" readonly="">http://www.relianceinlndia.com/?invitation_code=1BE21</textarea>


<!--	底部内容-开始	  -->
@include('app.layout.menu')

<script src="{{asset('public')}}/public/site/layui/layui.js"></script>
<!--	底部内容-开始	  -->
<div class="top">

    <div class="content flex_space">
        <div class="flex_left" style="color: #FFF5EF">
            My Team Information
        </div>
        <div>
            <div class="dropdown-base" style="border: none;margin-right: 20px;line-height: 30px;">
                <span style="color: #FFFFFF"></span>
            </div>
        </div>
    </div>
</div>
@include('alert-message')
<script>

    function copyLink(text) {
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
        message('copy success')
    }
</script>

</body>
</html>
