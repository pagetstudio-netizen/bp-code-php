@php
    $isPurchased = isset($purchase);
    $displayPrice = $package->price;
    $displayDuration = (int) $package->validity;
    $displayDailyIncome = \App\Support\ProductEarnings::daily((float) $package->commission_with_avg_amount, $displayDuration);
    $displayTotalIncome = \App\Support\ProductEarnings::cycleTotal((float) $package->commission_with_avg_amount);
    $creditedIncome = null;
    $remainingDays = null;
    $purchaseDate = null;
    $purchasePriceLabel = 'Prix d’achat';

    if ($isPurchased) {
        $isAdminGift = (bool) ($purchase->is_admin_gift ?? false) || (float) $purchase->amount <= 0;
        $displayPrice = $isAdminGift ? $package->price : $purchase->amount;
        $purchasePriceLabel = $isAdminGift ? 'Prix du produit' : 'Prix d’achat';
        $displayDailyIncome = (float) $purchase->daily_income;
        if ($purchase->total_cycles_snapshot) {
            $displayDuration = (int) $purchase->total_cycles_snapshot;
        } elseif ($purchase->validity && $purchase->created_at) {
            $displayDuration = max(1, (int) \Carbon\Carbon::parse($purchase->created_at)
                ->diffInDays(\Carbon\Carbon::parse($purchase->validity)));
        }
        $creditedIncome = $purchase->credited_income;
        $purchaseDate = $purchase->created_at;
        $validUntil = $purchase->validity ? \Carbon\Carbon::parse($purchase->validity) : null;
        $remainingSeconds = $validUntil ? $validUntil->getTimestamp() - now()->getTimestamp() : 0;
        $remainingDays = $remainingSeconds > 0 ? (int) ceil($remainingSeconds / 86400) : 0;
    }
@endphp
<article class="product_card position {{ $isPurchased ? 'product-card-purchased' : '' }} product-catalog-card">
    <div style="padding:10px">
        <div class="product_title_card">
            <div class="flex_space">
                <div class="product-title-name">
                    @if ($isPurchased)
                        <img src="/public/site/img/vip/lv0.png" class="product-availability-icon" alt="">
                    @elseif (($package->status ?? 'active') === 'active')
                        <img src="{{ asset('public') }}/public/site/img/product-status/available.png" class="product-availability-icon" alt="Disponible">
                    @else
                        <img src="{{ asset('public') }}/public/site/img/product-status/sold-out.png" class="product-sold-out-icon" alt="Épuisé">
                    @endif
                    <span class="product-title-text">{{ $package->name }}</span>
                </div>
                @if ($isPurchased)
                    <span class="buy">{{ $buttonLabel ?? 'Buy' }}</span>
                @elseif (($package->status ?? 'active') === 'active')
                    <a class="buy" href="{{ route('vip.details', $package->id) }}">{{ $buttonLabel ?? 'Acheter' }}</a>
                @else
                    <span class="buy product-buy-unavailable" role="status" aria-disabled="true">Épuisé</span>
                @endif
            </div>
        </div>
        <div class="product_content position">
            <div class="product_title flex_left">
                <div class="product_image">
                    <img src="{{ asset($package->photo) }}" alt="{{ $package->name }}" loading="lazy">
                </div>
                <div class="product_info">
                    <div class="product_item product_item-price flex_space">
                        <p class="label">{{ $isPurchased ? $purchasePriceLabel : 'Prix du produit' }}</p>
                        <p class="value position" style="font-weight:700">
                            <span class="unit"></span>
                            <span class="price">{{ price($displayPrice) }}</span>
                        </p>
                    </div>
                    <div class="product_item flex_space">
                        <p class="label">Cycle</p>
                        <p class="value position">{{ $displayDuration }} jours</p>
                    </div>
                    <div class="product_item flex_space">
                        <p class="label">{{ $isPurchased ? 'Gains journaliers' : 'Gain moyen quotidien' }}</p>
                        <p class="value">
                            <span class="position"><span class="unit"></span>{{ price($displayDailyIncome) }}</span>
                        </p>
                    </div>
                    @if ($isPurchased)
                        <div class="product_item flex_space">
                            <p class="label">Revenu crédité</p>
                            <p class="value">{{ $creditedIncome === null ? 'Non suivi' : price($creditedIncome) }}</p>
                        </div>
                        <div class="product_item flex_space">
                            <p class="label">Jours restants</p>
                            <p class="value">{{ $remainingDays }} jours</p>
                        </div>
                        <div class="product_item flex_space">
                            <p class="label">Date et heure d’achat</p>
                            <p class="value">{{ $purchaseDate ? $purchaseDate->format('d/m/Y à H:i') : '—' }}</p>
                        </div>
                    @else
                        <div class="product_item flex_space">
                            <p class="label">Gain total</p>
                            <p class="value">
                                <span class="position"><span class="unit"></span>{{ price($displayTotalIncome) }}</span>
                            </p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</article>
