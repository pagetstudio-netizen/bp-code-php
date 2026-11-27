@php
    $displayPrice = $package->price;
    $displayDuration = (int) $package->validity;
    $displayDailyIncome = (float) $package->commission_with_avg_amount / max($displayDuration, 1);
    $displayTotalIncome = (float) $package->commission_with_avg_amount;

    if (isset($purchase)) {
        $displayPrice = $purchase->amount;
        $displayDailyIncome = (float) $purchase->daily_income;
        if ($purchase->validity && $purchase->created_at) {
            $displayDuration = max(1, (int) \Carbon\Carbon::parse($purchase->created_at)
                ->diffInDays(\Carbon\Carbon::parse($purchase->validity)));
        }
        $displayTotalIncome = round($displayDailyIncome * $displayDuration, 2);
    }
@endphp
<a href="{{ route('vip.details', $package->id) }}" class="product_card position">
    <div style="padding:10px">
        <div class="product_title_card">
            <div class="flex_space">
                <div>
                    <img src="/public/site/img/vip/lv0.png" class="lv" alt="">
                    {{ $package->name }}
                </div>
                <div class="buy">{{ $buttonLabel ?? 'Buy' }}</div>
            </div>
        </div>
        <div class="product_content position">
            <div class="product_title flex_left">
                <div class="product_image">
                    <img src="{{ asset($package->photo) }}" alt="{{ $package->name }}" loading="lazy">
                </div>
                <div class="product_info">
                    <div class="product_item flex_space">
                        <p class="label">Prix du produit</p>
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
                        <p class="label">Gain moyen quotidien</p>
                        <p class="value">
                            <span class="position"><span class="unit"></span>{{ price($displayDailyIncome) }}</span>
                        </p>
                    </div>
                    <div class="product_item flex_space">
                        <p class="label">Gain total</p>
                        <p class="value">
                            <span class="position"><span class="unit"></span>{{ price($displayTotalIncome) }}</span>
                        </p>
                    </div>
                    @if(isset($purchase))
                        <p class="small text-muted mb-0">Les gains sont crédités automatiquement toutes les 24 heures. Les arrondis respectent le total du cycle.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</a>
