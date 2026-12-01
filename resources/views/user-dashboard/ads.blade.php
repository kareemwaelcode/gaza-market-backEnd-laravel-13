@extends('user-dashboard.master')

@section('title', 'الإعلانات')
@section('page', 'ads')

@section('content')

        <div class="page-head">
          <div>
            <div class="page-title">الإعلانات</div>
            <div class="page-subtitle" data-store-type-copy="adsSubtitle">فعاليات، ورش، وظائف، عروض تظهر في صفحة مساحتك</div>
          </div>
          <div class="page-actions">
            <button type="button" class="btn btn-primary" data-action="open-ad-add">
              <i data-lucide="plus" class="icon"></i> إعلان
            </button>
          </div>
        </div>

        <div id="ads-data-wrap" style="display:none;">

          <div class="card card-pad" id="ads-table-card">
            <div class="table-wrap" id="ads-table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>العنوان</th>
                    <th>النوع</th>
                    <th>التاريخ</th>
                    <th>الحالة</th>
                    <th>إجراءات</th>
                  </tr>
                </thead>
                <tbody id="ads-table-body"></tbody>
              </table>
            </div>
          </div>

        </div>

        <div class="card card-pad empty-state" id="ads-empty-state">
          <i data-lucide="megaphone" class="icon"></i>
          <div class="title">لا توجد إعلانات بعد</div>
          <div class="sub" data-store-type-copy="adsSubtitle">انشر فعالية أو ورشة أو وظيفة أو عرضاً لمساحتك</div>
        </div>
@endsection

@section('slots')
  <div id="ad-edit-slot"></div>
  <div id="prices-edit-slot"></div>
@endsection

@push('scripts')
  <script src="{{ asset('gazaMarket/js/dashboard/pages/ads.js') }}" defer></script>
@endpush