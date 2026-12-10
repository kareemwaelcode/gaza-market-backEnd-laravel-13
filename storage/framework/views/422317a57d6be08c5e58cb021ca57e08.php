

<?php $__env->startSection('title', 'الباقات'); ?>
<?php $__env->startSection('page', 'packages'); ?>

<?php $__env->startSection('content'); ?>

        <div class="page-head">
          <div>
            <div class="page-title">الباقات</div>
            <div class="page-subtitle" id="pkg-page-subtitle">اختر باقة مساحتك</div>
          </div>
        </div>

        <section class="card pkg-current" aria-label="باقتك الحالية">
          <div class="pkg-current-main">
            <div class="pkg-current-icon" aria-hidden="true"><i data-lucide="layers" class="icon"></i></div>
            <div>
              <div class="pkg-current-cap">باقتك الحالية</div>
              <div class="pkg-current-name" id="pkg-current-name">مجاني</div>
            </div>
          </div>
          <span class="plan-chip" id="pkg-current-chip">مجاني</span>
        </section>

        <div class="pkg-grid" id="pkg-grid">

          <article class="card pkg-card" aria-labelledby="pkg-free-name">
            <div class="pkg-eyebrow">FREE</div>
            <h2 class="pkg-name" id="pkg-free-name">مجاني</h2>
            <p class="pkg-desc">لوحة تحكم ومعلومات أساسية لمساحتك</p>

            <div class="pkg-price">
              <span class="pkg-price-amount">0</span>
              <span class="pkg-price-currency">₪</span>
            </div>

            <ul class="pkg-features">
              <li class="pkg-feature">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="check" class="icon"></i></span>
                <span>صفحة خاصة بالـ Workspace على GazaMarket</span>
              </li>
              <li class="pkg-feature">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="check" class="icon"></i></span>
                <span>لوحة تحكم لإدارة مساحتك</span>
              </li>
              <li class="pkg-feature">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="check" class="icon"></i></span>
                <span>المعلومات الأساسية (الأسعار، الأوقات، الخدمات)</span>
              </li>
              <li class="pkg-feature pkg-feature--off">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="x" class="icon"></i></span>
                <span><span class="pkg-sr-only">غير متاح: </span>إدارة المشتركين</span>
              </li>
              <li class="pkg-feature pkg-feature--off">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="x" class="icon"></i></span>
                <span><span class="pkg-sr-only">غير متاح: </span>استقبال طلبات الاشتراك أونلاين</span>
              </li>
              <li class="pkg-feature pkg-feature--off">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="x" class="icon"></i></span>
                <span><span class="pkg-sr-only">غير متاح: </span>نظام حجز غرف الاجتماعات</span>
              </li>
              <li class="pkg-feature pkg-feature--off">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="x" class="icon"></i></span>
                <span><span class="pkg-sr-only">غير متاح: </span>نشر إعلانات غير محدودة</span>
              </li>
              <li class="pkg-feature pkg-feature--off">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="x" class="icon"></i></span>
                <span><span class="pkg-sr-only">غير متاح: </span>إشعارات تجديد الاشتراكات</span>
              </li>
              <li class="pkg-feature pkg-feature--off">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="x" class="icon"></i></span>
                <span><span class="pkg-sr-only">غير متاح: </span>QR لتسجيل حضور الفعاليات</span>
              </li>
            </ul>

            <button type="button" class="btn pkg-btn pkg-btn--current" disabled>
              <i data-lucide="check" class="icon"></i> باقتك الحالية
            </button>
          </article>

          <article class="card pkg-card pkg-card--featured" aria-labelledby="pkg-workspace-name">
            <span class="pkg-badge">باقة المساحة</span>
            <div class="pkg-eyebrow">WORKSPACE</div>
            <h2 class="pkg-name" id="pkg-workspace-name">Workspace</h2>
            <p class="pkg-desc">كل ما تحتاجه لإدارة مساحتك ومشتركيك</p>

            <div class="pkg-price">
              <span class="pkg-price-amount pkg-price-amount--accent">49</span>
              <span class="pkg-price-currency">₪</span>
              <span class="pkg-price-period">/ شهر</span>
            </div>

            <ul class="pkg-features">
              <li class="pkg-feature">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="check" class="icon"></i></span>
                <span>صفحة خاصة بالـ Workspace على GazaMarket</span>
              </li>
              <li class="pkg-feature">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="check" class="icon"></i></span>
                <span>إدارة المشتركين (إضافة، تجديد، انتهاء الاشتراك)</span>
              </li>
              <li class="pkg-feature">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="check" class="icon"></i></span>
                <span>استقبال طلبات الاشتراك أونلاين</span>
              </li>
              <li class="pkg-feature">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="check" class="icon"></i></span>
                <span>نظام حجز غرف الاجتماعات</span>
              </li>
              <li class="pkg-feature">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="check" class="icon"></i></span>
                <span>نشر عدد غير محدود من الإعلانات (فعاليات، ورش، وظائف، عروض)</span>
              </li>
              <li class="pkg-feature">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="check" class="icon"></i></span>
                <span>لوحة تحكم: عدد المشتركين، الحجوزات، نسبة إشغال الغرف، مشاهدات الإعلانات</span>
              </li>
              <li class="pkg-feature">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="check" class="icon"></i></span>
                <span>إشعارات لتجديد الاشتراكات</span>
              </li>
              <li class="pkg-feature">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="check" class="icon"></i></span>
                <span>QR Code لتسجيل حضور الفعاليات</span>
              </li>
            </ul>

            <button type="button" class="btn btn-primary pkg-btn" data-action="select-package" data-plan="workspace" aria-expanded="false" aria-controls="pkg-pay">
              <span class="pkg-swap">
                <span class="pkg-swap-item">اشترك في باقة المساحة</span>
                <span class="pkg-swap-item pkg-swap-item--alt" aria-hidden="true"><i data-lucide="check" class="icon"></i> تم الاختيار</span>
              </span>
            </button>

            <div class="pkg-pay" id="pkg-pay" role="region" aria-label="خطوات إتمام الاشتراك">
              <div class="pkg-pay-inner">

