<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>Home_First</title>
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
        /* Added some padding to avoid hugging */
        .index_header {
            padding-bottom: 20px;
        }
        .index_menu {
            padding: 10px 0;
        }
        .product_card {
            padding: 15px;
        }
    </style>
</head>
<body>
    <div class="index_header">
        <div class="index_logo">
        </div>
    </div>
    <div class="index_main" style="margin-bottom: 80px">
        <div class="index_header" style="background:none;padding:0px">
            <div class="index_menu" style="position: relative;margin-top: 0px;box-shadow: 0px 2px 10px 0px rgba(42, 65, 92, 0.5);">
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
            @foreach(\App\Models\Purchase::whereIn('id', my_active_vips())->whereStatus('active')->where('category', 'fixed')->get() as $element)
                <a onclick="" class="product_card position">
                    <div style="padding: 10px">
                        <div class="product_title_card">
                            <div class="flex_space">
                                <div>
                                    <img src="/public/site/img/vip/lv0.png" class="lv"> {{$element->name}}
                                </div>
                                <div class="buy">
                                    Buy
                                </div>
                            </div>
                        </div>
                        <div class="product_content position">
                            <div class="product_title flex_left">
                                <div class="product_image">
                                    <img src="{{asset($element->photo)}}">
                                </div>
                                <div class="product_info">
                                    <div class="product_item flex_space">
                                        <p class="label">Each Price</p>
                                        <p class="value position" style="font-weight: 700"> <span class="unit"></span> <span class="price"> {{ price($element->price) }} </span> </p>
                                    </div>
                                    <div class="product_item flex_space">
                                        <p class="label">Revenue</p>
                                        <p class="value position"> {{ $element->validity }} Days </p>
                                    </div>
                                    <div class="product_item flex_space">
                                        <p class="label">Daily Earnings</p>
                                        <p class="value"> <span class="position"> <span class="unit"></span> {{price($element->commission_with_avg_amount / $element->validity)}} </span> </p>
                                    </div>
                                    <div class="product_item flex_space">
                                        <p class="label">Total Revenue</p>
                                        <p class="value"> <span class="position"> <span class="unit"></span> {{price($element->commission_with_avg_amount)}} </span> </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>

        <!-- Welfare Fund Products -->
        <div class="product_type_1 product_list" id="welfare_fund">
            @foreach(\App\Models\Package::whereIn('id', my_active_vips())->whereStatus('active')->where('category', 'welfare')->get() as $element)
                <a onclick="window.location.href='{{route('vip.details', $element->id)}}'" class="product_card position">
                    <div style="padding: 10px">
                        <div class="product_title_card">
                            <div class="flex_space">
                                <div>
                                    <img src="/public/site/img/vip/lv0.png" class="lv"> {{$element->name}}
                                </div>
                                <div class="buy">
                                    Sold Out
                                </div>
                            </div>
                        </div>
                        <div class="product_content position">
                            <div class="product_title flex_left">
                                <div class="product_image">
                                    <img src="{{asset($element->photo)}}">
                                </div>
                                <div class="product_info">
                                    <div class="product_item flex_space">
                                        <p class="label">Each Price</p>
                                        <p class="value position" style="font-weight: 700"> <span class="unit"></span> <span class="price"> {{ price($element->price) }} </span> </p>
                                    </div>
                                    <div class="product_item flex_space">
                                        <p class="label">Revenue</p>
                                        <p class="value position"> {{ $element->validity }} Days </p>
                                    </div>
                                    <div class="product_item flex_space">
                                        <p class="label">Daily Earnings</p>
                                        <p class="value"> <span class="position"> <span class="unit"></span> {{price($element->commission_with_avg_amount / $element->validity)}}</span> </p>
                                    </div>
                                    <div class="product_item flex_space">
                                        <p class="label">Total Revenue</p>
                                        <p class="value"> <span class="position"> <span class="unit"></span> {{price($element->commission_with_avg_amount)}} </span> </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>

        <!-- Activity Fund Products -->
        <div class="product_type_1 product_list" id="activity_fund">
            @foreach(\App\Models\Package::whereIn('id', my_active_vips())->whereStatus('active')->where('category', 'activity')->get() as $element)
                <a onclick="window.location.href='{{route('vip.details', $element->id)}}'" class="product_card position">
                    <div style="padding: 10px">
                        <div class="product_title_card">
                            <div class="flex_space">
                                <div>
                                    <img src="/public/site/img/vip/lv0.png" class="lv"> {{$element->name}}
                                </div>
                                <div class="buy">
                                    Sold Out
                                </div>
                            </div>
                        </div>
                        <div class="product_content position">
                            <div class="product_title flex_left">
                                <div class="product_image">
                                    <img src="{{asset($element->photo)}}">
                                </div>
                                <div class="product_info">
                                    <div class="product_item flex_space">
                                        <p class="label">Each Price</p>
                                        <p class="value position" style="font-weight: 700"> <span class="unit"></span>                                         <span class="price"> {{ price($element->price) }} </span> </p>
                                    </div>
                                    <div class="product_item flex_space">
                                        <p class="label">Revenue</p>
                                        <p class="value position"> {{ $element->validity }} Days </p>
                                    </div>
                                    <div class="product_item flex_space">
                                        <p class="label">Daily Earnings</p>
                                        <p class="value"> <span class="position"> <span class="unit"> {{price($element->commission_with_avg_amount / $element->validity)}} </span> </p>
                                    </div>
                                    <div class="product_item flex_space">
                                        <p class="label">Total Revenue</p>
                                        <p class="value"> <span class="position"> <span class="unit"></span> {{ price($element->commission_with_avg_amount) }} </span> </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>

    </div>

    <!-- Include Menu -->
    @include('app.layout.menu')

    <!-- Snackbar container -->
    <div id="snackbar"></div>

    <!-- CSRF Token for AJAX Requests -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <script>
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