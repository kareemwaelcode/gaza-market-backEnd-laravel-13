

<?php $__env->startSection('title', 'تسجيل الدخول'); ?>
<?php $__env->startSection('page', 'login'); ?>

<?php $__env->startSection('content'); ?>
  <button type="button" class="icon-btn auth-theme-toggle" data-action="toggle-theme" aria-label="التبديل إلى الوضع الليلي">
    <i data-lucide="moon" class="icon"></i>
  </button>

  <main class="auth-page">
    <div class="auth-shell">

      <div class="auth-brand">
        <div class="auth-logo">غ</div>
        <h1 class="auth-title">الدخول إلى لوحة التحكم</h1>
        <p class="auth-subtitle">سوق غزة · تسجيل الدخول</p>
      </div>

      <div class="card auth-card">

        <div class="auth-alert" id="login-alert" role="alert" hidden>
          <i data-lucide="alert-circle" class="icon"></i>
          <span id="login-alert-text"></span>
        </div>

        <section class="auth-step" id="login-phone-step">
          <p class="auth-step-text">أدخل رقم الواتساب المسجّل به نشاطك، وسنرسل لك كود دخول من 6 أرقام.</p>

          <form id="login-form" novalidate>
            <div class="field" id="login-whatsapp-field">
              <label for="login-whatsapp">رقم الواتساب</label>
              <div class="auth-input-wrap">
                <i data-lucide="message-circle" class="icon auth-input-icon"></i>
                <input
                  type="tel"
                  id="login-whatsapp"
                  name="whatsapp"
                  class="auth-input-ltr"
                  inputmode="numeric"
                  autocomplete="username"
                  dir="ltr"
                  placeholder="059*******"
                >
              </div>
              <div class="hint">اكتب الرقم بصيغة 059… أو 056…، أو بدءاً برمز الدولة (970 أو 972) بدون علامة +</div>
              <div class="field-error" id="login-whatsapp-error"></div>
            </div>

            <button type="submit" class="btn btn-primary auth-submit" id="login-submit">
              <i data-lucide="send" class="icon"></i> إرسال كود الدخول
            </button>
          </form>
        </section>

        <section class="auth-step" id="login-code-step" hidden>
          <p class="auth-step-text">إذا كان الرقم مرتبطاً بنشاط تم قبوله، أرسلنا كوداً من 6 أرقام إلى واتساب <span class="auth-phone-mask mono" id="login-code-target"></span>. أدخله لتسجيل الدخول.</p>

          <form id="login-code-form" novalidate>
            <div class="field" id="login-code-field">
              <label for="login-code-1">كود الدخول</label>
              <div class="auth-code-inputs" id="login-code-inputs" dir="ltr">
                <input type="text" id="login-code-1" class="auth-code-input" inputmode="numeric" maxlength="1" autocomplete="one-time-code" aria-label="الرقم 1 من 6">
                <input type="text" id="login-code-2" class="auth-code-input" inputmode="numeric" maxlength="1" autocomplete="off" aria-label="الرقم 2 من 6">
                <input type="text" id="login-code-3" class="auth-code-input" inputmode="numeric" maxlength="1" autocomplete="off" aria-label="الرقم 3 من 6">
                <input type="text" id="login-code-4" class="auth-code-input" inputmode="numeric" maxlength="1" autocomplete="off" aria-label="الرقم 4 من 6">
                <input type="text" id="login-code-5" class="auth-code-input" inputmode="numeric" maxlength="1" autocomplete="off" aria-label="الرقم 5 من 6">
                <input type="text" id="login-code-6" class="auth-code-input" inputmode="numeric" maxlength="1" autocomplete="off" aria-label="الرقم 6 من 6">
              </div>
              <div class="field-error" id="login-code-error"></div>
            </div>

            <button type="submit" class="btn btn-primary auth-submit" id="login-code-submit">
              <i data-lucide="log-in" class="icon"></i> تسجيل الدخول
            </button>
          </form>

          <div class="auth-step-links">
            <button type="button" class="auth-link auth-link-btn" id="login-change-number">تغيير الرقم</button>
            <button type="button" class="auth-link auth-link-btn" id="login-resend-btn">إعادة إرسال الكود</button>
          </div>

          <p class="hint">ما وصلك الكود؟ تأكد أن الرقم هو رقم الواتساب الذي سجّلت به النشاط، وأن الإدارة قبلت نشاطك. إذا استمرت المشكلة تواصل مع الدعم.</p>
        </section>
      </div>

      <p class="auth-footnote">لأصحاب الأماكن المقبولة فقط</p>

    </div>
  </main>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('user-dashboard.auth.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\wamp64\www\gaza-market\resources\views/user-dashboard/login.blade.php ENDPATH**/ ?>