<?php $__env->startSection('title', 'الباقات'); ?>
<?php $__env->startSection('page', 'packages'); ?>

<?php $__env->startSection('content'); ?>

        <div class="page-head">
          <div>
            <div class="page-title">الباقات</div>
            <div class="page-subtitle" id="pkg-page-subtitle">اختر باقة مساحتك</div>
          </div>
        </div>

        <section class="card pkg-current" aria-label="باقتك الحالية">
          <div class="pkg-current-main">
            <div class="pkg-current-icon" aria-hidden="true"><i data-lucide="layers" class="icon"></i></div>
            <div>
              <div class="pkg-current-cap">باقتك الحالية</div>
              <div class="pkg-current-name" id="pkg-current-name">مجاني</div>
            </div>
          </div>
          <span class="plan-chip" id="pkg-current-chip">مجاني</span>
        </section>

        <div class="pkg-grid" id="pkg-grid">

          <article class="card pkg-card" aria-labelledby="pkg-free-name">
            <div class="pkg-eyebrow">FREE</div>
            <h2 class="pkg-name" id="pkg-free-name">مجاني</h2>
            <p class="pkg-desc">لوحة تحكم ومعلومات أساسية لمساحتك</p>

            <div class="pkg-price">
              <span class="pkg-price-amount">0</span>
              <span class="pkg-price-currency">₪</span>
            </div>

            <ul class="pkg-features">
              <li class="pkg-feature">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="check" class="icon"></i></span>
                <span>صفحة خاصة بالـ Workspace على GazaMarket</span>
              </li>
              <li class="pkg-feature">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="check" class="icon"></i></span>
                <span>لوحة تحكم لإدارة مساحتك</span>
              </li>
              <li class="pkg-feature">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="check" class="icon"></i></span>
                <span>المعلومات الأساسية (الأسعار، الأوقات، الخدمات)</span>
              </li>
              <li class="pkg-feature pkg-feature--off">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="x" class="icon"></i></span>
                <span><span class="pkg-sr-only">غير متاح: </span>إدارة المشتركين</span>
              </li>
              <li class="pkg-feature pkg-feature--off">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="x" class="icon"></i></span>
                <span><span class="pkg-sr-only">غير متاح: </span>استقبال طلبات الاشتراك أونلاين</span>
              </li>
              <li class="pkg-feature pkg-feature--off">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="x" class="icon"></i></span>
                <span><span class="pkg-sr-only">غير متاح: </span>نظام حجز غرف الاجتماعات</span>
              </li>
              <li class="pkg-feature pkg-feature--off">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="x" class="icon"></i></span>
                <span><span class="pkg-sr-only">غير متاح: </span>نشر إعلانات غير محدودة</span>
              </li>
              <li class="pkg-feature pkg-feature--off">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="x" class="icon"></i></span>
                <span><span class="pkg-sr-only">غير متاح: </span>إشعارات تجديد الاشتراكات</span>
              </li>
              <li class="pkg-feature pkg-feature--off">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="x" class="icon"></i></span>
                <span><span class="pkg-sr-only">غير متاح: </span>QR لتسجيل حضور الفعاليات</span>
              </li>
            </ul>

            <button type="button" class="btn pkg-btn pkg-btn--current" disabled>
              <i data-lucide="check" class="icon"></i> باقتك الحالية
            </button>
          </article>

          <article class="card pkg-card pkg-card--featured" aria-labelledby="pkg-workspace-name">
            <span class="pkg-badge">باقة المساحة</span>
            <div class="pkg-eyebrow">WORKSPACE</div>
            <h2 class="pkg-name" id="pkg-workspace-name">Workspace</h2>
            <p class="pkg-desc">كل ما تحتاجه لإدارة مساحتك ومشتركيك</p>

            <div class="pkg-price">
              <span class="pkg-price-amount pkg-price-amount--accent">49</span>
              <span class="pkg-price-currency">₪</span>
              <span class="pkg-price-period">/ شهر</span>
            </div>

            <ul class="pkg-features">
              <li class="pkg-feature">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="check" class="icon"></i></span>
                <span>صفحة خاصة بالـ Workspace على GazaMarket</span>
              </li>
              <li class="pkg-feature">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="check" class="icon"></i></span>
                <span>إدارة المشتركين (إضافة، تجديد، انتهاء الاشتراك)</span>
              </li>
              <li class="pkg-feature">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="check" class="icon"></i></span>
                <span>استقبال طلبات الاشتراك أونلاين</span>
              </li>
              <li class="pkg-feature">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="check" class="icon"></i></span>
                <span>نظام حجز غرف الاجتماعات</span>
              </li>
              <li class="pkg-feature">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="check" class="icon"></i></span>
                <span>نشر عدد غير محدود من الإعلانات (فعاليات، ورش، وظائف، عروض)</span>
              </li>
              <li class="pkg-feature">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="check" class="icon"></i></span>
                <span>لوحة تحكم: عدد المشتركين، الحجوزات، نسبة إشغال الغرف، مشاهدات الإعلانات</span>
              </li>
              <li class="pkg-feature">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="check" class="icon"></i></span>
                <span>إشعارات لتجديد الاشتراكات</span>
              </li>
              <li class="pkg-feature">
                <span class="pkg-feature-mark" aria-hidden="true"><i data-lucide="check" class="icon"></i></span>
                <span>QR Code لتسجيل حضور الفعاليات</span>
              </li>
            </ul>

            <button type="button" class="btn btn-primary pkg-btn" data-action="select-package" data-plan="workspace" aria-expanded="false" aria-controls="pkg-pay">
              <span class="pkg-swap">
                <span class="pkg-swap-item">اشترك في باقة المساحة</span>
                <span class="pkg-swap-item pkg-swap-item--alt" aria-hidden="true"><i data-lucide="check" class="icon"></i> تم الاختيار</span>
              </span>
            </button>

            <div class="pkg-pay" id="pkg-pay" role="region" aria-label="خطوات إتمام الاشتراك">
              <div class="pkg-pay-inner">
                <div class="pkg-pay-body">

                  <div class="pkg-pay-box">
                    <div class="pkg-pay-step">
                      <span class="pkg-pay-step-no" aria-hidden="true">1</span>
                      <span>حوّل المبلغ(بأسم: كريم وائل ابو عويمر)</span>
                      <span class="pkg-pay-logos">
                        <img src="<?php echo e(asset('gazaMarket/assets/img/bank-of-palestine.png')); ?>" alt="بنك فلسطين" width="24" height="24" loading="lazy" decoding="async">
                        <img src="<?php echo e(asset('gazaMarket/assets/img/palpay.png')); ?>" alt="PalPay" width="24" height="24" loading="lazy" decoding="async">
                        <img src="<?php echo e(asset('gazaMarket/assets/img/jawwal-pay.png')); ?>" alt="جوال باي" width="24" height="24" loading="lazy" decoding="async">
                      </span>
                    </div>
                    <div class="pkg-pay-number-row">
                      <span class="pkg-pay-number" data-bank-number>0592194533</span>
                      <button type="button" class="btn btn-sm pkg-copy" data-action="copy-bank-number">
                        <span class="pkg-swap">
                          <span class="pkg-swap-item"><i data-lucide="copy" class="icon"></i> نسخ</span>
                          <span class="pkg-swap-item pkg-swap-item--alt" aria-hidden="true"><i data-lucide="check" class="icon"></i> تم النسخ</span>
                        </span>
                      </button>
                    </div>
                  </div>

                  <div class="pkg-pay-box">
                    <div class="pkg-pay-step">
                      <span class="pkg-pay-step-no" aria-hidden="true">2</span>
                      <span>أرسل إشعار التحويل للتأكيد</span>
                    </div>
                    <a class="btn pkg-wa-btn" href="https://wa.me/qr/JJQK3CTIZA5YJ1" target="_blank" rel="noopener" data-whatsapp="970567359920" data-message="السلام عليكم، قمت بتحويل مبلغ 49 ₪ لاشتراك باقة Workspace، وهذا إشعار التحويل.">
                      <i data-lucide="message-circle" class="icon"></i> إرسال عبر واتساب
                    </a>
                  </div>

                </div>
              </div>
            </div>

            <span class="pkg-sr-only" role="status" aria-live="polite" id="pkg-status"></span>
          </article>

        </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('slots'); ?>
  <div id="profile-edit-slot"></div>
  <div id="prices-edit-slot"></div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
  <script src="<?php echo e(asset('gazaMarket/js/dashboard/pages/packages.js')); ?>" defer></script>
