

<?php $__env->startSection('title', 'الحجوزات'); ?>
<?php $__env->startSection('page', 'reservations'); ?>

<?php $__env->startSection('content'); ?>

        <div class="page-head">
          <div>
            <div class="breadcrumb">سوق غزة <span class="sep">/</span> <span class="current">الحجوزات</span></div>
            <div class="page-title">الحجوزات</div>
            <div class="page-subtitle">طلبات حجز الطاولات الواصلة من صفحة نشاطك — أكّد أو ألغِ الطلب</div>
            <div class="page-subtitle" id="res-usage-counter" style="display:none;"></div>
          </div>
        </div>

        <div class="stat-grid stat-grid--3">
          <div class="stat-card stat-card--plain">
            <div class="label">قيد الانتظار</div>
            <div class="value" id="res-stat-pending" style="color:#b7791f;">0</div>
          </div>
          <div class="stat-card stat-card--plain">
            <div class="label">مؤكدة</div>
            <div class="value" id="res-stat-confirmed" style="color:var(--db-accent-text);">0</div>
          </div>
          <div class="stat-card stat-card--plain">
            <div class="label">إجمالي</div>
            <div class="value" id="res-stat-total">0</div>
          </div>
        </div>

        <div id="res-data-wrap" style="display:none;">

          <div class="card card-pad" id="res-table-card">
            <div class="card-header res-table-card-header">
              <div>
                <h3>طلبات الحجز</h3>
                <div class="sub">حجوزات الطاولات الواصلة من صفحة نشاطك</div>
              </div>
              <div class="search-field res-search-field">
                <i data-lucide="search" class="icon"></i>
                <input type="text" id="res-search-input" placeholder="ابحث باسم الزبون..." autocomplete="off">
                <button type="button" class="search-clear-btn" id="res-search-clear" aria-label="مسح البحث" style="display:none;">
                  <i data-lucide="x" class="icon"></i>
                </button>
              </div>
            </div>
            <div class="table-wrap" id="res-table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>اسم الزبون</th>
                    <th>الواتساب</th>
                    <th>موعد الحضور</th>
                    <th>رقم الطاولة</th>
                    <th>الحالة</th>
                    <th>إجراءات</th>
                  </tr>
                </thead>
                <tbody id="res-table-body"></tbody>
              </table>
            </div>
          </div>

          <div class="sub-cards-wrap" id="res-cards-wrap"></div>

          <div class="card card-pad empty-state" id="res-search-empty" style="display:none;">
            <i data-lucide="search-x" class="icon"></i>
            <div class="title">ولا نتيجة مطابقة</div>
            <div class="sub">جرب اسم تاني أو امسح البحث</div>
          </div>

        </div>

        <div class="card card-pad empty-state" id="res-empty-state">
          <i data-lucide="calendar-check" class="icon"></i>
          <div class="title">لا يوجد طلبات حجز حالياً</div>
          <div class="sub">راح تظهر هون أي طلبات حجز طاولة توصلك من صفحة نشاطك</div>
        </div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
  <script src="<?php echo e(asset('gazaMarket/js/dashboard/booking-api.js')); ?>" defer></script>
  <script src="<?php echo e(asset('gazaMarket/js/dashboard/pages/reservations.js')); ?>" defer></script>
<?php $__env->stopPush(); ?>
<?php echo $__env->make('user-dashboard.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\wamp64\www\gaza-market\resources\views/user-dashboard/reservations.blade.php ENDPATH**/ ?>