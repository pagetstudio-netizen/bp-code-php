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
        margin: 0 4px 16px;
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

    #product-catalog .product-catalog-card .product_content .product_title .product_image {
        flex: 0 0 80px;
        width: 80px;
    }

    #product-catalog .product-catalog-card .product_content .product_title .product_image img {
        width: 80px;
        height: 80px;
        object-fit: contain;
    }

    #product-catalog .product-catalog-card .product_content .product_title .product_info {
        flex: 1 1 0;
        min-width: 0;
        width: auto;
        padding: 0 4px;
    }

    #product-catalog .product-catalog-card .product_item-price {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        align-items: center;
        gap: 8px;
    }

    #product-catalog .product-catalog-card .product_item-price .label {
        min-width: 0;
        margin: 0;
        font-size: clamp(10px, 3vw, 12px);
        text-align: left;
    }

    #product-catalog .product-catalog-card .product_item-price .value {
        min-width: 0;
        margin: 0;
        padding: 0;
        font-size: clamp(11px, 3.8vw, 16px);
        text-align: right;
        white-space: nowrap;
    }

    #product-catalog .product-catalog-card .product_item-price .price {
        display: inline-block;
        font-size: inherit;
        line-height: 1.1;
        white-space: nowrap;
    }

    #product-catalog .product-catalog-card .buy {
        display: inline-flex;
        flex: 0 0 60px;
        align-items: center;
        justify-content: center;
        text-decoration: none;
    }

    #product-catalog .product-title-name {
        display: flex;
        flex: 1 1 auto;
        min-width: 0;
        align-items: center;
        gap: 6px;
        overflow: hidden;
        white-space: nowrap;
    }

    #product-catalog .product-title-text {
        display: block;
        flex: 1 1 auto;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    #product-catalog .product-availability-icon {
        display: inline-block;
        flex: 0 0 26px;
        width: 26px;
        height: 26px;
        object-fit: contain;
    }

    #product-catalog .product-sold-out-icon {
        display: inline-block;
        flex: 0 0 58px;
        width: 58px;
        height: 17px;
        object-fit: contain;
    }

    #product-catalog .product-buy-unavailable {
        color: #c62828;
        font-weight: 800;
    }

    #product-catalog .product-buy-unavailable {
        border: 1px solid #e7b7b7;
        background: #fff4f4;
        cursor: not-allowed;
        pointer-events: none;
    }
</style>

@php
    $showProductSwitcher = $showProductSwitcher ?? false;
    $showProductCards = $showProductCards ?? true;
    $showMissionIntro = $showMissionIntro ?? false;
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

        @if ($showProductSwitcher)
            <div class="index_header" style="background:none;padding:0">
                <div class="index_menu" style="position:relative;margin-top:0;box-shadow:0 2px 10px rgba(42,65,92,.5)">
                    <div class="nav nav_active"
                         style="text-align:center;width:50%"
                         data-type="our"
                         onclick="setProductTab('our')">
                        <p class="title">Tous les produits</p>
                    </div>
                    <div class="nav"
                         style="text-align:center;width:50%"
                         data-type="mine"
                         onclick="setProductTab('mine')">
                        <p class="title">Mes produits</p>
                    </div>
                </div>
            </div>
        @endif

        @if ($showProductSwitcher)
            <div class="product_list active" id="our_products">
                @forelse ($packages as $package)
                    @include('app.main.partials.product-card', ['package' => $package, 'buttonLabel' => 'Acheter'])
                @empty
                    <div class="common_card" style="margin:15px">Aucun produit n’est disponible pour le moment.</div>
                @endforelse
            </div>

            <div class="product_list" id="my_products">
                @forelse ($myProducts as $purchase)
                    @include('app.main.partials.product-card', [
                        'package' => $purchase->package,
                        'purchase' => $purchase,
                        'buttonLabel' => $purchase->status === 'active' ? 'Actif' : 'Terminé',
                    ])
                @empty
                    <div class="common_card" style="margin:15px">Vous n’avez pas encore acheté de produit.</div>
                @endforelse
            </div>
        @elseif ($showProductCards)
            <div class="product_list active" id="products">
                @forelse ($packages as $package)
                    @include('app.main.partials.product-card', ['package' => $package, 'buttonLabel' => 'Acheter'])
                @empty
                    <div class="common_card" style="margin:15px">Aucun produit n’est disponible pour le moment.</div>
                @endforelse
            </div>
        @endif
    </div>
</div>

@if ($showProductSwitcher)
    <script>
        function setProductTab(type) {
            const catalog = document.getElementById('product-catalog');
            if (!catalog) return;

            catalog.querySelectorAll('.nav').forEach((tab) => tab.classList.remove('nav_active'));
            catalog.querySelectorAll('.product_list').forEach((list) => list.classList.remove('active'));

            const selectedTab = catalog.querySelector('.nav[data-type="' + type + '"]');
            const selectedList = document.getElementById(type === 'our' ? 'our_products' : 'my_products');

            if (selectedTab && selectedList) {
                selectedTab.classList.add('nav_active');
                selectedList.classList.add('active');
            }
        }

        if (new URLSearchParams(window.location.search).get('tab') === 'mine') {
            setProductTab('mine');
        }
    </script>
@endif
