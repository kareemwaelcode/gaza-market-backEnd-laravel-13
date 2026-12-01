

<?php $__env->startSection('title', 'كلمة مرور جديدة'); ?>
<?php $__env->startSection('page', 'reset-password'); ?>

<?php $__env->startSection('content'); ?>
  <button type="button" class="icon-btn auth-theme-toggle" data-action="toggle-theme" aria-label="التبديل إلى الوضع الليلي">
    <i data-lucide="moon" class="icon"></i>
  </button>

  <main class="auth-page">
    <div class="auth-shell">

      <div class="auth-brand">
        <div class="auth-logo">غ</div>
        <h1 class="auth-title" id="reset-title">كلمة مرور جديدة</h1>
        <p class="auth-subtitle">سوق غزة · لوحة التحكم</p>
      </div>

      <div class="card auth-card">

        <div class="auth-alert" id="reset-alert" role="alert" hidden>
          <i data-lucide="alert-circle" class="icon"></i>
          <span id="reset-alert-text"></span>
        </div>

        <section class="auth-step" id="reset-form-step" hidden>
          <p class="auth-step-text"><span id="reset-form-lead">اختر كلمة مرور جديدة للحساب</span> <span class="auth-phone-mask mono" id="reset-target"></span>.</p>

          <form id="reset-form" novalidate>
            <div class="field" id="reset-password-field">
              <label for="reset-password">كلمة المرور الجديدة</label>
              <div class="auth-input-wrap">
                <i data-lucide="lock" class="icon auth-input-icon"></i>
                <input
                  type="password"
                  id="reset-password"
                  name="password"
                  class="auth-input-ltr"
                  autocomplete="new-password"
                  dir="ltr"
                  placeholder="••••••••"
                >
                <button type="button" class="icon-btn auth-input-action" data-action="toggle-password" data-target="reset-password" aria-label="إظهار كلمة المرور">
                  <i data-lucide="eye" class="icon"></i>
                </button>
              </div>
              <div class="hint">8 أحرف على الأقل، وتحتوي على حروف وأرقام</div>
              <div class="field-error" id="reset-password-error"></div>
            </div>

            <div class="field" id="reset-confirm-field">
              <label for="reset-confirm">تأكيد كلمة المرور</label>
              <div class="auth-input-wrap">
                <i data-lucide="shield-check" class="icon auth-input-icon"></i>
                <input
                  type="password"
                  id="reset-confirm"
                  name="password_confirmation"
                  class="auth-input-ltr"
                  autocomplete="new-password"
                  dir="ltr"
                  placeholder="••••••••"
                >
                <button type="button" class="icon-btn auth-input-action" data-action="toggle-password" data-target="reset-confirm" aria-label="إظهار كلمة المرور">
                  <i data-lucide="eye" class="icon"></i>
                </button>
              </div>
              <div class="field-error" id="reset-confirm-error"></div>
            </div>

            <button type="submit" class="btn btn-primary auth-submit" id="reset-submit">
              <i data-lucide="key-round" class="icon"></i> حفظ كلمة المرور
            </button>
          </form>
        </section>

        <section class="auth-step" id="reset-success-step" hidden>
          <div class="auth-status">
            <div class="auth-status-icon">
              <i data-lucide="check-circle" class="icon"></i>
            </div>
            <h2 class="auth-status-title" id="reset-success-title">تم تغيير كلمة المرور</h2>
            <p class="auth-step-text" id="reset-success-text">يمكنك الآن تسجيل الدخول بكلمة المرور الجديدة.</p>
            <a href="login.html" class="btn btn-primary auth-submit">
              <i data-lucide="log-in" class="icon"></i> تسجيل الدخول
            </a>
          </div>
        </section>

        <section class="auth-step" id="reset-expired-step" hidden>
          <div class="auth-status">
            <div class="auth-status-icon auth-status-icon--warn">
              <i data-lucide="alert-circle" class="icon"></i>
            </div>
            <h2 class="auth-status-title" id="reset-expired-title">انتهت جلسة الاستعادة</h2>
            <p class="auth-step-text" id="reset-expired-text">الجلسة غير صالحة أو انتهت مدتها. اطلب كود تفعيل جديد للمتابعة.</p>
            <a href="forgot-password.html" class="btn btn-primary auth-submit" id="reset-expired-link">
              <i data-lucide="send" class="icon"></i> طلب كود جديد
            </a>
          </div>
        </section>

      </div>

      <a href="login.html" class="auth-link auth-back">
        <i data-lucide="arrow-right" class="icon"></i> العودة لتسجيل الدخول
      </a>

    </div>
  </main>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('user-dashboard.auth-master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\wamp64\www\gaza-market\resources\views\user-dashboard\reset-password.blade.php ENDPATH**/ ?>