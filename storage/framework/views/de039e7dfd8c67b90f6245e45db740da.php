<div class="pep-scrim" id="scp-scrim" data-action="close-service-category-panel"></div>

<aside class="pep-panel" id="scp-panel">
  <div class="pep-header">
    <div>
      <h3 class="pep-title">تصنيفات الخدمات</h3>
      <div class="pep-subtitle">نظّم خدماتك ضمن أقسام (زي: تركيب، صيانة...)</div>
    </div>
    <button type="button" class="icon-btn" data-action="close-service-category-panel" aria-label="إغلاق">
      <i data-lucide="x" class="icon"></i>
    </button>
  </div>

  <div class="pep-body">

    <div class="field" style="margin-bottom:18px;">
      <label for="scp-new-name">تصنيف جديد</label>
      <div class="flex gap-8">
        <input type="text" id="scp-new-name" placeholder="مثال: تركيب" style="flex:1;">
        <button type="button" class="btn btn-primary btn-sm" id="scp-add-btn">
          <i data-lucide="plus" class="icon"></i> إضافة
        </button>
      </div>
    </div>

    <div id="scp-list"></div>

    <div class="empty-state" id="scp-empty" style="display:none;padding:24px 4px;">
      <i data-lucide="folder" class="icon"></i>
      <div class="title">لا توجد تصنيفات بعد</div>
      <div class="sub">أضف أول تصنيف لتنظيم خدماتك</div>
    </div>

  </div>
</aside><?php /**PATH C:\wamp64\www\gaza-market\resources\views/user-dashboard/service-category-panel.blade.php ENDPATH**/ ?>