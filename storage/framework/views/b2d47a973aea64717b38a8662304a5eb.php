

<?php $__env->startSection('title', 'Home'); ?>

<?php $__env->startSection('styles'); ?>
<link rel="stylesheet" href="<?php echo e(asset('gazamarket/css/prices.css')); ?>" />
<?php $__env->stopSection(); ?>


<?php $__env->startSection('content'); ?>

<div class="cat-nav" aria-label="Product categories">
  <div class="container cat-nav__inner">
    <button type="button" class="cat-nav__arrow cat-nav__arrow--prev" id="catPrev" aria-label="Scroll categories backward">
      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
    </button>

 <div class="cat-nav__viewport">
      <div class="cat-nav__track" id="catTrack" role="list">
        <a href="#" class="cat-pill is-active" data-category="all" role="listitem" aria-current="page">
          <span data-i18n="prices.filterAll">All</span>
        </a>
        <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <a href="#" class="cat-pill" data-category="<?php echo e($category->category_slug); ?>" role="listitem">
          <span data-name-ar="<?php echo e($category->category_name_ar); ?>"
                data-name-en="<?php echo e($category->category_name_en); ?>"><?php echo e($category->category_name_ar); ?></span>
        </a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
      </div>
    </div>

    <button type="button" class="cat-nav__arrow cat-nav__arrow--next" id="catNext" aria-label="Scroll categories forward">
      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
    </button>
  </div>
</div>

