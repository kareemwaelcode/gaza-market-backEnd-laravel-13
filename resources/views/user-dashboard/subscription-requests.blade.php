@extends('user-dashboard.master')

@section('title', 'طلبات الاشتراك')
@section('page', 'subscription-requests')

@section('content')

        <div class="page-head">
          <div>
            <div class="page-title">طلبات الاشتراك</div>
            <div class="page-subtitle">طلبات اشتراك وصلتك أونلاين — وافق لإضافة المشترك أو ارفض</div>
          </div>
        </div>

        <div id="req-data-wrap" style="display:none;">

          <div class="card card-pad" id="req-table-card">
            <div class="table-wrap" id="req-table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>المشترك</th>
                    <th>الواتساب</th>
                    <th>النوع</th>
                    <th>البدء المطلوب</th>
                    <th>وقت الطلب</th>
                    <th>إجراءات</th>
                  </tr>
                </thead>
                <tbody id="req-table-body"></tbody>
              </table>
            </div>
          </div>

          <div class="sub-cards-wrap" id="req-cards-wrap"></div>

        </div>

        <div class="card card-pad empty-state" id="req-empty-state">
          <i data-lucide="thumbs-up" class="icon"></i>
          <div class="title">لا يوجد طلبات اشتراك حالياً</div>
          <div class="sub">راح تظهر هون أي طلبات اشتراك جديدة توصلك من صفحة مساحتك</div>
        </div>
@endsection

@section('slots')
  <div id="prices-edit-slot"></div>
@endsection

@push('scripts')
  <script src="{{ asset('gazaMarket/js/dashboard/pages/subscribers.js') }}" defer></script>
@endpush