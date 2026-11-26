<?php
use App\Models\Package;

$packages = Package::where('status', 'active')->get();
?>

<html>
<head>  
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
  <title>Home_First</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/layui/2.5.7/css/layui.min.css">
  <link rel="stylesheet" href="/public/site/layui/css/layui.css">
  <link rel="stylesheet" href="/public/site/css/common.css?t=1.2">
  <link rel="stylesheet" href="/public/site/css/swiper-bundle.min.css">
  <style>
    .menu_item {
      box-shadow: 0px 4px 10px 0px rgba(42, 65, 92, 0.5);
    }
    .product_card {
      box-shadow: 0px 4px 10px 0px rgba(42, 65, 92, 0.5);
    }
    .index_header_card {
      box-shadow: 0px 4px 10px 0px rgba(42, 65, 92, 0.5);  
    }
    .nav {
      cursor: pointer;
    }
    .nav_active {
      background-color: #F8F8F8;
      font-weight: bold;
    }
    .product_list {
      display: none;
    }
    .product_list.active {
      display: block;
    }
    /* Close button styling */
    .layui-icon-close {
      position: absolute;
      top: 10px;
      right: 10px;
      font-size: 24px;
      cursor: pointer;
    }
    /* Telegram button styling */
    #accd button {
        display: block;
        width: 100%;
        padding: 10px;
        margin-top: 15px;
        background: #01539f;
        color: white;
        border: none;
        border-radius: 5px;
        cursor: pointer;
    }
  </style>
</head>
<body>  

<!-- Welcome modal -->
<div id="accd" style="display: block;">
  <div class="layui-layer-shade" id="layui-layer-shade1" style="z-index: 19891014; background-color: rgb(0, 0, 0); opacity: 0.3;"></div>
  <div class="layui-layer layui-layer-page" id="layui-layer1" style="z-index: 19891015; width: 90%; height: auto; position: fixed; top: 233.5px; left: 18px;">
    <div class="layui-layer-content" style="height: 199px;">
      <div class="dialog">
        <div class="dialog_contents">
          <p class="explain">**Authorized Announcement**</p>
          <p class="title" style="text-align: center">**Common Queries**</p>
          <p class="text" style="text-align: center">** While using the platform** </p>
         
        
        <!-- Telegram Button -->
        <button onclick="window.location.href='https://t.me/JayDinTech'">Telegram Channel</button>
    </div>
  </div>
  </div>
    <div class="layui-layer-setwin">
      <!-- Close Button -->
      <span class="layui-icon layui-icon-close" onclick="closeModal()"></span>
    </div>
  </div>
  <div class="layui-layer-move" onclick="closeModal()"></div>
</div>

<div class="index_header">
  <div class="index_logo">
    <div>
      <img src="/jaydintech/logo.png" style="height: 42px;width: auto;">
    </div>
    <a href="/mail" class="notice position" style="line-height: 42px;">
      <img src="/public/site/img/index/notice.png" style="height: 24px;width: 24px;border-radius: 50%">
    </a>
  </div>
  <a href="/invite" class="index_header_card" style="display: block">
    <div class="flex_space">
      <div>
        <p class="title">**The upcoming mission's next reward**</p>
        <p class="desc">**When your referred friend upgrades to VIP1, you will receive a 33% commission and one lucky wheel draw chance!**</p>
      </div>
      <img src="/public/site/img/index/reward.png" style="width: 78px;height: 86px;">
    </div>
  </a>
  <div class="layui-row layui-col-space15" style="margin-top: 15px;">
    <div class="layui-col-md6 layui-col-xs6">
      <a href="/user/recharge" class="menu_item flex_left">
        <img src="/public/site/img/index/recharge.png" style="width: 50px;height: 50px;margin-right: 10px">
        <div>
          <p class="menu_title">Recharge</p>
          <p class="menu_desc">{{price(auth()->user()->balance)}}</p>
        </div>
      </a>
    </div>
    <div class="layui-col-md6 layui-col-xs6">
      <a href="/withdraw" class="menu_item flex_left">
        <img src="/public/site/img/index/withdrawal.png" style="width: 50px;height: 50px;margin-right: 10px">
        <div>
          <p class="menu_title">Withdrawal</p>
          <p class="menu_desc">{{price(auth()->user()->balance)}}</p>
        </div>
      </a>
    </div>
  </div>
  <div class="layui-row layui-col-space15">
    <div class="layui-col-md6 layui-col-xs6">
      <a href="/my-team" class="menu_item flex_left">
        <img src="/public/site/img/index/team.png" style="width: 50px;height: 50px;margin-right: 10px">
        <div>
          <p class="menu_title">Team</p>
          <p class="menu_desc">Team size: {{($team_size)}}</p>
        </div>
      </a>
    </div>
    <div class="layui-col-md6 layui-col-xs6">
      <a href="/help" class="menu_item flex_left">
        <img src="/public/site/img/index/message.png" style="width: 50px;height: 50px;margin-right: 10px">
        <div>
          <p class="menu_title">Help</p>
          <p class="menu_desc">Online Service</p>
        </div>
      </a>
    </div>
  </div>
  <a href="/user/span" aria-label="Open the games page" style="margin-top: 15px; display: block;">
    <video autoplay loop muted playsinline poster="/jaydintech/spin.webp" style="width: 100%; height: auto; border-radius: 8px; box-shadow: 0px 2px 10px 0px rgba(42, 65, 92, 0.5);">
        <source src="/jaydintech/SPIN.mp4" type="video/mp4">
        Open the games page
    </video>
