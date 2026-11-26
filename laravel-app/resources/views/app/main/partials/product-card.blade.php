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
                            <span class="position"><span class="unit"></span>{{ price((float) $package->commission_with_avg_amount / max((float) $package->validity, 1)) }}</span>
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
