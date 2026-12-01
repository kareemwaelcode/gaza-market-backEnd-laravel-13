

<?php $__env->startSection('title', 'طلبات الاشتراك'); ?>
<?php $__env->startSection('page', 'subscription-requests'); ?>

<?php $__env->startSection('content'); ?>

        <div class="page-head">
          <div>
            <div class="page-title">طلبات الاشتراك</div>
            <div class="page-subtitle">طلبات اشتراك وصلتك أونلاين — وافق لإضافة المشترك أو ارفض</div>
          </div>
        </div>

        <div id="req-data-wrap" style="display:none;">

          <div class="card card-pad" id="req-table-card">
            <div class="table-wrap" id="req-table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>المشترك</th>
                    <th>الواتساب</th>
                    <th>النوع</th>
                    <th>البدء المطلوب</th>
                    <th>وقت الطلب</th>
                    <th>إجراءات</th>
                  </tr>
                </thead>
                <tbody id="req-table-body"></tbody>
              </table>
            </div>
          </div>

          <div class="sub-cards-wrap" id="req-cards-wrap"></div>

        </div>

        <div class="card card-pad empty-state" id="req-empty-state">
          <i data-lucide="thumbs-up" class="icon"></i>
          <div class="title">لا يوجد طلبات اشتراك حالياً</div>
          <div class="sub">راح تظهر هون أي طلبات اشتراك جديدة توصلك من صفحة مساحتك</div>
        </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('slots'); ?>
  <div id="prices-edit-slot"></div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
  <script src="<?php echo e(asset('gazaMarket/js/dashboard/pages/subscribers.js')); ?>" defer></script>
<?php $__env->stopPush(); ?>
<?php echo $__env->make('user-dashboard.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\wamp64\www\gaza-market\resources\views\user-dashboard\subscription-requests.blade.php ENDPATH**/ ?>