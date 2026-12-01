

<?php $__env->startSection('title', 'التقييمات'); ?>
<?php $__env->startSection('page', 'reviews'); ?>
<?php $__env->startSection('legacy', '1'); ?>

<?php $__env->startSection('content'); ?>

        <div class="page-head">
          <div>
            <div class="breadcrumb">سوق غزة <span class="sep">/</span> <span class="current">التقييمات</span></div>
            <div class="page-title">التقييمات</div>
          </div>
        </div>

        <div class="hero">
          <div class="card hero-side" style="grid-column:1;">
            <div class="big-num">—</div>
            <div class="cap">لا يوجد تقييمات كافية بعد</div>
          </div>
          <div class="card card-pad" style="grid-column:2;">
            <div class="card-header"><h3>توزيع التقييمات</h3></div>
            <div style="display:flex;flex-direction:column;gap:8px;">
              <div class="flex gap-8"><span class="text-muted mono" style="width:14px;">5</span><div style="flex:1;height:6px;background:var(--bg-canvas);border-radius:4px;"></div></div>
              <div class="flex gap-8"><span class="text-muted mono" style="width:14px;">4</span><div style="flex:1;height:6px;background:var(--bg-canvas);border-radius:4px;"></div></div>
              <div class="flex gap-8"><span class="text-muted mono" style="width:14px;">3</span><div style="flex:1;height:6px;background:var(--bg-canvas);border-radius:4px;"></div></div>
              <div class="flex gap-8"><span class="text-muted mono" style="width:14px;">2</span><div style="flex:1;height:6px;background:var(--bg-canvas);border-radius:4px;"></div></div>
              <div class="flex gap-8"><span class="text-muted mono" style="width:14px;">1</span><div style="flex:1;height:6px;background:var(--bg-canvas);border-radius:4px;"></div></div>
            </div>
          </div>
        </div>

        <div class="card card-pad mt-20">
          <div class="card-header">
            <div>
              <h3>آراء الزوار</h3>
              <div class="sub">تقييمات وتعليقات من زوار صفحتك على سوق غزة</div>
            </div>
          </div>
          <div class="empty-state">
            <i data-lucide="star" class="icon"></i>
            <div class="title">لا توجد تقييمات بعد</div>
            <div class="sub">شارك رابط صفحتك مع الزبائن ليتمكنوا من تقييم تجربتهم</div>
          </div>
        </div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
  <script src="<?php echo e(asset('gazaMarket/js/vendor/lucide.min.js')); ?>" defer></script>
  <script src="<?php echo e(asset('gazaMarket/js/store-type-config.js')); ?>" defer></script>
  <script src="<?php echo e(asset('gazaMarket/js/usere-dashboard.js')); ?>" defer></script>
<?php $__env->stopPush(); ?>
<?php echo $__env->make('user-dashboard.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\wamp64\www\gaza-market\resources\views\user-dashboard\reviews.blade.php ENDPATH**/ ?>