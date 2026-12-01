

<?php $__env->startSection('title', 'الخدمات'); ?>
<?php $__env->startSection('page', 'services'); ?>

<?php $__env->startSection('content'); ?>

        <div class="page-head">
          <div>
            <div class="breadcrumb">سوق غزة <span class="sep">/</span> <span class="current" data-store-type-copy="servicesPageTitle">الخدمات</span></div>
            <div class="page-title" data-store-type-copy="servicesPageTitle">الخدمات</div>
            <div class="page-subtitle" id="service-usage-counter" style="display:none;"></div>
          </div>
          <div class="page-actions">
            <button type="button" class="btn btn-ghost" data-action="open-service-category-panel">
              <i data-lucide="folder-plus" class="icon"></i> التصنيفات
              <span class="btn-count" id="service-cat-btn-count">0</span>
            </button>
            <button type="button" class="btn btn-primary" data-action="open-service-item-add">
              <i data-lucide="plus" class="icon"></i> إضافة خدمة
            </button>
          </div>
        </div>

        <div class="stat-grid">
          <div class="card stat-card">
            <div class="icon-wrap brand"><i data-lucide="wrench" class="icon"></i></div>
            <div><div class="value" id="service-stat-total">0</div><div class="label">إجمالي الخدمات</div></div>
          </div>
          <div class="card stat-card">
            <div class="icon-wrap amber"><i data-lucide="folder" class="icon"></i></div>
            <div><div class="value" id="service-stat-categories">0</div><div class="label">التصنيفات</div></div>
          </div>
        </div>

        <div id="service-data-wrap" style="display:none;">
          <div class="card card-pad">
            <div class="card-header menu-card-header">
              <div>
                <h3>خدماتك المعروضة</h3>
                <div class="sub">الخدمات التي يطّلع عليها الزوار عند تصفح متجرك</div>
              </div>
              <div class="menu-search">
                <input type="search" id="service-search-input" placeholder="ابحث عن خدمة...">
                <i data-lucide="search" class="icon"></i>
              </div>
            </div>

            <div class="table-wrap">
              <table class="data-table menu-table">
                <thead>
                  <tr>
                    <th>الخدمة</th>
                    <th>التصنيف</th>
                    <th>السعر</th>
                    <th></th>
                  </tr>
                </thead>
                <tbody id="service-table-body"></tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="card card-pad empty-state" id="service-empty-state">
          <i data-lucide="wrench" class="icon"></i>
          <div class="title">لم تُضِف أي خدمة بعد</div>
          <div class="sub" data-store-type-copy="servicesEmptyText">أضف خدمة مثل التركيب أو الضمان ليطّلع عليها الزوار قبل زيارتك</div>
        </div>

        <div class="section-title" id="service-suggestions-title" style="display:none;">أفكار خدمات شائعة لنشاطك</div>
        <div class="quick-grid" id="service-suggestions-grid"></div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('slots'); ?>
  <div id="service-category-slot"></div>
  <div id="service-item-edit-slot"></div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
  <script src="<?php echo e(asset('gazaMarket/js/dashboard/pages/extra-fields.js')); ?>" defer></script>
  <script src="<?php echo e(asset('gazaMarket/js/dashboard/pages/services.js')); ?>" defer></script>
<?php $__env->stopPush(); ?>
<?php echo $__env->make('user-dashboard.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\wamp64\www\gaza-market\resources\views\user-dashboard\services.blade.php ENDPATH**/ ?>