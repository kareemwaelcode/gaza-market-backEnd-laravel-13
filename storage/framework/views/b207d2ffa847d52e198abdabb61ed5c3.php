

<?php $__env->startSection('title', 'استعادة كلمة المرور'); ?>
<?php $__env->startSection('page', 'forgot-password'); ?>

<?php $__env->startSection('content'); ?>
  <button type="button" class="icon-btn auth-theme-toggle" data-action="toggle-theme" aria-label="التبديل إلى الوضع الليلي">
    <i data-lucide="moon" class="icon"></i>
  </button>

  <main class="auth-page">
    <div class="auth-shell">

      <div class="auth-brand">
        <div class="auth-logo">غ</div>
        <h1 class="auth-title" id="forgot-title">استعادة كلمة المرور</h1>
        <p class="auth-subtitle">سوق غزة · لوحة التحكم</p>
      </div>

      <div class="card auth-card">

        <div class="auth-alert" id="forgot-alert" role="alert" hidden>
          <i data-lucide="alert-circle" class="icon"></i>
          <span id="forgot-alert-text"></span>
        </div>

        <section class="auth-step" id="forgot-phone-step">
          <p class="auth-step-text" id="forgot-phone-text">أدخل رقم الواتساب المسجل، وسنرسل لك كود تفعيل لإنشاء كلمة مرور جديدة.</p>

          <form id="forgot-phone-form" novalidate>
            <div class="field" id="forgot-whatsapp-field">
              <label for="forgot-whatsapp">رقم الواتساب</label>
              <div class="auth-input-wrap">
                <i data-lucide="message-circle" class="icon auth-input-icon"></i>
                <input
                  type="tel"
                  id="forgot-whatsapp"
                  name="whatsapp"
                  class="auth-input-ltr"
                  inputmode="numeric"
                  autocomplete="username"
                  dir="ltr"
                  placeholder="972597******"
                >
              </div>
              <div class="hint">اكتب الرقم بدءاً برمز الدولة (972 أو 970) بدون علامة +</div>
              <div class="field-error" id="forgot-whatsapp-error"></div>
            </div>

            <button type="submit" class="btn btn-primary auth-submit" id="forgot-phone-submit">
              <i data-lucide="send" class="icon"></i> إرسال كود التفعيل
            </button>
          </form>
        </section>

        <section class="auth-step" id="forgot-code-step" hidden>
          <p class="auth-step-text"><span id="forgot-code-lead">إذا كان الرقم مسجلاً، أرسلنا كوداً من 6 أرقام إلى واتساب</span> <span class="auth-phone-mask mono" id="forgot-code-target"></span>. أدخله لتأكيد هويتك.</p>

          <form id="forgot-code-form" novalidate>
            <div class="field" id="forgot-code-field">
              <label for="forgot-code-1">كود التفعيل</label>
              <div class="auth-code-inputs" id="forgot-code-inputs" dir="ltr">
                <input type="text" id="forgot-code-1" class="auth-code-input" inputmode="numeric" maxlength="1" autocomplete="one-time-code" aria-label="الرقم 1 من 6">
                <input type="text" id="forgot-code-2" class="auth-code-input" inputmode="numeric" maxlength="1" autocomplete="off" aria-label="الرقم 2 من 6">
                <input type="text" id="forgot-code-3" class="auth-code-input" inputmode="numeric" maxlength="1" autocomplete="off" aria-label="الرقم 3 من 6">
                <input type="text" id="forgot-code-4" class="auth-code-input" inputmode="numeric" maxlength="1" autocomplete="off" aria-label="الرقم 4 من 6">
                <input type="text" id="forgot-code-5" class="auth-code-input" inputmode="numeric" maxlength="1" autocomplete="off" aria-label="الرقم 5 من 6">
                <input type="text" id="forgot-code-6" class="auth-code-input" inputmode="numeric" maxlength="1" autocomplete="off" aria-label="الرقم 6 من 6">
              </div>
              <div class="field-error" id="forgot-code-error"></div>
            </div>

            <button type="submit" class="btn btn-primary auth-submit" id="forgot-code-submit">
              <i data-lucide="shield-check" class="icon"></i> تأكيد الكود
            </button>
          </form>

          <div class="auth-step-links">
            <button type="button" class="auth-link auth-link-btn" id="forgot-change-number">تغيير الرقم</button>
            <button type="button" class="auth-link auth-link-btn" id="forgot-resend-btn">إعادة إرسال الكود</button>
          </div>

          <p class="hint" id="forgot-activate-help" hidden>ما وصلك الكود؟ تأكد أن الرقم هو رقم الواتساب الذي سجّلت به النشاط، وأن الإدارة قبلت نشاطك. إذا استمرت المشكلة تواصل مع الدعم.</p>
        </section>

      </div>

      <a href="login.html" class="auth-link auth-back">
        <i data-lucide="arrow-right" class="icon"></i> العودة لتسجيل الدخول
      </a>

    </div>
  </main>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('user-dashboard.auth-master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\wamp64\www\gaza-market\resources\views\user-dashboard\forgot-password.blade.php ENDPATH**/ ?>