<?php $__env->stopPush(); ?>
                <div class="pkg-pay-body">

                  <div class="pkg-pay-box">
                    <div class="pkg-pay-step">
                      <span class="pkg-pay-step-no" aria-hidden="true">1</span>
                      <span>حوّل المبلغ(بأسم: كريم وائل ابو عويمر)</span>
                      <span class="pkg-pay-logos">
                        <img src="<?php echo e(asset('gazaMarket/assets/img/bank_of_palestine_icon (1).png')); ?>" alt="بنك فلسطين" width="22" height="22" loading="lazy" decoding="async">
                        <img src="<?php echo e(asset('gazaMarket/assets/img/palpay_icon (1).png')); ?>" alt="PalPay" width="22" height="22" loading="lazy" decoding="async">
                        <img src="<?php echo e(asset('gazaMarket/assets/img/pay_icon (1).png')); ?>" alt="" width="22" height="22" loading="lazy" decoding="async">
                      </span>
                    </div>
                    <div class="pkg-pay-number-row">
                      <span class="pkg-pay-number" data-bank-number>0592194533</span>
                      <button type="button" class="btn btn-sm pkg-copy" data-action="copy-bank-number">
                        <span class="pkg-swap">
                          <span class="pkg-swap-item"><i data-lucide="copy" class="icon"></i> نسخ</span>
                          <span class="pkg-swap-item pkg-swap-item--alt" aria-hidden="true"><i data-lucide="check" class="icon"></i> تم النسخ</span>
                        </span>
                      </button>
                    </div>
                  </div>

                  <div class="pkg-pay-box">
                    <div class="pkg-pay-step">
                      <span class="pkg-pay-step-no" aria-hidden="true">2</span>
                      <span>أرسل إشعار التحويل للتأكيد</span>
                    </div>
                    <a class="btn pkg-wa-btn" href="https://wa.me/qr/JJQK3CTIZA5YJ1" target="_blank" rel="noopener" data-whatsapp="970567359920" data-message="السلام عليكم، قمت بتحويل مبلغ 49 ₪ لاشتراك باقة Workspace، وهذا إشعار التحويل.">
                      <i data-lucide="message-circle" class="icon"></i> إرسال عبر واتساب
                    </a>
                  </div>

                </div>
              </div>
            </div>

            <span class="pkg-sr-only" role="status" aria-live="polite" id="pkg-status"></span>
          </article>

        </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('slots'); ?>
  <div id="profile-edit-slot"></div>
  <div id="prices-edit-slot"></div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
  <script src="<?php echo e(asset('gazaMarket/js/dashboard/pages/packages.js')); ?>" defer></script>
<?php $__env->stopPush(); ?>
<?php echo $__env->make('user-dashboard.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php echo $__env->make('user-dashboard.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\wamp64\www\gaza-market\resources\views/user-dashboard/packages.blade.php ENDPATH**/ ?>