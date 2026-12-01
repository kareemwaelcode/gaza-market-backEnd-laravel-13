

<?php $__env->startSection('title', 'Market'); ?>

<?php $__env->startSection('styles'); ?>

<?php $__env->stopSection(); ?>


<?php $__env->startSection('content'); ?>

<div class="page-layout">
  <div class="row g-3 align-items-start">

    <div class="col-12 col-lg-2 sidebar-col sidebar-col--left order-2 order-lg-1">
      <div class="surface mb-card">
        <div class="surface__title">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-circle-small-icon lucide-circle-small menu"><circle cx="12" cy="12" r="6"/></svg>
          <span data-i18n="sidebar.menu">Menu</span>
        </div>

        <nav class="sidebar-nav" aria-label="Sidebar navigation">
          <?php $__currentLoopData = array_filter($navItems, fn ($item) => $item['navigation_item_is_desktop']); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <a href="<?php echo e($item['navigation_item_url'] ?: '#'); ?>"
               class="<?php echo \Illuminate\Support\Arr::toCssClasses(['sidebar-nav__link', 'sidebar-nav__link--'.$item['navigation_item_slug'], 'active' => $item['navigation_item_slug'] === 'market']); ?>"
               <?php if($item['navigation_item_slug'] === 'market'): ?> aria-current="page" <?php endif; ?>>
              <?php echo e(\App\Support\NavigationMenu::icon($item['navigation_item_icon'], 16)); ?>

              <span data-name-ar="<?php echo e($item['navigation_item_name_ar']); ?>" data-name-en="<?php echo e($item['navigation_item_name_en']); ?>"><?php echo e($item['navigation_item_name_ar']); ?></span>
              <?php if($item['navigation_item_is_coming_soon']): ?>
                <span class="sidebar-nav__badge" data-i18n="sidebar.soon">قريباً</span>
              <?php endif; ?>
            </a>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </nav>
      </div>
    </div>

    <main class="col-12 col-lg-10 order-1 order-lg-2" id="marketMain">
      <section class="places-page market-page" aria-labelledby="marketTitle">
        <h1 class="visually-hidden" id="marketTitle" data-i18n="market.title">Market</h1>

        <div class="market-head">
          <div class="market-tabs" id="marketTabs" role="group" aria-label="Market sections">
            <button type="button" class="market-tab is-active" data-market-tab="all" aria-pressed="true">
              <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/></svg>
              <span data-i18n="market.tabAll">All ads</span>
            </button>
            <button type="button" class="market-tab" data-market-tab="saved" aria-pressed="false">
              <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 9.5a5.5 5.5 0 0 1 9.591-3.676.56.56 0 0 0 .818 0A5.49 5.49 0 0 1 22 9.5c0 2.29-1.5 4-3 5.5l-5.492 5.313a2 2 0 0 1-3 .019L5 15c-1.5-1.5-3-3.2-3-5.5"/></svg>
              <span data-i18n="market.tabSaved">Saved</span>
            </button>
          </div>

          <button type="button" class="market-add" id="marketAdd">
            <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
            <span data-i18n="market.addAd">Post an ad</span>
          </button>
        </div>

        <div class="places-filters" id="marketFilters" role="toolbar" aria-label="Market filters">
          <button type="button" class="places-chip is-active" id="marketAll" data-market-all aria-pressed="true">
            <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
            <span data-i18n="places.filterAll">All</span>
          </button>

          <div class="dropdown">
            <button type="button" class="places-chip places-chip--menu" id="marketCategoryBtn" data-bs-toggle="dropdown" aria-expanded="false" aria-haspopup="true">
              <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/></svg>
              <span id="marketCategoryLabel">Category</span>
              <svg class="places-icon places-chip__chev" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg>
            </button>
            <ul class="dropdown-menu places-menu" aria-labelledby="marketCategoryBtn">
              <li><button type="button" class="dropdown-item" data-market-category="all" data-i18n="market.allCategories">All categories</button></li>
            </ul>
          </div>

          <div class="dropdown">
            <button type="button" class="places-chip places-chip--menu" id="marketRegionBtn" data-bs-toggle="dropdown" aria-expanded="false" aria-haspopup="true">
              <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/></svg>
              <span id="marketRegionLabel">All regions</span>
              <svg class="places-icon places-chip__chev" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg>
            </button>
            <ul class="dropdown-menu places-menu" id="marketRegionMenu" aria-labelledby="marketRegionBtn"></ul>
          </div>

          <div class="dropdown">
            <button type="button" class="places-chip places-chip--menu" id="marketConditionBtn" data-bs-toggle="dropdown" aria-expanded="false" aria-haspopup="true">
              <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
              <span id="marketConditionLabel">Condition</span>
              <svg class="places-icon places-chip__chev" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg>
            </button>
            <ul class="dropdown-menu places-menu" aria-labelledby="marketConditionBtn">
              <li><button type="button" class="dropdown-item" data-market-condition="all" data-i18n="market.allConditions">All conditions</button></li>
              <li><button type="button" class="dropdown-item" data-market-condition="new" data-i18n="addListing.new">New</button></li>
              <li><button type="button" class="dropdown-item" data-market-condition="used" data-i18n="addListing.used">Used</button></li>
              <li><button type="button" class="dropdown-item" data-market-condition="urgent" data-i18n="addListing.urgent">Urgent</button></li>
            </ul>
          </div>

          <button type="button" class="places-chip places-chip--clear" id="marketClear" data-market-all hidden>
            <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
          </button>

          <p class="places-count" id="marketCount" aria-live="polite"></p>
        </div>

        <div class="row g-3 places-skeleton market-skeleton" id="marketSkeleton" aria-hidden="true">
        <div class="col-12 col-sm-6 col-lg-4 col-xxl-3">
          <div class="places-card places-card--skeleton market-card">
            <div class="places-card__media"></div>
            <div class="places-card__body">
              <span class="places-skel places-skel--chip"></span>
              <span class="places-skel places-skel--title"></span>
              <span class="places-skel market-skel--price"></span>
              <span class="places-skel places-skel--line"></span>
            </div>
          </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-4 col-xxl-3">
          <div class="places-card places-card--skeleton market-card">
            <div class="places-card__media"></div>
            <div class="places-card__body">
              <span class="places-skel places-skel--chip"></span>
              <span class="places-skel places-skel--title"></span>
              <span class="places-skel market-skel--price"></span>
              <span class="places-skel places-skel--line"></span>
            </div>
          </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-4 col-xxl-3">
          <div class="places-card places-card--skeleton market-card">
            <div class="places-card__media"></div>
            <div class="places-card__body">
              <span class="places-skel places-skel--chip"></span>
              <span class="places-skel places-skel--title"></span>
              <span class="places-skel market-skel--price"></span>
              <span class="places-skel places-skel--line"></span>
            </div>
          </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-4 col-xxl-3">
          <div class="places-card places-card--skeleton market-card">
            <div class="places-card__media"></div>
            <div class="places-card__body">
              <span class="places-skel places-skel--chip"></span>
              <span class="places-skel places-skel--title"></span>
              <span class="places-skel market-skel--price"></span>
              <span class="places-skel places-skel--line"></span>
            </div>
          </div>
        </div>
        </div>

        <div class="row g-3 places-grid market-grid" id="marketGrid" aria-busy="true"></div>

        <div class="places-more" id="marketMore" hidden>
          <button type="button" class="places-more__btn" id="marketMoreBtn">
            <span id="marketMoreLabel">Show more</span>
            <svg class="places-icon places-chip__chev" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg>
          </button>
        </div>

        <div class="places-state" id="marketState" hidden>
          <span class="places-state__icon" aria-hidden="true">
            <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><use href="#gm-i-shopping-bag"/></svg>
          </span>
          <h2 class="places-state__title" id="marketStateTitle"></h2>
          <p class="places-state__sub" id="marketStateSub"></p>
          <button type="button" class="places-state__add" id="marketStateAdd" hidden data-i18n="market.addAd">Post an ad</button>
          <button type="button" class="places-state__add" id="marketLogin" hidden data-i18n="market.loginBtn">Log in</button>
          <button type="button" class="places-state__add" id="marketBrowse" hidden data-i18n="market.browseAll">Browse all ads</button>
          <button type="button" class="places-state__reset" id="marketReset" hidden data-i18n="market.clearFilters">Clear filters</button>
          <button type="button" class="places-state__reset" id="marketRetry" hidden data-i18n="market.retry">Try again</button>
        </div>

      </section>
    </main>

  </div>
