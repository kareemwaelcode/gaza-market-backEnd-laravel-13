

<?php $__env->startSection('title', 'بيانات المساحة'); ?>
<?php $__env->startSection('page', 'profile'); ?>

<?php $__env->startSection('content'); ?>

        <div class="page-head">
          <div>
            <div class="breadcrumb">سوق غزة <span class="sep">/</span> <span class="current">بيانات المساحة</span></div>
            <div class="page-title">بيانات المساحة</div>
          </div>
        </div>
        <p class="text-muted" style="margin:-14px 0 18px;font-size:13px;">المعلومات التي يراها الزوار في صفحتك العامة.</p>

        <section class="hero profile-hero hero--accent">
          <div class="profile-hero-identity">
            <div class="avatar profile-hero-avatar" id="profile-page-avatar">م</div>
            <div>
              <span class="status-pill" id="profile-status-pill">
                <span class="dot"></span><span id="profile-status-text">مفتوح</span>
              </span>
              <div class="profile-hero-name" id="profile-page-name">اسم نشاطك</div>
              <div class="profile-hero-sub" id="profile-page-sub">لم تحدد المنطقة بعد</div>
            </div>
          </div>

          <div class="profile-hero-actions">
            <div class="btn-row">
              <button type="button" class="btn btn-ghost btn-sm" data-action="open-profile-edit">
                <i data-lucide="pencil" class="icon"></i> تعديل
              </button>
              <button type="button" class="btn btn-ghost btn-sm" id="profile-copy-link-btn">
                <i data-lucide="copy" class="icon"></i> نسخ الرابط
              </button>
            </div>
            <div class="profile-hero-link mono" id="profile-public-link"></div>
          </div>
        </section>

        <div class="card card-pad mt-20 profile-contact-card">
          <div class="card-header"><h3>معلومات التواصل</h3></div>

          <div class="list-row">
            <div class="list-row-label">رقم الهاتف</div>
            <div class="flex gap-8" id="profile-phone-row">
              <span class="mono" id="profile-phone-value">—</span>
              <i data-lucide="phone" class="icon contact-icon"></i>
            </div>
          </div>

          <div class="list-row">
            <div class="list-row-label">واتساب</div>
            <div class="flex gap-8" id="profile-whatsapp-row">
              <span class="mono" id="profile-whatsapp-value">—</span>
              <i data-lucide="message-circle" class="icon contact-icon"></i>
            </div>
          </div>

          <div class="list-row">
            <div class="list-row-label">العنوان</div>
            <div class="flex gap-8">
              <span id="profile-address-value">—</span>
              <i data-lucide="home" class="icon contact-icon"></i>
            </div>
          </div>

          <div class="list-row">
            <div class="list-row-label">الموقع على الخريطة</div>
            <div class="flex gap-8" id="profile-map-row">
              <span class="text-muted" id="profile-map-empty-text">لم يتم تحديد الموقع بعد</span>
              <a href="#" id="profile-map-link" target="_blank" rel="noopener" style="display:none;">عرض على الخريطة</a>
              <i data-lucide="map-pin" class="icon contact-icon"></i>
            </div>
          </div>
        </div>

        <footer class="ud-footer">
          <p>سوق غزة🌿 لوحة تحكم المالك</p>
        </footer>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('slots'); ?>
  <div id="profile-edit-slot"></div>
  <div id="prices-edit-slot"></div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('user-dashboard.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\wamp64\www\gaza-market\resources\views\user-dashboard\dashboard-profile.blade.php ENDPATH**/ ?>