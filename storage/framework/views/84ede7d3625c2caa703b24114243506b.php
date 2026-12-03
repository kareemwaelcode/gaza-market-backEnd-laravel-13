

<?php $__env->startSection('title', 'المشتركين'); ?>
<?php $__env->startSection('page', 'subscribers'); ?>

<?php $__env->startSection('content'); ?>

        <div class="page-head">
          <div>
            <div class="page-title">المشتركين</div>
            <div class="page-subtitle">إدارة اشتراكات مساحتك — إضافة، تجديد، إلغاء</div>
          </div>
          <div class="page-actions">
            <button type="button" class="btn btn-primary btn-pill" data-action="open-subscriber-add">
              <i data-lucide="plus" class="icon"></i> مشترك
            </button>
          </div>
        </div>

        <div class="stat-grid stat-grid--3">
          <div class="stat-card stat-card--plain">
            <div class="label">منتهي</div>
            <div class="value" id="sub-stat-expired" style="color:var(--db-red-text);">0</div>
          </div>
          <div class="stat-card stat-card--plain">
            <div class="label">نشط</div>
            <div class="value" id="sub-stat-active" style="color:var(--db-accent-text);">0</div>
          </div>
          <div class="stat-card stat-card--plain">
            <div class="label">إجمالي</div>
            <div class="value" id="sub-stat-total">0</div>
          </div>
        </div>

        <div id="sub-data-wrap" style="display:none;">

          <div class="card card-pad" id="sub-table-card">
            <div class="table-wrap" id="sub-table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>المشترك</th>
                    <th>الواتساب</th>
                    <th>النوع</th>
                    <th>الانتهاء</th>
                    <th>الحالة</th>
                    <th>إجراءات</th>
                  </tr>
                </thead>
                <tbody id="sub-table-body"></tbody>
              </table>
            </div>
          </div>

          <div class="sub-cards-wrap" id="sub-cards-wrap"></div>

        </div>

        <div class="card card-pad empty-state" id="sub-empty-state">
          <i data-lucide="users" class="icon"></i>
          <div class="title">لا يوجد مشتركون بعد</div>
          <div class="sub"><a href="#" data-action="open-subscriber-add">أضف أول مشترك في مساحتك</a></div>
        </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('slots'); ?>
  <div id="subscriber-add-slot"></div>
  <div id="prices-edit-slot"></div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
  <script src="<?php echo e(asset('gazaMarket/js/dashboard/pages/subscribers.js')); ?>" defer></script>
<?php $__env->stopPush(); ?>
<?php echo $__env->make('user-dashboard.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\wamp64\www\gaza-market\resources\views/user-dashboard/subscribers.blade.php ENDPATH**/ ?>