<div class="page-layout">
  <div class="row g-3 align-items-start">

    <div class="col-12 col-lg-2 sidebar-col sidebar-col--left order-2 order-lg-1">
      <?php ($sidebarItems = array_filter($navItems, fn ($item) => $item['navigation_item_is_desktop'])); ?>
      <?php if($sidebarItems): ?>
      <div class="surface mb-card">
        <div class="surface__title">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-circle-small-icon lucide-circle-small menu"><circle cx="12" cy="12" r="6"/></svg>
          <span data-i18n="sidebar.menu">Menu</span>
        </div>

        <nav class="sidebar-nav" aria-label="Sidebar navigation">
          <?php $__currentLoopData = $sidebarItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <a href="<?php echo e($item['navigation_item_url'] ?: '#'); ?>"
               class="<?php echo \Illuminate\Support\Arr::toCssClasses(['sidebar-nav__link', 'sidebar-nav__link--'.$item['navigation_item_slug'], 'active' => $item['navigation_item_slug'] === 'home']); ?>"
               <?php if($item['navigation_item_slug'] === 'home'): ?> aria-current="page" <?php endif; ?>>
              <?php echo e(\App\Support\NavigationMenu::icon($item['navigation_item_icon'], 16)); ?>

              <span data-name-ar="<?php echo e($item['navigation_item_name_ar']); ?>" data-name-en="<?php echo e($item['navigation_item_name_en']); ?>"><?php echo e($item['navigation_item_name_ar']); ?></span>
              <?php if($item['navigation_item_is_coming_soon']): ?>
                <span class="sidebar-nav__badge" data-i18n="sidebar.soon">قريباً</span>
              <?php endif; ?>
            </a>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </nav>
      </div>
      <?php endif; ?>

      <div class="surface points-card mb-card">
        <div class="surface__title">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-trophy-icon lucide-trophy po-trophy"><path d="M10 14.66v1.626a2 2 0 0 1-.976 1.696A5 5 0 0 0 7 21.978"/><path d="M14 14.66v1.626a2 2 0 0 0 .976 1.696A5 5 0 0 1 17 21.978"/><path d="M18 9h1.5a1 1 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M6 9a6 6 0 0 0 12 0V3a1 1 0 0 0-1-1H7a1 1 0 0 0-1 1z"/><path d="M6 9H4.5a1 1 0 0 1 0-5H6"/></svg>
          <span data-i18n="points.title">Contributors Points</span>
        </div>

        <div class="points-summary is-loading" id="pointsSummary">
          <div class="points-summary__avatar" id="pointsAvatar" aria-hidden="true">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-user-icon lucide-user"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          </div>
          <div class="points-summary__info">
            <div class="points-summary__name" id="pointsUserName" data-i18n="points.guest" data-skel>Guest</div>
            <span class="points-tier points-tier--bronze" id="userLevelBadge">
              <span class="points-tier-icon" id="userLevelIcon" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7.21 15 2.66 7.14a2 2 0 0 1 .13-2.2L4.4 2.8A2 2 0 0 1 6 2h12a2 2 0 0 1 1.6.8l1.6 2.14a2 2 0 0 1 .14 2.2L16.79 15"/><path d="M11 12 5.12 2.2"/><path d="m13 12 5.88-9.8"/><path d="M8 7h8"/><circle cx="12" cy="17" r="5"/><path d="M12 18v-2h-.5"/></svg>
              </span>
              <span id="userLevelText" data-i18n="points.beginner">Beginner</span>
            </span>
          </div>
          <div class="points-summary__score">
            <strong id="userPointsValue" data-skel>0</strong>
            <span data-i18n="points.pts">pts</span>
          </div>
        </div>

        <div class="points-progress">
          <div class="points-progress__track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" aria-label="Progress to next level" id="pointsProgressTrack">
            <div class="points-progress__fill" id="pointsProgressBar" style="width:0%"></div>
          </div>
          <p class="points-progress__hint" id="pointsNextLevelHint" data-i18n="points.hint">
            Add or confirm prices to earn points
          </p>
        </div>

        <div class="points-leaderboard">
          <div class="points-leaderboard__title" data-i18n="points.topContributors">Top Contributors This Week</div>
          <p class="points-note" id="pointsNote" hidden></p>
          <div class="points-skeleton" id="pointsLeaderboardSkeleton">
            <span class="points-skeleton__row" aria-hidden="true"></span>
            <span class="points-skeleton__row" aria-hidden="true"></span>
            <span class="points-skeleton__row" aria-hidden="true"></span>
            <p class="gm-skel-timeout">
              <span data-i18n="points.errorTitle">Could not load points</span>
              <a href="" data-i18n="points.retry">Try again</a>
            </p>
          </div>
          <div id="pointsLeaderboardList" role="list" hidden></div>
          <div class="points-error" id="pointsError" role="alert" hidden>
            <span data-i18n="points.errorTitle">Could not load points</span>
            <button type="button" class="points-retry-btn" id="pointsRetryBtn" data-i18n="points.retry">Try again</button>
          </div>
        </div>
        <details class="points-howto">
          <summary>
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-goal-icon lucide-goal"><path d="M12 13V2l8 4-8 4"/><path d="M20.561 10.222a9 9 0 1 1-12.55-5.29"/><path d="M8.002 9.997a5 5 0 1 0 8.9 2.02"/></svg>
            <span data-i18n="points.howTo">How do you earn points?</span>
          </summary>
          <ul class="points-howto__list">
            <li><span data-i18n="points.addPrice">Add a new price</span><strong data-points-rule="addPrice">+10</strong></li>
            <li><span data-i18n="points.confirmPrice">Confirm a correct price</span><strong data-points-rule="confirmPrice">+2</strong></li>
            <li><span data-i18n="points.reportPrice">Report a wrong price</span><strong data-points-rule="reportPrice">+1</strong></li>
            <li><span data-i18n="points.addStore">Add a new store</span><strong data-points-rule="addStore">+15</strong></li>
            <li><span data-i18n="points.postListing">Post a marketplace ad</span><strong data-points-rule="postListing">+5</strong></li>
          </ul>
        </details>
      </div>
    </div>

    <div class="col-12 col-lg-8 order-1 order-lg-2">
      <div class="hero">
        <div class="hero__head">
          <div class="hero__left">
            <?php if($heroSection): ?>
            <div class="hero__eyebrow">
              <span class="hero__dot"></span>
              <span data-hero="hero_section_eyebrow"><?php echo e($heroSection['hero_section_eyebrow_ar']); ?></span>
            </div>

            <div class="hero__title">
              <h1 data-hero="hero_section_title"><?php echo e($heroSection['hero_section_title_ar']); ?></h1>
              <span data-hero="hero_section_subtitle"><?php echo e($heroSection['hero_section_subtitle_ar']); ?></span>
            </div>
            <?php endif; ?>

            <div class="hero__meta">
              <div class="hero__date" id="heroDate">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-map-pin-check-icon lucide-map-pin-check"><path d="M19.43 12.935c.357-.967.57-1.955.57-2.935a8 8 0 0 0-16 0c0 4.993 5.539 10.193 7.399 11.799a1 1 0 0 0 1.202 0 32.197 32.197 0 0 0 .813-.728"/><circle cx="12" cy="10" r="3"/><path d="m16 18 2 2 4-4"/></svg>
                <?php if($heroSection): ?><span id="heroLocation" data-hero="hero_section_location"><?php echo e($heroSection['hero_section_location_ar']); ?></span><?php endif; ?>
              </div>

              <div class="hero__datetime" id="heroDatetime">
                <svg width="1em" height="1em" aria-hidden="true" focusable="false"><use href="#gm-i-history"/></svg>
                <span class="hero__datetime-day" id="heroDay"></span>
                <span class="hero__datetime-sep" aria-hidden="true">·</span>
                <span class="hero__datetime-time" id="heroTime"></span>
              </div>
            </div>
          </div>

          <div class="hero__right">
            <div class="hero__stats is-loading" id="heroStats"<?php echo $heroSection ? '' : ' style="display:none"'; ?>>
              <div class="stat-box">
                <div class="stat-box__num" data-skel><?php echo e($heroStats['products']); ?></div>
                <div class="stat-box__label" data-hero="hero_section_products_label"><?php echo e($heroSection['hero_section_products_label_ar'] ?? ''); ?></div>
              </div>
              <div class="stat-box">
                <div class="stat-box__num" data-skel><?php echo e($heroStats['prices']); ?></div>
                <div class="stat-box__label" data-hero="hero_section_prices_label"><?php echo e($heroSection['hero_section_prices_label_ar'] ?? ''); ?></div>
              </div>
              <div class="stat-box">
                <div class="stat-box__num" data-skel><?php echo e($heroStats['listings']); ?></div>
                <div class="stat-box__label" data-hero="hero_section_listings_label"><?php echo e($heroSection['hero_section_listings_label_ar'] ?? ''); ?></div>
              </div>
              <div class="stat-box">
                <div class="stat-box__num" data-skel><?php echo e($heroStats['places']); ?></div>
                <div class="stat-box__label" data-hero="hero_section_places_label"><?php echo e($heroSection['hero_section_places_label_ar'] ?? ''); ?></div>
              </div>
            </div>
          </div>
        </div>

        <div class="hero-ticker is-loading" id="heroTicker" <?php if($heroSection): ?> aria-label="<?php echo e($heroSection['hero_section_ticker_label_ar']); ?>" <?php endif; ?> role="region">
          <div class="hero-ticker__label">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-clipboard-list-icon lucide-clipboard-list"><rect width="8" height="4" x="8" y="2" rx="1" ry="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M12 11h4"/><path d="M12 16h4"/><path d="M8 11h.01"/><path d="M8 16h.01"/></svg>
            <span data-hero="hero_section_ticker_label"><?php echo e($heroSection['hero_section_ticker_label_ar'] ?? ''); ?></span>
          </div>

          <div class="hero-ticker__viewport">
            <div class="hero-ticker__skeleton" aria-hidden="true">
              <span class="gm-skel"></span>
              <span class="gm-skel"></span>
              <span class="gm-skel"></span>
              <span class="gm-skel"></span>
              <span class="gm-skel"></span>
            </div>
            <div class="hero-ticker__track" id="heroTickerTrack">
            </div>
          </div>

          <button type="button" class="hero-ticker__pdf-btn" id="heroTickerPdfBtn">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-download-icon lucide-download"><path d="M12 15V3"/><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/></svg>
          </button>
        </div>
      </div>

      <div class="section-header">
        <h2 class="fs-16 fw-700" data-i18n="prices.title">Prices</h2>
        <p data-i18n="prices.subtitle">Prices set by the people, for the people.<br>Click "Confirm" if the price is correct, or "Report" if the price is incorrect or outdated.</p>
      </div>

      <div class="filter-row" role="group" aria-label="Filter prices">
        <button class="filter-btn" type="button" data-filter="all" data-i18n="prices.filterAll">All</button>
        <button class="filter-btn is-active" type="button" data-filter="nearby" aria-current="true">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24"
            fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
            stroke-linejoin="round" class="filter-home" aria-hidden="true">
            <path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/>
            <path d="M3 10a2 2 0 0 1 .709-1.528l7-6a2 2 0 0 1 2.582 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
          </svg>
          <span id="myAreaLabel" data-i18n="prices.filterMyArea">My Area</span>
        </button>
      </div>

