<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
  <title>Notice</title>
  <!--<link rel="stylesheet" href="/public/site/layui/css/layui.css">
  <link rel="stylesheet" href="/public/site/css/common.css">-->
  <style>
    .footer_menu {
      position: fixed;
      z-index: 9999;
      bottom: 0;
      left: 0;
      right: 0;
      border-radius: 120px 120px 0 0;
      padding: 0;
      margin: 0;
    }

    .footer_menu .content {
      background: #FFFFFF;
      display: flex;
      width: 100%;
      color: #A1BFF6;
    }

    .footer_menu .content a {
      color: #A1BFF6 !important;
      font-weight: 400;
    }

    .footer_menu .content .item {
      padding: 10px;
      width: 20%;
      text-align: center;
      justify-content: center;
      transition: background-color 0.3s ease;
    }

    .footer_menu .content .item img {
      width: 21px;
      height: 21px;
      filter: grayscale(100%); /* Initially grayscale */
      transition: filter 0.3s ease; /* Smooth transition for color change */
    }

    .footer_menu .content .item p {
      margin-top: 4px;
      font-family: Arial, Arial;
      font-weight: 400;
      font-size: 14px;
      color: #AFAFAF;
      height: 20px;
      line-height: 20px;
    }

    .footer_menu .content .active p {
      color: #0ccc1f;
    }

    .footer_menu .content .active {
      background-position: bottom;
      background-image: url("/public/site/img/common/footer_bg.png");
      background-repeat: no-repeat;
      background-size: auto 8px;
      color: #0ccc1f;
    }

    .footer_menu .content .active img {
      filter: grayscale(0%); /* Full color when active */
    }
  </style>
</head>

<!-- Footer Section -->
<div class="footer_menu">
  <div class="content">
    <a href="/home" class="item" id="home-link">
      <img src="/public/site/img/footer/home_active.png" alt="Home">
      <p class="text-sm">Home</p>
    </a>
    <a href="/products" class="item" id="product-link">
      <img src="/public/site/img/footer/mboard_active.png" alt="product">
      <p class="text-sm">Products</p>
    </a>
    <a href="/my-team" class="item" id="notice-link">
      <img src="/public/site/img/footer/notice_active.png" alt="team">
      <p class="text-sm">team</p>
    </a>
    <a href="/ordered" class="item" id="orders-link">
      <img src="/public/site/img/footer/orders.png" alt="ordered">
      <p class="text-sm">Orders</p>
    </a> 
    <a href="/profile" class="item" id="account-link">
      <img src="/public/site/img/footer/account_active.png" alt="Account">
      <p class="text-sm">Account</p>
    </a>
  </div>
</div>

<script>
  // Get the current URL path
  const currentPath = window.location.pathname;

  // Remove 'active' class from all items
  const footerItems = document.querySelectorAll('.footer_menu .item');
  footerItems.forEach(item => item.classList.remove('active'));

  // Add 'active' class to the correct item based on the current URL path
  if (currentPath === '/products' || currentPath.startsWith('/products') || window.location.hash === '#products') {
    document.getElementById('product-link').classList.add('active');
  } else if (currentPath === '/home' || currentPath.startsWith('/home')) {
    document.getElementById('home-link').classList.add('active');
  } else if (currentPath === '/my-team' || currentPath.startsWith('/my-team')) {
    document.getElementById('notice-link').classList.add('active');
  } else if (currentPath === '/ordered' || currentPath.startsWith('/ordered')) {
    document.getElementById('orders-link').classList.add('active');
  } else if (currentPath === '/profile' || currentPath.startsWith('/profile')) {
    document.getElementById('account-link').classList.add('active');
  }

  // Make sure the active class works when clicked
  footerItems.forEach(item => {
    item.addEventListener('click', () => {
      footerItems.forEach(i => i.classList.remove('active')); // Remove 'active' from all
      item.classList.add('active'); // Add 'active' to clicked item
    });
  });
</script>

</body>
</html>