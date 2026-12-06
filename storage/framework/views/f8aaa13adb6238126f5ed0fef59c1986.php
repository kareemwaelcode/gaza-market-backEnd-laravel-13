

<?php $__env->startSection('title', 'المنتجات والأسعار'); ?>
<?php $__env->startSection('page', 'prices'); ?>

<?php $__env->startSection('content'); ?>

        <div class="page-head">
          <div>
            <div class="breadcrumb">سوق غزة <span class="sep">/</span> <span class="current">المنتجات والأسعار</span></div>
            <div class="page-title">المنتجات والأسعار</div>
            <div class="page-subtitle" id="product-usage-counter" style="display:none;"></div>
          </div>
          <div class="page-actions">
            <button type="button" class="btn btn-ghost" data-action="open-product-category-panel">
              <i data-lucide="folder-plus" class="icon"></i> التصنيفات
              <span class="btn-count" id="product-cat-btn-count">0</span>
            </button>
            <button type="button" class="btn btn-primary" data-action="open-product-item-add">
              <i data-lucide="plus" class="icon"></i> إضافة منتج
            </button>
          </div>
        </div>

        <div class="stat-grid">
          <div class="card stat-card">
            <div class="icon-wrap brand"><i data-lucide="layers" class="icon"></i></div>
            <div><div class="value" id="product-stat-total">0</div><div class="label">إجمالي المنتجات</div></div>
          </div>
          <div class="card stat-card">
            <div class="icon-wrap blue"><i data-lucide="badge-check" class="icon"></i></div>
            <div><div class="value" id="product-stat-available">0</div><div class="label">منتجات متوفرة</div></div>
          </div>
          <div class="card stat-card">
            <div class="icon-wrap amber"><i data-lucide="folder" class="icon"></i></div>
            <div><div class="value" id="product-stat-categories">0</div><div class="label">التصنيفات</div></div>
          </div>
          <div class="card stat-card">
            <div class="icon-wrap red"><i data-lucide="ban" class="icon"></i></div>
            <div><div class="value" id="product-stat-unavailable">0</div><div class="label">منتجات غير متوفرة حالياً</div></div>
          </div>
        </div>

        <div id="product-data-wrap" style="display:none;">
          <div class="card card-pad">
            <div class="card-header menu-card-header">
              <div>
                <h3>قائمة المنتجات</h3>
                <div class="sub">المنتجات والأسعار التي يراها الزوار عند تصفح متجرك</div>
              </div>
              <div class="menu-search">
                <input type="search" id="product-search-input" placeholder="ابحث عن منتج...">
                <i data-lucide="search" class="icon"></i>
              </div>
            </div>

            <div class="table-wrap">
              <table class="data-table menu-table">
                <thead>
                  <tr>
                    <th>المنتج</th>
                    <th>التصنيف</th>
                    <th>السعر</th>
                    <th>الحالة</th>
                    <th></th>
                  </tr>
                </thead>
                <tbody id="product-table-body"></tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="card card-pad empty-state" id="product-empty-state">
          <i data-lucide="shopping-bag" class="icon"></i>
          <div class="title">لا توجد منتجات بعد</div>
          <div class="sub">أضف أول منتج بمتجرك ليظهر للزوار</div>
        </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('slots'); ?>
  <div id="product-category-slot"></div>
  <div id="product-item-edit-slot"></div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
  <script src="<?php echo e(asset('gazaMarket/js/dashboard/pages/extra-fields.js')); ?>" defer></script>
  <script src="<?php echo e(asset('gazaMarket/js/dashboard/pages/prices.js')); ?>" defer></script>
<?php $__env->stopPush(); ?>
<?php echo $__env->make('user-dashboard.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\wamp64\www\gaza-market\resources\views/user-dashboard/prices.blade.php ENDPATH**/ ?>