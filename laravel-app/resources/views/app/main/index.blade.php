<html class="home-announcement-open">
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
    .home-announcement-backdrop {
      position: fixed;
      inset: 0;
      z-index: 2147483000;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 16px 14px;
      background: rgba(0, 0, 0, .68);
      overscroll-behavior: none;
      touch-action: none;
    }
    html.home-announcement-open,
    body.home-announcement-open {
      height: 100%;
      overflow: hidden !important;
      overscroll-behavior: none;
    }
    .home-announcement-shell {
      display: flex;
      width: min(100%, 380px);
      flex-direction: column;
      align-items: center;
    }
    .home-announcement {
      position: relative;
      display: flex;
      flex-direction: column;
      width: 100%;
      max-height: min(64vh, 560px);
      overflow: hidden;
      border-radius: 12px;
      background: #fff;
      box-shadow: 0 12px 36px rgba(0, 0, 0, .28);
    }
    .home-announcement__scroll {
      overflow-y: auto;
      overscroll-behavior: contain;
      touch-action: pan-y;
      padding: 14px 16px 2px;
      scrollbar-color: #929292 transparent;
      scrollbar-width: thin;
    }
    .home-announcement__heading {
      margin: 0 0 12px;
      color: #593778;
      font-size: 16px;
      font-style: italic;
      font-weight: 700;
      line-height: 1.3;
    }
    .home-announcement__copy {
      color: #334155;
      font-size: 14px;
      font-weight: 600;
      line-height: 1.3;
    }
    .home-announcement__copy p {
      margin: 0 0 7px;
    }
    .home-announcement__label {
      text-align: center;
      font-weight: 700;
    }
    .home-announcement__welcome {
      font-weight: 700;
    }
    .home-announcement__footer {
      display: flex;
      flex: 0 0 auto;
      justify-content: center;
      padding: 7px 14px 11px;
    }
    .home-announcement__telegram {
      display: inline-flex;
      min-height: 42px;
      align-items: center;
      gap: 8px;
      padding: 5px 16px 5px 7px;
      border-radius: 999px;
      background: linear-gradient(100deg, #8c36b5 0%, #4b176e 100%);
      box-shadow: 0 4px 12px rgba(119, 42, 163, .35);
      color: #fff;
      font-size: 15px;
      font-weight: 600;
      text-decoration: none;
    }
    .home-announcement__telegram:hover,
    .home-announcement__telegram:focus {
      color: #fff;
      filter: brightness(1.06);
    }
    .home-announcement__telegram:focus-visible,
    .home-announcement__close:focus-visible {
      outline: 3px solid #f2d24b;
      outline-offset: 3px;
    }
    .home-announcement__telegram img {
      width: 32px;
      height: 32px;
      border-radius: 50%;
      object-fit: cover;
    }
    .home-announcement__close {
      display: grid;
      width: 32px;
      height: 32px;
      place-items: center;
      flex: 0 0 auto;
      margin: 12px auto 0;
      border: 2px solid rgba(255, 255, 255, .9);
      border-radius: 50%;
      background: rgba(0, 0, 0, .35);
      color: #fff;
      cursor: pointer;
      font-size: 24px;
      line-height: 1;
    }
    .home-announcement__telegram--disabled {
      cursor: not-allowed;
      opacity: .72;
    }
    @media (max-height: 560px) {
      .home-announcement-backdrop {
        padding-top: 12px;
        padding-bottom: 12px;
      }
      .home-announcement {
        max-height: 58vh;
      }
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
<body class="home-announcement-open">

<!-- Announcement shown when the home page opens -->
<div id="accd" class="home-announcement-backdrop" role="presentation" onclick="closeModal(event)">
  <div class="home-announcement-shell">
    <section
      id="layui-layer1"
      class="home-announcement"
      role="dialog"
      aria-modal="true"
      aria-labelledby="home-announcement-heading"
      aria-describedby="home-announcement-copy"
      tabindex="-1"
      onclick="event.stopPropagation()"
    >
      <div class="home-announcement__scroll">
        <h2 id="home-announcement-heading" class="home-announcement__heading">
          Dernière actualité de la plateforme
        </h2>
        <div id="home-announcement-copy" class="home-announcement__copy">
          <p class="home-announcement__label">Annonce officielle</p>
          <p class="home-announcement__welcome">🌍 Bienvenue sur notre plateforme</p>
          <p>
            Chers utilisateurs, merci d’avoir choisi notre plateforme. Nous mettons tout en œuvre
            pour vous proposer une expérience simple et claire afin de découvrir nos produits, suivre
            vos achats et consulter les revenus déjà crédités.
          </p>
          <p>Retrouvez nos actualités et informations officielles sur notre chaîne Telegram.</p>
        </div>
      </div>
      <div class="home-announcement__footer">
        @if (filled($telegramChannelUrl))
          <a
            class="home-announcement__telegram"
            href="{{ $telegramChannelUrl }}"
            target="_blank"
            rel="noopener noreferrer"
          >
            <img src="/public/site/img/user/telegram.png" alt="">
            <span>Rejoindre la chaîne Telegram</span>
          </a>
        @else
          <span
            class="home-announcement__telegram home-announcement__telegram--disabled"
            aria-disabled="true"
            title="La chaîne Telegram n’est pas configurée"
          >
            <img src="/public/site/img/user/telegram.png" alt="">
            <span>Rejoindre la chaîne Telegram</span>
          </span>
        @endif
      </div>
    </section>
    <button type="button" class="home-announcement__close" aria-label="Fermer" onclick="closeModal()">×</button>
  </div>
</div>

<div class="index_header">
  <img class="home-hero-image" src="/public/site/img/index/home-hero.png" alt="Person enjoying a virtual reality experience" fetchpriority="high">
  <div class="layui-row layui-col-space15" style="margin-top: 15px;">
    <div class="layui-col-md6 layui-col-xs6">
      <a href="/user/recharge" class="menu_item flex_left">
        <img src="/public/site/img/index/recharge.png" style="width: 50px;height: 50px;margin-right: 10px">
        <div>
          <p class="menu_title">Recharge</p>
          <p class="menu_desc">Fund your account</p>
        </div>
      </a>
    </div>
    <div class="layui-col-md6 layui-col-xs6">
      <a href="/withdraw" class="menu_item flex_left">
        <img src="/public/site/img/index/withdrawal.png" style="width: 50px;height: 50px;margin-right: 10px">
        <div>
          <p class="menu_title">Withdrawal</p>
          <p class="menu_desc">Request a payout</p>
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
    'showMissionIntro' => true,
    'showProductCards' => false,
])

<!-- Include Menu -->
@include('app.layout.menu')

<!-- Snackbar container -->
<div id="snackbar"></div>

<!-- CSRF Token for AJAX Requests -->
<meta name="csrf-token" content="{{ csrf_token() }}">

<div class="lay"></div>

<script>
  function closeModal(event) {
    if (event && event.target !== event.currentTarget) return;
    document.getElementById('accd').style.display = 'none';
    document.documentElement.classList.remove('home-announcement-open');
    document.body.classList.remove('home-announcement-open');
  }

  document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape' && document.getElementById('accd').style.display !== 'none') {
      closeModal();
    }
  });
</script>

</body>
</html>