<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta http-equiv="Content-Security-Policy" content="default-src 'self'; script-src 'self' 'sha256-3o54scuLFSA2Ohs6oKpM60iCOJjwRLVPKqDg1Ot1xw8='; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com data:; img-src 'self' data: blob: https:; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'">
<meta name="referrer" content="strict-origin-when-cross-origin">
<title><?php echo $__env->yieldContent('title'); ?> — سوق غزة</title>
<script src="<?php echo e(asset('gazaMarket/js/gm-core.js')); ?>" defer></script>
<script src="<?php echo e(asset('gazaMarket/auth-api.js')); ?>" defer></script>
<script src="<?php echo e(asset('gazaMarket/auth-guard.js')); ?>" defer></script>
<link rel="stylesheet" href="<?php echo e(asset('gazaMarket/css/user-dashboard.css')); ?>">
<?php echo $__env->yieldPushContent('styles'); ?>
</head>
<body data-page="<?php echo $__env->yieldContent('page'); ?>"<?php if(isset($capabilities)): ?> data-capabilities="<?php echo e(implode(',', $capabilities)); ?>"<?php endif; ?>>
<script>(function(){try{if(localStorage.getItem('gaza-market-dashboard-theme')==='dark'){document.body.classList.add('dark-mode');}}catch(e){}})();</script>

  <div id="topnav-slot"></div>

  <aside class="side-panel">
    <div id="topbar-slot"></div>
    <div id="sidebar-slot"></div>
  </aside>

  <div class="app-shell">
    <main class="app-main">

      <button class="mobile-menu-btn" data-action="open-sidebar" aria-label="فتح القائمة">
        <i data-lucide="menu" class="icon"></i>
      </button>

      <div class="app-content">
        <?php echo $__env->yieldContent('content'); ?>
      </div>
    </main>
  </div>

  
  <?php echo $__env->yieldContent('slots'); ?>
  <div id="services-edit-slot"></div>

  <div id="mobile-nav-slot"></div>

  
  <?php if (! (View::hasSection('legacy'))): ?>
  <script src="<?php echo e(asset('gazaMarket/js/vendor/lucide.min.js')); ?>" defer></script>
  <script src="<?php echo e(asset('gazaMarket/js/add-store-api.js')); ?>" defer></script>
  <script src="<?php echo e(asset('gazaMarket/js/store-type-config.js')); ?>" defer></script>
  <script src="<?php echo e(asset('gazaMarket/js/dashboard/core.js')); ?>" defer></script>
  <script src="<?php echo e(asset('gazaMarket/js/dashboard/shell.js')); ?>" defer></script>
  <script src="<?php echo e(asset('gazaMarket/js/dashboard/page-runner.js')); ?>" defer></script>
  <script src="<?php echo e(asset('gazaMarket/js/dashboard/common.js')); ?>" defer></script>
  <?php endif; ?>
  <?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html><?php /**PATH C:\wamp64\www\gaza-market\resources\views/user-dashboard/master.blade.php ENDPATH**/ ?>