</a>

</div>

<div class="index_main" style="margin-bottom: 80px">
  <div class="index_header" style="background:none;padding:0px">
    <div class="index_menu" id="products" style="position: relative;margin-top: 0px;box-shadow: 0px 2px 10px 0px rgba(42, 65, 92, 0.5);">
      <div class="nav nav_active" style="text-align: center;width: 33%;" data-type="1" data-image="fixed" onclick="setActiveTab(1)">
        <p class="title">Fixed Fund</p>
      </div>
      <div class="nav" style="text-align: center;width: 33%" data-type="2" data-image="welfare" onclick="setActiveTab(2)">
        <p class="title">Welfare Fund</p>
      </div>
      <div class="nav" style="text-align: center;width: 33%" data-type="3" data-image="activity" onclick="setActiveTab(3)">
        <p class="title">Activity Fund</p>
      </div>
    </div>
  </div>

  <!-- Fixed Fund Products -->
  <div class="product_type_1 product_list active" id="fixed_fund">
    @foreach ($packages as $package)
      @if ($package->category == 'fixed')
        <a onclick="window.location.href='{{route('vip.details', $package->id)}}'" class="product_card position">
          <div style="padding: 10px">
            <div class="product_title_card">
              <div class="flex_space">
                <div>
                  <img src="/public/site/img/vip/lv0.png" class="lv"> {{$package->name}}
                </div>
                <div class="buy">
                  Buy
                </div>
              </div>
            </div>
            <div class="product_content position">
              <div class="product_title flex_left">
                <div class="product_image">
                                    <img src="{{asset($package->photo)}}">
                </div>
                <div class="product_info">
                  <div class="product_item flex_space">
                    <p class="label">Each Price</p>
                    <p class="value position" style="font-weight: 700"> <span class="unit"></span> <span class="price"> {{ price($package->price) }} </span> </p>
                  </div>
                  <div class="product_item flex_space">
                    <p class="label">Revenue</p>
                    <p class="value position"> {{ $package->validity }} Days </p>
                  </div>
                  <div class="product_item flex_space">
                    <p class="label">Daily Earnings</p>
                    <p class="value"> <span class="position"> <span class="unit"></span> {{price($package->commission_with_avg_amount / $package->validity)}} </span> </p>
                  </div>
                  <div class="product_item flex_space">
                    <p class="label">Total Revenue</p>
                    <p class="value"> <span class="position"> <span class="unit"></span> {{price($package->commission_with_avg_amount)}} </span> </p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </a>
      @endif
    @endforeach
  </div>

  <!-- Welfare Fund Products -->
  <div class="product_type_1 product_list" id="welfare_fund">
    @foreach ($packages as $package)
      @if ($package->category == 'welfare')
        <a onclick="window.location.href='{{route('vip.details', $package->id)}}'" class="product_card position">
          <div style="padding: 10px">
            <div class="product_title_card">
              <div class="flex_space">
                <div>
                  <img src="/public/site/img/vip/lv0.png" class="lv"> {{$package->name}}
                </div>
                <div class="buy">
                  Buy
                </div>
              </div>
            </div> 
            <div class="product_content position">
              <div class="product_title flex_left">
                <div class="product_image">
                  <img src="{{asset($package->photo)}}">
                </div>
                <div class="product_info">
                  <div class="product_item flex_space">
                    <p class="label">Each Price</p>
                    <p class="value position" style="font-weight: 700"> <span class="unit"></span> <span class="price"> {{ price($package->price) }} </span> </p>
                  </div>
                  <div class="product_item flex_space">
                    <p class="label">Revenue</p>
                    <p class="value position"> {{ $package->validity }} Days </p>
                  </div>
                  <div class="product_item flex_space">
                    <p class="label">Daily Earnings</p>
                    <p class="value"> <span class="position"> <span class="unit"></span> {{price($package->commission_with_avg_amount / $package->validity)}} </span> </p>
                  </div>
                  <div class="product_item flex_space">
                    <p class="label">Total Revenue</p>
                    <p class="value"> <span class="position"> <span class="unit"></span> {{price($package->commission_with_avg_amount)}} </span> </p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </a>
      @endif
    @endforeach
  </div>

  <!-- Activity Fund Products -->
  <div class="product_type_1 product_list" id="activity_fund">
    @foreach ($packages as $package)
      @if ($package->category == 'activity')
        <a onclick="window.location.href='{{route('vip.details', $package->id)}}'" class="product_card position">
          <div style="padding: 10px">
            <div class="product_title_card">
              <div class="flex_space">
                <div>
                  <img src="/public/site/img/vip/lv0.png" class="lv"> {{$package->name}}
                </div>
                <div class="buy">
                  Buy
                </div>
              </div>
            </div>
            <div class="product_content position">
              <div class="product_title flex_left">
                <div class="product_image">
                  <img src="{{asset($package->photo)}}">
                </div>
                <div class="product_info">
                  <div class="product_item flex_space">
                    <p class="label">Each Price</p>
                    <p class="value position" style="font-weight: 700"> <span class="unit"></span> <span class="price"> {{ price($package->price) }} </span> </p>
                  </div>
                  <div class="product_item flex_space">
                    <p class="label">Revenue</p>
                    <p class="value position"> {{ $package->validity }} Days </p>
                  </div>
                  <div class="product_item flex_space">
                    <p class="label">Daily Earnings</p>
                    <p class="value"> <span class="position"> <span class="unit"></span> {{price($package->commission_with_avg_amount / $package->validity)}} </span> </p>
                  </div>
                  <div class="product_item flex_space">
                    <p class="label">Total Revenue</p>
                    <p class="value"> <span class="position"> <span class="unit"></span> {{ price($package->commission_with_avg_amount) }} </span> </p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </a>
      @endif
    @endforeach
  </div>