<div id="priceSkeleton" class="price-skeleton">
  <div class="price-skeleton__card" aria-hidden="true">
    <div class="price-skeleton__info"><span class="gm-skel"></span><span class="gm-skel"></span></div>
    <div class="price-skeleton__price"><span class="gm-skel"></span><span class="gm-skel"></span><span class="gm-skel"></span></div>
  </div>
  <div class="price-skeleton__card" aria-hidden="true">
    <div class="price-skeleton__info"><span class="gm-skel"></span><span class="gm-skel"></span></div>
    <div class="price-skeleton__price"><span class="gm-skel"></span><span class="gm-skel"></span><span class="gm-skel"></span></div>
  </div>
  <div class="price-skeleton__card" aria-hidden="true">
    <div class="price-skeleton__info"><span class="gm-skel"></span><span class="gm-skel"></span></div>
    <div class="price-skeleton__price"><span class="gm-skel"></span><span class="gm-skel"></span><span class="gm-skel"></span></div>
  </div>
  <p class="gm-skel-timeout">
    <span data-i18n="prices.errorTitle">Could not load prices.</span>
    <a href="" data-i18n="prices.retry">Try again</a>
  </p>
</div>

<div id="priceList" class="price-list" aria-busy="true" hidden></div>

<div id="priceError" class="price-state" hidden>
  <p id="priceErrorText" class="price-state__title"></p>
  <button type="button" class="price-state__btn" id="priceRetryBtn" data-i18n="prices.retry">Try again</button>
