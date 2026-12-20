@php
    // بطاقات "تحتاج مراجعة": كل بطاقة رابط للقائمة المفلترة بنفس صفحات الـ CMS الموجودة.
    $reviewCards = [
        ['label' => 'Places pending', 'value' => $review['places_pending'], 'icon' => 'fa-store', 'tone' => 'warning', 'href' => route('place.index', ['status' => 'pending'])],
        ['label' => 'Prices pending', 'value' => $review['prices_pending'], 'icon' => 'fa-tags', 'tone' => 'warning', 'href' => route('product_price.index', ['status' => 'pending'])],
        ['label' => 'Prices reported', 'value' => $review['prices_flagged'], 'icon' => 'fa-flag', 'tone' => 'danger', 'href' => route('product_price.index', ['status' => 'flagged'])],
        ['label' => 'Market ads pending', 'value' => $review['listings_pending'], 'icon' => 'fa-bullhorn', 'tone' => 'warning', 'href' => route('listing.index', ['status' => 'pending'])],
    ];

    $typeLabels = [
        'workspace' => 'Workspace',
        'cafe' => 'Cafe',
        'restaurant' => 'Restaurant',
        'restaurant-cafe' => 'Restaurant & cafe',
        'store' => 'Store',
    ];
@endphp

<div class="row row-tight" style="margin-top: 16px;" id="dashboard-review">
    <div class="col-12">
        <h2 class="m-card__title" style="margin-bottom: 4px;">Needs review</h2>
        <p class="m-card__subtitle">Items waiting for an admin decision. Click a card to open the filtered list.</p>
    </div>
    @foreach ($reviewCards as $card)
        <div class="col-sm-6 col-lg-3">
            <a href="{{ $card['href'] }}" class="d-block text-decoration-none" style="color: inherit;">
                <article class="stat-card">
                    <div class="stat-card__head">
                        <p class="stat-card__label">{{ $card['label'] }}</p>
                        <span class="stat-card__icon stat-card__icon--{{ $card['tone'] }}"><i class="fa-solid {{ $card['icon'] }}" aria-hidden="true"></i></span>
                    </div>
                    <p class="stat-card__value">{{ $card['value'] }}</p>
                </article>
            </a>
        </div>
    @endforeach
</div>

<div class="row row-tight" style="margin-top: 16px;" id="dashboard-places">
    <div class="col-lg-6">
        <section class="m-card" aria-labelledby="places-overview-title">
            <header class="m-card__header">
                <div>
                    <h2 class="m-card__title" id="places-overview-title">Approved places</h2>
                    <p class="m-card__subtitle">{{ $placesOverview['approved_total'] }} approved places, by type and plan.</p>
                </div>
            </header>
            <ul class="stat-card__list">
                @foreach ($placesOverview['by_type'] as $type => $count)
                    <li>{{ $typeLabels[$type] ?? $type }} <span>{{ $count }}</span></li>
                @endforeach
            </ul>
            <ul class="stat-card__list" style="margin-top: 12px;">
                <li>Paid <span>{{ $placesOverview['plans']['paid'] }}</span></li>
                <li>Free <span>{{ $placesOverview['plans']['free'] }}</span></li>
            </ul>
        </section>
    </div>

    <div class="col-lg-6">
        <section class="m-card" aria-labelledby="places-expiring-title">
            <header class="m-card__header">
                <div>
                    <h2 class="m-card__title" id="places-expiring-title">Subscriptions ending soon</h2>
                    <p class="m-card__subtitle">
                        @if ($placesOverview['expiring']['total'] > 0)
                            Showing {{ count($placesOverview['expiring']['items']) }} of {{ $placesOverview['expiring']['total'] }} ending within {{ $placesOverview['expiring']['days'] }} days.
                        @else
                            Nothing ends within the next {{ $placesOverview['expiring']['days'] }} days.
                        @endif
                    </p>
                </div>
            </header>
            @if ($placesOverview['expiring']['items'] !== [])
                <ul class="stat-card__list">
                    @foreach ($placesOverview['expiring']['items'] as $item)
                        <li>
                            <a href="{{ route('place.show', $item['id']) }}">{{ $item['name'] }}</a>
                            <span>{{ $item['days_left'] }} {{ $item['days_left'] === 1 ? 'day' : 'days' }} left</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>