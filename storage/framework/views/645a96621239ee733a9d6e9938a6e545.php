

<?php $__env->startSection('title', 'Places'); ?>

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
               class="<?php echo \Illuminate\Support\Arr::toCssClasses(['sidebar-nav__link', 'sidebar-nav__link--'.$item['navigation_item_slug'], 'active' => $item['navigation_item_slug'] === 'places']); ?>"
               <?php if($item['navigation_item_slug'] === 'places'): ?> aria-current="page" <?php endif; ?>>
              <?php echo e(\App\Support\NavigationMenu::icon($item['navigation_item_icon'], 16)); ?>

              <span data-name-ar="<?php echo e($item['navigation_item_name_ar']); ?>" data-name-en="<?php echo e($item['navigation_item_name_en']); ?>"><?php echo e($item['navigation_item_name_ar']); ?></span>
              <?php if($item['navigation_item_is_coming_soon']): ?>
                <span class="sidebar-nav__badge" data-i18n="sidebar.soon">قريباً</span>
              <?php endif; ?>
            </a>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </nav>
      </div>
      <div class="surface mb-card places-popular">
        <div class="surface__title">
          <span data-i18n="places.popularTypes">Places popular types</span>
        </div>
        <div class="places-popular__list">
          <button type="button" class="places-popular__item" data-places-type="cafe">
            <svg class="places-popular__icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M10 2v2"/><path d="M14 2v2"/><path d="M16 8a1 1 0 0 1 1 1v8a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V9a1 1 0 0 1 1-1h14a4 4 0 1 1 0 8h-1"/><path d="M6 2v2"/></svg>
            <span data-i18n="places.filterCafes">Cafes</span>
          </button>
          <button type="button" class="places-popular__item" data-places-type="restaurant">
            <svg class="places-popular__icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/></svg>
            <span data-i18n="places.filterRestaurants">Restaurants</span>
          </button>
          <button type="button" class="places-popular__item" data-places-type="workspace">
            <svg class="places-popular__icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M18 5a2 2 0 0 1 2 2v8.526a2 2 0 0 0 .212.897l1.068 2.127a1 1 0 0 1-.9 1.45H3.62a1 1 0 0 1-.9-1.45l1.068-2.127A2 2 0 0 0 4 15.526V7a2 2 0 0 1 2-2z"/><path d="M20.054 15.987H3.946"/></svg>
            <span data-i18n="places.filterWorkspaces">Workspaces</span>
          </button>
        </div>
      </div>
    </div>

    <main class="col-12 col-lg-10 order-1 order-lg-2" id="placesMain">
      <section class="places-page" aria-labelledby="placesTitle">
        <h1 class="visually-hidden" id="placesTitle" data-i18n="places.title">Places</h1>

        <div class="places-filters" role="toolbar" aria-label="Places filters">
          <button type="button" class="places-chip is-active" data-places-all aria-pressed="true">
            <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/></svg>
            <span data-i18n="places.filterAll">All</span>
          </button>

          <div class="dropdown">
            <button type="button" class="places-chip places-chip--menu" id="placesTypeBtn" data-bs-toggle="dropdown" aria-expanded="false" aria-haspopup="true">
              <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M8.3 10a.7.7 0 0 1-.626-1.079L11.4 3a.7.7 0 0 1 1.198-.043L16.3 8.9a.7.7 0 0 1-.572 1.1Z"/><rect x="3" y="14" width="7" height="7" rx="1"/><circle cx="17.5" cy="17.5" r="3.5"/></svg>
              <span id="placesTypeLabel">Category</span>
              <svg class="places-icon places-chip__chev" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg>
            </button>
            <ul class="dropdown-menu places-menu" aria-labelledby="placesTypeBtn">
              <li><button type="button" class="dropdown-item" data-places-type="all" data-i18n="places.allTypes">All types</button></li>
              <li><button type="button" class="dropdown-item" data-places-type="restaurant" data-i18n="places.filterRestaurants">Restaurants</button></li>
              <li><button type="button" class="dropdown-item" data-places-type="cafe" data-i18n="places.filterCafes">Cafes</button></li>
              <li><button type="button" class="dropdown-item" data-places-type="restaurant-cafe" data-i18n="typeRestCafe">Restaurant &amp; Cafe</button></li>
              <li><button type="button" class="dropdown-item" data-places-type="workspace" data-i18n="places.filterWorkspaces">Workspaces</button></li>
              <li><button type="button" class="dropdown-item" data-places-type="store" data-i18n="places.filterStores">Stores</button></li>
            </ul>
          </div>

          <div class="dropdown">
            <button type="button" class="places-chip places-chip--menu" id="placesRegionBtn" data-bs-toggle="dropdown" aria-expanded="false" aria-haspopup="true">
              <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/></svg>
              <span id="placesRegionLabel">All regions</span>
              <svg class="places-icon places-chip__chev" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg>
            </button>
            <ul class="dropdown-menu places-menu" id="placesRegionMenu" aria-labelledby="placesRegionBtn"></ul>
          </div>

          <button type="button" class="places-chip" data-places-open aria-pressed="false">
            <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            <span data-i18n="places.filterOpen">Open only</span>
          </button>

          <button type="button" class="places-chip places-chip--clear" id="placesClear" data-places-all hidden>
            <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
          </button>

          <p class="places-count" id="placesCount" aria-live="polite"></p>
        </div>

        <div class="row g-3 places-skeleton" id="placesSkeleton" aria-hidden="true">
        <div class="col-12 col-sm-6 col-lg-4 col-xxl-3">
          <div class="places-card places-card--skeleton">
            <div class="places-card__media"></div>
            <div class="places-card__body">
              <span class="places-skel places-skel--chip"></span>
              <span class="places-skel places-skel--title"></span>
              <span class="places-skel places-skel--line"></span>
              <div class="places-card__actions">
                <span class="places-skel places-skel--btn"></span>
                <span class="places-skel places-skel--btn"></span>
              </div>
            </div>
          </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-4 col-xxl-3">
          <div class="places-card places-card--skeleton">
            <div class="places-card__media"></div>
            <div class="places-card__body">
              <span class="places-skel places-skel--chip"></span>
              <span class="places-skel places-skel--title"></span>
              <span class="places-skel places-skel--line"></span>
              <div class="places-card__actions">
                <span class="places-skel places-skel--btn"></span>
                <span class="places-skel places-skel--btn"></span>
              </div>
            </div>
          </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-4 col-xxl-3">
          <div class="places-card places-card--skeleton">
            <div class="places-card__media"></div>
            <div class="places-card__body">
              <span class="places-skel places-skel--chip"></span>
              <span class="places-skel places-skel--title"></span>
              <span class="places-skel places-skel--line"></span>
              <div class="places-card__actions">
                <span class="places-skel places-skel--btn"></span>
                <span class="places-skel places-skel--btn"></span>
              </div>
            </div>
          </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-4 col-xxl-3">
          <div class="places-card places-card--skeleton">
            <div class="places-card__media"></div>
            <div class="places-card__body">
              <span class="places-skel places-skel--chip"></span>
              <span class="places-skel places-skel--title"></span>
              <span class="places-skel places-skel--line"></span>
              <div class="places-card__actions">
                <span class="places-skel places-skel--btn"></span>
                <span class="places-skel places-skel--btn"></span>
              </div>
            </div>
          </div>
        </div>
        </div>

        <div class="row g-3 places-grid" id="placesGrid" aria-busy="true"></div>

        <div class="places-more" id="placesMore" hidden>
          <button type="button" class="places-more__btn" id="placesMoreBtn">
            <span id="placesMoreLabel">Show more</span>
            <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg>
          </button>
        </div>

        <div class="places-state" id="placesState" hidden>
          <span class="places-state__icon" aria-hidden="true">
            <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M15 21v-5a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v5"/><path d="M17.774 10.31a1.12 1.12 0 0 0-1.549 0 2.5 2.5 0 0 1-3.451 0 1.12 1.12 0 0 0-1.548 0 2.5 2.5 0 0 1-3.452 0 1.12 1.12 0 0 0-1.549 0 2.5 2.5 0 0 1-3.77-3.248l2.889-4.184A2 2 0 0 1 7 2h10a2 2 0 0 1 1.653.873l2.895 4.192a2.5 2.5 0 0 1-3.774 3.244"/><path d="M4 10.95V19a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8.05"/></svg>
          </span>
          <h2 class="places-state__title" id="placesStateTitle"></h2>
          <p class="places-state__sub" id="placesStateSub"></p>
          <a href="<?php echo e(route('gazamarket.add-store')); ?>" class="places-state__add" id="placesAdd" hidden data-i18n="places.emptyBtn">Add a place</a>
          <button type="button" class="places-state__reset" id="placesRetry" hidden data-i18n="places.retry">Try again</button>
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
       class="<?php echo \Illuminate\Support\Arr::toCssClasses(['bottom-nav__link', 'bottom-nav__link--'.$item['navigation_item_slug'], 'active' => $item['navigation_item_slug'] === 'places']); ?>"
       <?php if($item['navigation_item_slug'] === 'places'): ?> aria-current="page" <?php endif; ?>>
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
       class="<?php echo \Illuminate\Support\Arr::toCssClasses(['bottom-nav__link', 'bottom-nav__link--'.$item['navigation_item_slug'], 'active' => $item['navigation_item_slug'] === 'places']); ?>"
       <?php if($item['navigation_item_slug'] === 'places'): ?> aria-current="page" <?php endif; ?>>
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
<script src="<?php echo e(asset('gazamarket/js/gm-config.js')); ?>" defer></script>
<script src="<?php echo e(asset('gazamarket/js/places-api.js')); ?>" defer></script>
<script src="<?php echo e(asset('gazamarket/js/places.js')); ?>" defer></script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('gazamarket.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\wamp64\www\gaza-market\resources\views\gazamarket\places.blade.php ENDPATH**/ ?>