</div>

<p id="priceEmptyState" class="price-empty" hidden></p>

<p id="priceOfflineNote" class="price-note" hidden></p>

<nav class="price-pagination" id="pricePagination" aria-label="Prices pagination" hidden>
  <ul class="pagination justify-content-center mb-0" id="pricePaginationList"></ul>
</nav>

<div id="priceSr" class="visually-hidden" role="status" aria-live="polite"></div>

    </div>

    <div class="col-12 col-lg-2 sidebar-col sidebar-col--right order-3 order-lg-3">
      <div class="help-card mb-card">
        <div class="help-card__title">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24"
            fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
            stroke-linejoin="round" class="help-users" aria-hidden="true">
            <path d="M18 21a8 8 0 0 0-16 0"/>
            <circle cx="10" cy="8" r="5"/>
            <path d="M22 20c0-3.37-2-6.5-4-8a5 5 0 0 0-.45-8.3"/>
          </svg>
        </div>
        <span data-i18n="help.title">How Can You Help?</span>
        <p class="help-card__desc" data-i18n="help.desc">
          Help update local market prices! Add the prices you find to help others know the cost of basic food staples in the area.
        </p>
        <a class="btn btn-primary help-user" href="guide.html" data-i18n="help.guideLink">Your guide to adding a new price</a>
      </div>

      <div class="surface">
        <div class="surface__title">
          <span data-i18n="stores.nearYou">Places near you</span>
        </div>
        <div class="stores-header">
          <a href="places.html" class="stores-header__link">
            <span data-i18n="stores.more">More</span>
            <svg width="16" height="16" aria-hidden="true" focusable="false"><use href="#gm-i-arrow-right"/></svg>
          </a>
        </div>

        <div id="nearbyPlaces" aria-live="polite"></div>
      </div>
    </div>
  </div>