</div>

<!-- Include Menu -->
@include('app.layout.menu')

<!-- Snackbar container -->
<div id="snackbar"></div>

<!-- CSRF Token for AJAX Requests -->
<meta name="csrf-token" content="{{ csrf_token() }}">

<div class="lay"></div>

<script>
  // Function to close the modal
  function closeModal() {
    document.getElementById('accd').style.display = 'none';
    document.querySelector('.lay').style.display = 'none';
  }

  // Close the modal when the backdrop is clicked.
  document.getElementById('layui-layer-shade1').addEventListener('click', closeModal);

  // Let users dismiss the modal with the Escape key.
  document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape' && document.getElementById('accd').style.display !== 'none') {
      closeModal();
    }
  });

  // Keep the existing outside-click close behavior for the legacy overlay.
  document.querySelector('.lay').addEventListener('click', closeModal);

  // The Products navigation opens the catalog directly, without the welcome overlay.
  if (window.location.hash === '#products') {
    closeModal();
  }

  // Function to set the active tab
  function setActiveTab(type) {
    // Remove active class from all tabs
    var navItems = document.querySelectorAll('.nav');
    navItems.forEach(function(nav) {
      nav.classList.remove('nav_active');
    });

    // Add active class to the clicked tab
    var activeNav = document.querySelector('.nav[data-type="' + type + '"]');
    activeNav.classList.add('nav_active');

    // Hide all product lists
    var productLists = document.querySelectorAll('.product_list');
    productLists.forEach(function(list) {
      list.classList.remove('active');
    });

    // Show the selected product list
    var activeProductList = document.getElementById(type === 1 ? 'fixed_fund' : (type === 2 ? 'welfare_fund' : 'activity_fund'));
    activeProductList.classList.add('active');
  }
</script>

</body>
</html>