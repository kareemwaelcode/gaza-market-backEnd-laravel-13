<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="Content-Security-Policy" content="default-src 'self'; script-src 'self' 'sha256-3o54scuLFSA2Ohs6oKpM60iCOJjwRLVPKqDg1Ot1xw8='; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com data:; img-src 'self' data: blob: https:; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'">
<meta name="referrer" content="strict-origin-when-cross-origin">
<title><?php echo $__env->yieldContent('title'); ?> — سوق غزة</title>
<link rel="stylesheet" href="<?php echo e(asset('gazaMarket/css/user-dashboard.css')); ?>">
<link rel="stylesheet" href="<?php echo e(asset('gazaMarket/auth.css')); ?>">
<?php echo $__env->yieldPushContent('styles'); ?>
</head>
<body data-page="<?php echo $__env->yieldContent('page'); ?>">
<?php echo $__env->yieldContent('content'); ?>

  <script src="<?php echo e(asset('gazaMarket/js/vendor/lucide.min.js')); ?>" defer></script>
  <script src="<?php echo e(asset('gazaMarket/js/gm-core.js')); ?>" defer></script>
  <script src="<?php echo e(asset('gazaMarket/auth-api.js')); ?>" defer></script>
  <script src="<?php echo e(asset('gazaMarket/dashboard-auth.js')); ?>" defer></script>
  <?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html><?php /**PATH C:\wamp64\www\gaza-market\resources\views\user-dashboard\auth.master.blade.php ENDPATH**/ ?>