</div>

<?php ($mobileItems = array_values(array_filter($navItems, fn ($item) => $item['navigation_item_is_mobile']))); ?>
<?php ($half = (int) ceil(count($mobileItems) / 2)); ?>
<nav class="bottom-nav" aria-label="Mobile navigation">
  <?php $__currentLoopData = array_slice($mobileItems, 0, $half); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <a href="<?php echo e($item['navigation_item_url'] ?: '#'); ?>"
       class="<?php echo \Illuminate\Support\Arr::toCssClasses(['bottom-nav__link', 'bottom-nav__link--'.$item['navigation_item_slug'], 'active' => $item['navigation_item_slug'] === 'home']); ?>"
       <?php if($item['navigation_item_slug'] === 'home'): ?> aria-current="page" <?php endif; ?>>
      <?php echo e(\App\Support\NavigationMenu::icon($item['navigation_item_icon'], 20)); ?>

      <span data-name-ar="<?php echo e($item['navigation_item_name_ar']); ?>" data-name-en="<?php echo e($item['navigation_item_name_en']); ?>"><?php echo e($item['navigation_item_name_ar']); ?></span>
      <?php if($item['navigation_item_is_coming_soon']): ?>
        <span class="bottom-nav__badge" data-i18n="sidebar.soon">قريباً</span>
      <?php endif; ?>
    </a>
  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

  <button type="button" class="bottom-nav__add" data-bs-toggle="modal" data-bs-target="#additionModal" aria-label="Add">
    <svg width="22" height="22" aria-hidden="true" focusable="false"><use href="#gm-i-plus"/></svg>
  </button>

  <?php $__currentLoopData = array_slice($mobileItems, $half); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <a href="<?php echo e($item['navigation_item_url'] ?: '#'); ?>"
       class="<?php echo \Illuminate\Support\Arr::toCssClasses(['bottom-nav__link', 'bottom-nav__link--'.$item['navigation_item_slug'], 'active' => $item['navigation_item_slug'] === 'home']); ?>"
       <?php if($item['navigation_item_slug'] === 'home'): ?> aria-current="page" <?php endif; ?>>
      <?php echo e(\App\Support\NavigationMenu::icon($item['navigation_item_icon'], 20)); ?>

      <span data-name-ar="<?php echo e($item['navigation_item_name_ar']); ?>" data-name-en="<?php echo e($item['navigation_item_name_en']); ?>"><?php echo e($item['navigation_item_name_ar']); ?></span>
      <?php if($item['navigation_item_is_coming_soon']): ?>
        <span class="bottom-nav__badge" data-i18n="sidebar.soon">قريباً</span>
      <?php endif; ?>
    </a>
  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</nav>

<template id="priceCardTemplate">
  <article class="priceList" data-role="card">
    <div class="info-price">
      <div class="info-main">
        <h3 class="fs-20 fw-700" data-role="name"><span data-role="name-text"></span><span class="price-size" data-role="size" hidden></span></h3>
        <p class="info-sub" data-role="store"></p>
      </div>
      <div class="info-meta">
        <time data-role="time"></time>
      </div>
    </div>
    <div class="price-acsas">
      <div class="check-badge">
        <button type="button" class="icon-btn--confirm" data-role="confirm-btn" data-id="" aria-pressed="false">
          <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
          <span class="vote-count" data-role="confirm-count" hidden>0</span>
        </button>
        <button type="button" class="icon-btn--flag" data-role="flag-btn" data-id="" aria-pressed="false">
          <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><path d="M4 22V15"/></svg>
          <span class="vote-count" data-role="flag-count" hidden>0</span>
        </button>
      </div>
      <div class="price-value">
        <strong class="price-value__num fs-30" data-role="price"></strong>
        <span class="unit">₪</span>
      </div>
    </div>
  </article>
