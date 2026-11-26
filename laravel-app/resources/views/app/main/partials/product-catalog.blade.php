<style>
    #product-catalog .nav {
        cursor: pointer;
    }

    #product-catalog .nav_active {
        background-color: #F8F8F8;
        font-weight: bold;
    }

    #product-catalog .product_list {
        display: none;
    }

    #product-catalog .product_list.active {
        display: block;
    }

    #product-catalog .product-mission {
        margin: 0 15px 16px;
        padding: 15px;
        border-radius: 12px;
        background: #FFFFFF;
        box-shadow: 0 4px 14px rgba(42, 65, 92, .12);
    }

    #product-catalog .product-mission p {
        margin: 0 0 12px;
        color: #50575D;
        font-family: Arial, Arial, sans-serif;
        font-size: 14px;
        line-height: 1.55;
    }

    #product-catalog .product-mission img {
        display: block;
        width: 100%;
        height: auto;
        margin-top: 14px;
        border-radius: 8px;
    }
</style>

@php
    $showCategoryTabs = $showCategoryTabs ?? true;
    $showAllCategories = $showAllCategories ?? $showCategoryTabs;
    $showMissionIntro = $showMissionIntro ?? false;
    $productCategories = [
        ['type' => 1, 'key' => 'fixed', 'id' => 'fixed_fund', 'label' => 'Fixed Fund'],
        ['type' => 2, 'key' => 'welfare', 'id' => 'welfare_fund', 'label' => 'Welfare Fund'],
        ['type' => 3, 'key' => 'activity', 'id' => 'activity_fund', 'label' => 'Activity Fund'],
    ];
@endphp

<div class="index_main" id="products" style="margin-bottom: 80px">
    <div class="product-catalog" id="product-catalog">
        @if ($showMissionIntro)
            <section class="product-mission" aria-label="Notre mission">
                <p>Notre mission est de repenser l'énergie pour les populations et la planète. Nous voulons contribuer à la neutralité carbone et améliorer la vie des gens.</p>
                <p>Nous nous efforcerons de réduire considérablement les émissions de carbone de nos opérations et de notre production, et de développer de nouvelles activités, de nouveaux produits et services à faibles émissions de carbone.</p>
                <p>Nous plaiderons en faveur de progrès fondamentaux et rapides vers l'Accord de Paris et nous nous efforcerons d'être un chef de file en matière de transparence.</p>
                <img src="/public/site/img/index/energy-pillars.png" alt="Piliers de la transition énergétique">
            </section>
        @endif

        @if ($showCategoryTabs)
            <div class="index_header" style="background:none;padding:0">
                <div class="index_menu" style="position:relative;margin-top:0;box-shadow:0 2px 10px rgba(42,65,92,.5)">
                    @foreach ($productCategories as $category)
                        <div class="nav{{ $loop->first ? ' nav_active' : '' }}"
                             style="text-align:center;width:33%"
                             data-type="{{ $category['type'] }}"
                             onclick="setActiveTab({{ $category['type'] }})">
                            <p class="title">{{ $category['label'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @foreach ($productCategories as $category)
            @if ($showAllCategories || $loop->first)
                <div class="product_list active" id="{{ $category['id'] }}">
                    @forelse ($packages->where('category', $category['key']) as $package)
                        @php
                            $dailyEarnings = (float) $package->commission_with_avg_amount / max((float) $package->validity, 1);
                        @endphp
                        <a href="{{ route('vip.details', $package->id) }}" class="product_card position">
                            <div style="padding:10px">
                                <div class="product_title_card">
                                    <div class="flex_space">
                                        <div>
                                            <img src="/public/site/img/vip/lv0.png" class="lv" alt="">
                                            {{ $package->name }}
                                        </div>
                                        <div class="buy">Buy</div>
                                    </div>
                                </div>
                                <div class="product_content position">
                                    <div class="product_title flex_left">
                                        <div class="product_image">
                                            <img src="{{ asset($package->photo) }}" alt="{{ $package->name }}" loading="lazy">
                                        </div>
                                        <div class="product_info">
                                            <div class="product_item flex_space">
                                                <p class="label">Each Price</p>
                                                <p class="value position" style="font-weight:700">
                                                    <span class="unit"></span>
                                                    <span class="price">{{ price($package->price) }}</span>
                                                </p>
                                            </div>
                                            <div class="product_item flex_space">
                                                <p class="label">Revenue</p>
                                                <p class="value position">{{ $package->validity }} Days</p>
                                            </div>
                                            <div class="product_item flex_space">
                                                <p class="label">Daily Earnings</p>
                                                <p class="value">
                                                    <span class="position"><span class="unit"></span>{{ price($dailyEarnings) }}</span>
                                                </p>
                                            </div>
                                            <div class="product_item flex_space">
                                                <p class="label">Total Revenue</p>
                                                <p class="value">
                                                    <span class="position"><span class="unit"></span>{{ price($package->commission_with_avg_amount) }}</span>
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </a>
                    @empty
                        <div class="common_card" style="margin:15px">
                            No products are currently available in this category.
                        </div>
                    @endforelse
                </div>
            @endif
        @endforeach
    </div>
</div>

@if ($showCategoryTabs)
    <script>
        function setActiveTab(type) {
            const catalog = document.getElementById('product-catalog');
            if (!catalog) return;

            catalog.querySelectorAll('.nav').forEach((tab) => tab.classList.remove('nav_active'));
            catalog.querySelectorAll('.product_list').forEach((list) => list.classList.remove('active'));

            const selectedTab = catalog.querySelector('.nav[data-type="' + type + '"]');
            const selectedList = document.getElementById(
                type === 1 ? 'fixed_fund' : (type === 2 ? 'welfare_fund' : 'activity_fund')
            );

            if (selectedTab && selectedList) {
                selectedTab.classList.add('nav_active');
                selectedList.classList.add('active');
            }
        }
    </script>
@endif
