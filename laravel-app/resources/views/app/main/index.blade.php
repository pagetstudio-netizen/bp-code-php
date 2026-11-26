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
    .home-hero-image {
        display: block;
        width: 100%;
        height: auto;
        margin: 0 0 15px;
        border-radius: 8px;
        box-shadow: 0px 2px 10px 0px rgba(42, 65, 92, 0.5);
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
  <img class="home-hero-image" src="/public/site/img/index/home-hero.png" alt="Person enjoying a virtual reality experience" fetchpriority="high">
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

@include('app.main.partials.product-catalog', [
    'packages' => $packages,
    'showCategoryTabs' => false,
    'showMissionIntro' => true,
])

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

</script>

</body>
</html>