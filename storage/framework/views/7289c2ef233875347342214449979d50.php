

<?php $__env->startSection('title', 'Market-details'); ?>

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

    <main class="col-12 col-lg-10 order-1 order-lg-2" id="marketDetailsMain">
      <section class="places-page market-details" id="marketDetails" aria-labelledby="marketDetailsTitle" aria-busy="true">
        <a href="<?php echo e(route('gazamarket.market')); ?>" class="market-details__back" id="marketBack">
          <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
          <span data-i18n="marketDetails.back">Back to market</span>
        </a>

        <div class="market-details__skeleton" id="marketDetailsSkeleton" aria-hidden="true">
          <div class="market-details__layout">
            <div class="places-skel market-details__skel-stage"></div>
            <div class="market-details__panel">
              <span class="places-skel places-skel--chip"></span>
              <span class="places-skel places-skel--title"></span>
              <span class="places-skel market-skel--price"></span>
              <span class="places-skel places-skel--line"></span>
              <span class="places-skel places-skel--line"></span>
            </div>
          </div>
        </div>

        <article class="market-details__body" id="marketDetailsBody" hidden>
          <div class="market-details__pending" id="marketPending" role="status" hidden>
            <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
            <div>
              <strong data-i18n="marketDetails.pendingTitle">Under review</strong>
              <span data-i18n="marketDetails.pendingNote">Your ad is under review; once approved, it will appear on the marketplace.</span>
            </div>
          </div>

          <div class="market-details__layout">
            <div class="market-gallery" id="marketGallery" role="group" aria-roledescription="carousel">
              <div class="market-gallery__stage" id="marketStage" tabindex="0">
                <span class="market-gallery__ph" id="marketPh">
                  <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
                  <span id="marketPhText"></span>
                </span>
                <img class="market-gallery__img" id="marketStageImg" alt="" width="800" height="600" decoding="async" fetchpriority="high" hidden />
                <button type="button" class="market-gallery__nav market-gallery__nav--prev" id="marketPrev" hidden><svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m15 18-6-6 6-6"/></svg></button>
                <button type="button" class="market-gallery__nav market-gallery__nav--next" id="marketNext" hidden><svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m9 18 6-6-6-6"/></svg></button>
                <span class="market-gallery__count" id="marketCounter" aria-live="polite" hidden></span>
              </div>
              <div class="market-gallery__thumbs" id="marketThumbs" hidden></div>
            </div>

            <div class="market-details__panel">
              <div class="market-details__chips">
                <span class="market-details__cond" id="marketCond"></span>
                <span class="market-details__cat" id="marketCat"></span>
                <span class="market-details__private" id="marketPrivate" hidden>
                  <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/></svg>
                  <span data-i18n="marketDetails.private">Not visible to the public</span>
                </span>
              </div>
              <h1 class="market-details__title" id="marketDetailsTitle"></h1>
              <p class="market-details__price">
                <span class="market-details__amount" id="marketAmount"></span>
                <span class="market-card__nego" id="marketNego" data-i18n="addListing.negotiable" hidden>Negotiable</span>
              </p>

              <ul class="market-details__facts">
                <li>
                  <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/></svg>
                  <span class="market-details__fact-label" data-i18n="marketDetails.region">Region</span>
                  <span class="market-details__fact-value" id="marketRegion"></span>
                </li>
                <li>
                  <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                  <span class="market-details__fact-label" data-i18n="marketDetails.posted">Posted</span>
                  <span class="market-details__fact-value" id="marketPosted"></span>
                </li>
              </ul>

              <div class="market-details__actions">
                <div class="market-details__contact market-details__contact--call" id="marketCallGroup" hidden>
                  <a class="market-details__btn market-details__btn--call" id="marketCall" href="#" hidden>
                    <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"/></svg>
                    <span data-i18n="marketDetails.call">Call</span>
                    <bdi class="market-details__num" id="marketCallNum"></bdi>
                  </a>
                  <button type="button" class="market-details__copy" id="marketCopyCall">
                    <svg class="places-icon market-details__copy-ico market-details__copy-ico--idle" xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>
                    <svg class="places-icon market-details__copy-ico market-details__copy-ico--done" xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 6 9 17l-5-5"/></svg>
                    <span data-copy-label aria-live="polite" data-i18n="marketDetails.copy">Copy</span>
                  </button>
                </div>
                <div class="market-details__contact market-details__contact--wa" id="marketWaGroup" hidden>
                  <a class="market-details__btn market-details__btn--wa" id="marketWa" href="#" target="_blank" rel="noopener noreferrer" hidden>
                    <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg>
                    <span data-i18n="marketDetails.whatsapp">WhatsApp</span>
                  </a>
                  <button type="button" class="market-details__copy" id="marketCopyWa">
                    <svg class="places-icon market-details__copy-ico market-details__copy-ico--idle" xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>
                    <svg class="places-icon market-details__copy-ico market-details__copy-ico--done" xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 6 9 17l-5-5"/></svg>
                    <span data-copy-label aria-live="polite" data-i18n="marketDetails.copy">Copy</span>
                  </button>
                </div>
              </div>

              <div class="market-details__tools">
                <button type="button" class="market-details__tool" id="marketSave" aria-pressed="false">
                  <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 9.5a5.5 5.5 0 0 1 9.591-3.676.56.56 0 0 0 .818 0A5.49 5.49 0 0 1 22 9.5c0 2.29-1.5 4-3 5.5l-5.492 5.313a2 2 0 0 1-3 .019L5 15c-1.5-1.5-3-3.2-3-5.5"/></svg>
                  <span id="marketSaveText"></span>
                </button>
                <button type="button" class="market-details__tool" id="marketShare">
                  <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" x2="15.42" y1="13.51" y2="17.49"/><line x1="15.41" x2="8.59" y1="6.51" y2="10.49"/></svg>
                  <span data-i18n="marketDetails.share">Share</span>
                </button>
              </div>

              <div class="market-details__tools" id="marketOwner" hidden>
                <button type="button" class="market-details__tool" id="marketEdit" hidden>
                  <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z"/><path d="m15 5 4 4"/></svg>
                  <span data-i18n="marketDetails.edit">Edit</span>
                </button>
                <button type="button" class="market-details__tool market-details__tool--danger" id="marketDelete" hidden>
                  <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
                  <span data-i18n="marketDetails.delete">Delete</span>
                </button>
                <button type="button" class="market-details__tool" id="marketSold" hidden>
                  <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                  <span data-i18n="marketDetails.sold">Mark as sold</span>
                </button>
              </div>

              <section class="market-details__desc" aria-labelledby="marketDescTitle">
                <h2 class="market-details__desc-title" id="marketDescTitle" data-i18n="marketDetails.description">Description</h2>
                <p class="market-details__text" id="marketDesc"></p>
              </section>

              <div class="market-seller">
                <span class="market-seller__avatar" id="marketSellerAvatar" aria-hidden="true"></span>
                <div class="market-seller__info">
                  <span class="market-seller__label" data-i18n="marketDetails.seller">Seller</span>
                  <strong class="market-seller__name" id="marketSellerName"></strong>
                  <span class="market-seller__since" id="marketSellerSince" hidden></span>
                </div>
              </div>
            </div>
          </div>
        </article>

        <div class="places-state" id="marketDetailsState" hidden>
          <span class="places-state__icon" aria-hidden="true">
            <svg class="places-icon" xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
          </span>
          <h2 class="places-state__title" id="marketDetailsStateTitle"></h2>
          <p class="places-state__sub" id="marketDetailsStateSub"></p>
          <button type="button" class="places-state__add" id="marketDetailsRetry" data-i18n="market.retry" hidden>Try again</button>
          <a class="places-state__reset" href="<?php echo e(route('gazamarket.market')); ?>" data-i18n="market.browseAll">Browse all ads</a>
        </div>

        <section class="market-details__similar" id="marketSimilar" aria-labelledby="marketSimilarTitle" hidden>
          <h2 class="market-details__heading" id="marketSimilarTitle" data-i18n="marketDetails.similar">Similar ads</h2>
          <div class="row g-3 places-grid market-grid" id="marketSimilarGrid"></div>
        </section>

        <div class="market-details__toast" id="marketToast" role="status" aria-live="polite" hidden></div>
      </section>
    </main>

  </div>
</div>

<div class="modal fade" id="marketConfirmModal" tabindex="-1" aria-labelledby="marketConfirmTitle" aria-hidden="true" role="dialog">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content p-3 text-center">
      <div class="mb-2">
        <svg id="marketConfirmIconDelete" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" hidden>
          <path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
        </svg>
        <svg id="marketConfirmIconSold" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" hidden>
          <circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>
        </svg>
      </div>
      <h2 class="h5" id="marketConfirmTitle"></h2>
      <p id="marketConfirmDesc" class="mb-3"></p>
      <p id="marketConfirmErr" class="text-danger" role="alert" hidden></p>
      <div class="d-flex gap-2 justify-content-center">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal" data-i18n="marketDetails.cancel">إلغاء</button>
        <button type="button" class="btn btn-primary" id="marketConfirmYes"></button>
      </div>
    </div>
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
<script src="<?php echo e(asset('gazamarket/js/market-details.js')); ?>" defer></script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('gazamarket.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\wamp64\www\gaza-market\resources\views\gazamarket\market-details.blade.php ENDPATH**/ ?>