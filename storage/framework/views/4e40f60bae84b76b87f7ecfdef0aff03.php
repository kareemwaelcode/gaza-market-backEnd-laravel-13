<?php $__env->startSection('title', 'المنيو'); ?>
<?php $__env->startSection('page', 'menu'); ?>

<?php $__env->startSection('content'); ?>

        <div class="page-head">
          <div>
            <div class="breadcrumb">سوق غزة <span class="sep">/</span> <span class="current">المنيو</span></div>
            <div class="page-title">المنيو</div>
            <div class="page-subtitle" id="menu-usage-counter" style="display:none;"></div>
          </div>
          <div class="page-actions">
            <button type="button" class="btn btn-ghost" data-action="open-menu-category-panel">
              <i data-lucide="folder-plus" class="icon"></i> التصنيفات
              <span class="btn-count" id="menu-cat-btn-count">0</span>
            </button>
            <button type="button" class="btn btn-primary" data-action="open-menu-item-add">
              <i data-lucide="plus" class="icon"></i> إضافة صنف
            </button>
          </div>
        </div>

        <div class="stat-grid">
          <div class="card stat-card">
            <div class="icon-wrap brand"><i data-lucide="layers" class="icon"></i></div>
            <div><div class="value" id="menu-stat-total">0</div><div class="label">إجمالي الأصناف</div></div>
          </div>
          <div class="card stat-card">
            <div class="icon-wrap blue"><i data-lucide="badge-check" class="icon"></i></div>
            <div><div class="value" id="menu-stat-available">0</div><div class="label">أصناف متاحة</div></div>
          </div>
          <div class="card stat-card">
            <div class="icon-wrap amber"><i data-lucide="folder" class="icon"></i></div>
            <div><div class="value" id="menu-stat-categories">0</div><div class="label">التصنيفات</div></div>
          </div>
          <div class="card stat-card">
            <div class="icon-wrap red"><i data-lucide="ban" class="icon"></i></div>
            <div><div class="value" id="menu-stat-unavailable">0</div><div class="label">أصناف غير متاحة حالياً</div></div>
          </div>
        </div>

        <div id="menu-data-wrap" style="display:none;">
          <div class="card card-pad">
            <div class="card-header menu-card-header">
              <div>
                <h3>أصناف المنيو</h3>
                <div class="sub">الأصناف والأسعار التي يراها الزوار عند تصفح صفحتك</div>
              </div>
              <div class="menu-search">
                <input type="search" id="menu-search-input" placeholder="ابحث عن صنف...">
                <i data-lucide="search" class="icon"></i>
              </div>
            </div>

            <div class="table-wrap">
              <table class="data-table menu-table">
                <thead>
                  <tr>
                    <th>الصنف</th>
                    <th>التصنيف</th>
                    <th>السعر</th>
                    <th>الحالة</th>
                    <th></th>
                  </tr>
                </thead>
                <tbody id="menu-table-body"></tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="card card-pad empty-state" id="menu-empty-state">
          <i data-lucide="utensils" class="icon"></i>
          <div class="title">لا توجد أصناف بعد</div>
          <div class="sub">أضف أول صنف بمنيو نشاطك ليظهر للزوار</div>
        </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('slots'); ?>
  <div id="menu-category-slot"></div>
  <div id="menu-item-edit-slot"></div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
  <script src="<?php echo e(asset('gazaMarket/js/dashboard/pages/dashboard-menu.js')); ?>" defer></script>
<?php $__env->stopPush(); ?>
<?php echo $__env->make('user-dashboard.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\wamp64\www\gaza-market\resources\views/user-dashboard/dashboard-menu.blade.php ENDPATH**/ ?>