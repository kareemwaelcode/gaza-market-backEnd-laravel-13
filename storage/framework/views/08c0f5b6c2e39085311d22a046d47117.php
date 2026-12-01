

<?php $__env->startSection('title', 'الطاولات'); ?>
<?php $__env->startSection('page', 'tables'); ?>

<?php $__env->startSection('content'); ?>

        <div class="page-head">
          <div>
            <div class="breadcrumb">سوق غزة <span class="sep">/</span> <span class="current">الطاولات</span></div>
            <div class="page-title">الطاولات</div>
            <div class="page-subtitle">حدد عدد طاولات نشاطك وحالتها ليختار الزبون منها عند الحجز</div>
            <div class="page-subtitle" id="tbl-usage-counter" style="display:none;"></div>
            <div class="page-subtitle" id="tbl-hidden-note" style="display:none;"></div>
          </div>
          <div class="page-actions">
            <button type="button" class="btn btn-primary btn-pill" data-action="open-table-add">
              <i data-lucide="plus" class="icon"></i> طاولة جديدة
            </button>
          </div>
        </div>

        <div class="stat-grid stat-grid--3">
          <div class="stat-card stat-card--plain">
            <div class="label">الإجمالي</div>
            <div class="value" id="tbl-stat-total">0</div>
          </div>
          <div class="stat-card stat-card--plain">
            <div class="label">متاحة</div>
            <div class="value" id="tbl-stat-available" style="color:var(--db-accent-text);">0</div>
          </div>
          <div class="stat-card stat-card--plain">
            <div class="label">مستخدمة</div>
            <div class="value" id="tbl-stat-occupied" style="color:var(--db-red-text);">0</div>
          </div>
        </div>

        <div class="card card-pad empty-state" id="tbl-state" role="status" aria-live="polite">
          <div id="tbl-state-icon"></div>
          <div class="title" id="tbl-state-title">جاري تحميل الطاولات...</div>
          <div class="sub" id="tbl-state-sub"></div>
          <button type="button" class="btn btn-ghost btn-sm" id="tbl-state-retry" data-action="retry-tables" style="display:none;margin-top:12px;">
            <i data-lucide="refresh-cw" class="icon" style="width:16px;height:16px;margin:0;"></i> جرّب مرة ثانية
          </button>
        </div>

        <div id="tbl-data-wrap" style="display:none;">

          <div class="card card-pad" id="tbl-table-card">
            <div class="table-wrap" id="tbl-table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>الطاولة</th>
                    <th>عدد الكراسي</th>
                    <th>الحالة</th>
                    <th>إجراءات</th>
                  </tr>
                </thead>
                <tbody id="tbl-table-body"></tbody>
              </table>
            </div>
          </div>

          <div class="sub-cards-wrap" id="tbl-cards-wrap"></div>

        </div>

        <div class="card card-pad empty-state" id="tbl-empty-state" style="display:none;">
          <i data-lucide="armchair" class="icon"></i>
          <div class="title">لا يوجد طاولات مُضافة بعد</div>
          <div class="sub">
            <a href="#" data-action="open-table-add">أضف طاولات نشاطك ليقدر الزوار يحجزوا منها</a>
          </div>
        </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('slots'); ?>
  <div id="table-edit-slot"></div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
  <script src="<?php echo e(asset('gazaMarket/js/dashboard/booking-api.js')); ?>" defer></script>
  <script src="<?php echo e(asset('gazaMarket/js/dashboard/pages/tables.js')); ?>" defer></script>
<?php $__env->stopPush(); ?>
<?php echo $__env->make('user-dashboard.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\wamp64\www\gaza-market\resources\views\user-dashboard\tables.blade.php ENDPATH**/ ?>