</div>

<?php ($mobileItems = array_values(array_filter($navItems, fn ($item) => $item['navigation_item_is_mobile']))); ?>
<?php ($half = (int) ceil(count($mobileItems) / 2)); ?>
<nav class="bottom-nav" aria-label="Mobile navigation">
  <?php $__currentLoopData = array_slice($mobileItems, 0, $half); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <a href="<?php echo e($item['navigation_item_url'] ?: '#'); ?>"
       class="<?php echo \Illuminate\Support\Arr::toCssClasses(['bottom-nav__link', 'bottom-nav__link--'.$item['navigation_item_slug'], 'active' => $item['navigation_item_slug'] === 'market']); ?>"
       <?php if($item['navigation_item_slug'] === 'market'): ?> aria-current="page" <?php endif; ?>>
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
       class="<?php echo \Illuminate\Support\Arr::toCssClasses(['bottom-nav__link', 'bottom-nav__link--'.$item['navigation_item_slug'], 'active' => $item['navigation_item_slug'] === 'market']); ?>"
       <?php if($item['navigation_item_slug'] === 'market'): ?> aria-current="page" <?php endif; ?>>
      <?php echo e(\App\Support\NavigationMenu::icon($item['navigation_item_icon'], 20)); ?>

      <span data-name-ar="<?php echo e($item['navigation_item_name_ar']); ?>" data-name-en="<?php echo e($item['navigation_item_name_en']); ?>"><?php echo e($item['navigation_item_name_ar']); ?></span>
      <?php if($item['navigation_item_is_coming_soon']): ?>
        <span class="bottom-nav__badge" data-i18n="sidebar.soon">قريباً</span>
      <?php endif; ?>
    </a>
  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</nav>
<?php $__env->stopSection(); ?>


<?php $__env->startSection('scripts'); ?>
<script src="<?php echo e(asset('gazamarket/js/market.js')); ?>" defer></script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('gazamarket.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\wamp64\www\gaza-market\resources\views/gazamarket/market.blade.php ENDPATH**/ ?>