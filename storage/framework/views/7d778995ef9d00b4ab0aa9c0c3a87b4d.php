

<?php $__env->startSection('title', 'الإعدادات'); ?>
<?php $__env->startSection('page', 'settings'); ?>
<?php $__env->startSection('legacy', '1'); ?>

<?php $__env->startSection('content'); ?>

        <div class="page-head">
          <div>
            <div class="breadcrumb">سوق غزة <span class="sep">/</span> <span class="current">الإعدادات</span></div>
            <div class="page-title">الإعدادات</div>
          </div>
          <div class="page-actions">
            <button class="btn btn-primary"><i data-lucide="save" class="icon"></i> حفظ التغييرات</button>
          </div>
        </div>

        <div class="grid-2">
          <div class="card card-pad">
            <div class="card-header"><h3 data-store-type-copy="profileTitle">معلومات المساحة</h3></div>
            <div class="field">
              <label data-store-type-copy="entityNameLabel">اسم المساحة</label>
              <input type="text" placeholder="اسم النشاط">
            </div>
            <div class="field-row">
              <div class="field">
                <label>رقم الهاتف</label>
                <input type="tel" placeholder="05xxxxxxxx">
              </div>
              <div class="field">
                <label>المدينة</label>
                <input type="text" placeholder="غزة">
              </div>
            </div>
            <div class="field">
              <label>وصف مختصر</label>
              <textarea rows="3" placeholder="اكتب وصفاً قصيراً يظهر أعلى صفحتك على سوق غزة..."></textarea>
              <div class="hint">يظهر هذا الوصف أعلى صفحتك العامة في سوق غزة</div>
            </div>
          </div>

          <div class="card card-pad">
            <div class="card-header"><h3>التنبيهات</h3></div>
            <div class="list-row">
              <div><div class="title">طلب جديد</div><div class="sub">تنبيه فوري عند وصول طلب</div></div>
              <div class="switch on"></div>
            </div>
            <div class="list-row">
              <div><div class="title">تقييم جديد</div><div class="sub">عند إضافة تقييم من زائر</div></div>
              <div class="switch on"></div>
            </div>
            <div class="list-row">
              <div><div class="title">رسائل تسويقية</div><div class="sub">نصائح وعروض من سوق غزة</div></div>
              <div class="switch"></div>
            </div>
          </div>
        </div>

        <div class="section-title">منطقة الخطر</div>
        <div class="card card-pad">
          <div class="list-row">
            <div><div class="title">إغلاق الصفحة مؤقتاً</div><div class="sub">إخفاء صفحتك عن الزوار دون حذف بياناتك</div></div>
            <button class="btn btn-ghost btn-sm"><i data-lucide="power" class="icon"></i> إغلاق مؤقت</button>
          </div>
          <div class="list-row">
            <div><div class="title">حذف الحساب نهائياً</div><div class="sub">لا يمكن التراجع عن هذا الإجراء</div></div>
            <button class="btn btn-danger btn-sm"><i data-lucide="trash-2" class="icon"></i> حذف نهائي</button>
          </div>
        </div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
  <script src="<?php echo e(asset('gazaMarket/js/vendor/lucide.min.js')); ?>" defer></script>
  <script src="<?php echo e(asset('gazaMarket/js/store-type-config.js')); ?>" defer></script>
  <script src="<?php echo e(asset('gazaMarket/js/usere-dashboard.js')); ?>" defer></script>
<?php $__env->stopPush(); ?>
<?php echo $__env->make('user-dashboard.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\wamp64\www\gaza-market\resources\views/user-dashboard/settings.blade.php ENDPATH**/ ?>