</template>

<template id="pointsTierIconsTemplate">
  <svg data-tier="beginner" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7.21 15 2.66 7.14a2 2 0 0 1 .13-2.2L4.4 2.8A2 2 0 0 1 6 2h12a2 2 0 0 1 1.6.8l1.6 2.14a2 2 0 0 1 .14 2.2L16.79 15"/><path d="M11 12 5.12 2.2"/><path d="m13 12 5.88-9.8"/><path d="M8 7h8"/><circle cx="12" cy="17" r="5"/><path d="M12 18v-2h-.5"/></svg>
  <svg data-tier="active" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 14a1 1 0 0 1-.78-1.63l9.9-10.2a.5.5 0 0 1 .86.46l-1.92 6.02A1 1 0 0 0 13 10h7a1 1 0 0 1 .78 1.63l-9.9 10.2a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14z"/></svg>
  <svg data-tier="expert" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11.525 2.295a.53.53 0 0 1 .95 0l2.31 4.679a2.123 2.123 0 0 0 1.595 1.16l5.166.756a.53.53 0 0 1 .294.904l-3.736 3.638a2.123 2.123 0 0 0-.611 1.878l.882 5.14a.53.53 0 0 1-.771.56l-4.618-2.428a2.122 2.122 0 0 0-1.973 0L6.396 21.01a.53.53 0 0 1-.77-.56l.881-5.139a2.122 2.122 0 0 0-.611-1.879L2.16 9.795a.53.53 0 0 1 .294-.906l5.165-.755a2.122 2.122 0 0 0 1.597-1.16z"/></svg>
  <svg data-tier="legend" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11.562 3.266a.5.5 0 0 1 .876 0L15.39 8.87a1 1 0 0 0 1.516.294L21.183 5.5a.5.5 0 0 1 .798.519l-2.834 10.246a1 1 0 0 1-.956.734H5.81a1 1 0 0 1-.957-.734L2.02 6.02a.5.5 0 0 1 .798-.519l4.276 3.664a1 1 0 0 0 1.516-.294z"/><path d="M5 21h14"/></svg>
</template>

<template id="leaderboardRowTemplate">
  <div class="points-leaderboard__row" data-role="row" role="listitem">
    <span class="points-rank" data-role="rank"></span>
    <span class="points-leaderboard__avatar" data-role="avatar"></span>
    <span class="points-name" data-role="name"></span>
    <span class="points-count" data-role="count">
      <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11.525 2.295a.53.53 0 0 1 .95 0l2.31 4.679a2.123 2.123 0 0 0 1.595 1.16l5.166.756a.53.53 0 0 1 .294.904l-3.736 3.638a2.123 2.123 0 0 0-.611 1.878l.882 5.14a.53.53 0 0 1-.771.56l-4.618-2.428a2.122 2.122 0 0 0-1.973 0L6.396 21.01a.53.53 0 0 1-.77-.56l.881-5.139a2.122 2.122 0 0 0-.611-1.879L2.16 9.795a.53.53 0 0 1 .294-.906l5.165-.755a2.122 2.122 0 0 0 1.597-1.16z"/></svg>
    </span>
  </div>
</template>

<?php $__env->stopSection(); ?>


<?php $__env->startSection('scripts'); ?>
<script>window.GM_HERO_SECTION = <?php echo json_encode($heroSection, 15, 512) ?>; window.GM_HERO_TICKER = <?php echo json_encode($heroTicker, 15, 512) ?>; window.GM_HERO_STATS = <?php echo json_encode($heroStats, 15, 512) ?>;</script>
<script src="<?php echo e(asset('gazamarket/js/prices-api.js')); ?>" defer></script>
<script src="<?php echo e(asset('gazamarket/js/home.js')); ?>" defer></script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('gazamarket.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\wamp64\www\gaza-market\resources\views/gazamarket/home.blade.php ENDPATH**/ ?>