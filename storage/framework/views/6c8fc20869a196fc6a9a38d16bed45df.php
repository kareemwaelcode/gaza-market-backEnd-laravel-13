<?php $__env->startSection('title', 'show place'); ?>

<?php $__env->startSection('styles'); ?>
<style>
    .sub-card { border: 0; border-radius: 12px; box-shadow: 0 1px 3px rgba(16, 24, 40, .08); overflow: hidden; }
    .sub-card .card-header { background: #fff; padding: 16px 20px; border-bottom: 1px solid #eef0f4; }
    .sub-table { width: 100%; margin: 0; border-collapse: separate; border-spacing: 0; }
    .sub-table th, .sub-table td { padding: 12px 20px; vertical-align: middle; white-space: nowrap; font-size: 14px; }
    .sub-table thead th { background: #f8f9fb; color: #6b7280; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; border-bottom: 1px solid #eef0f4; }
    .sub-table tbody td { color: #1f2937; border-bottom: 1px solid #f1f3f6; }
    .sub-table tbody tr:last-child td { border-bottom: 0; }
    .sub-table tbody tr:hover { background: #fafbfc; }
    .sub-table .sub-notes { white-space: normal; min-width: 120px; max-width: 240px; color: #4b5563; }
    .sub-pill { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; }
    .sub-pill.is-active { background: #e7f6ec; color: #1a7f45; }
    .sub-pill.is-ended { background: #eef0f4; color: #5b6472; }
    .sub-pill.is-cancelled { background: #fdecec; color: #c0392b; }
    .sub-del { border: 1px solid #f3c9c9; background: #fff; color: #c0392b; border-radius: 8px; padding: 4px 12px; font-size: 13px; cursor: pointer; transition: background .15s; }
    .sub-del:hover { background: #fdecec; }
    .sub-empty { text-align: center; color: #8a93a2; padding: 28px 20px !important; }
</style>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<?php
    $badge = [
        'pending' => 'bg-warning text-dark',
        'approved' => 'bg-success',
        'rejected' => 'bg-danger',
    ];
    $status = $place->place_status;
    $canApprove = in_array($status, ['pending', 'rejected'], true);
    $canReject = in_array($status, ['pending', 'approved'], true);
    $isPaid = $place->place_plan === 'paid';
    $canSubscribe = $status === 'approved';
    $tz = config('app.display_timezone');
?>
<div class="card" style="margin-top: 16px;">
<div class="card-header">
<strong>Place #<?php echo e($place->id); ?></strong>
<span class="badge <?php echo e($badge[$status] ?? 'bg-secondary'); ?>"><?php echo e(ucfirst($status)); ?></span>
</div>
<div class="card-body">
<div class="row">
<div class="col-lg-6">
    <h4><?php echo e($place->place_name); ?></h4>
    <p><?php echo e($place->place_address); ?></p>
    <div class="mb-3" style="max-width: 420px;">
        <?php if($place->logo_url): ?>
            <img src="<?php echo e($place->logo_url); ?>" class="d-block w-100 border rounded" style="aspect-ratio: 4 / 3; object-fit: cover;" alt="Place photo">
        <?php else: ?>
            <div class="ratio ratio-4x3 border rounded bg-light">
                <div class="d-flex align-items-center justify-content-center text-muted small">No photo</div>
            </div>
        <?php endif; ?>
    </div>
</div>
<div class="col-lg-6">
    <table class="table table-sm">
        <tr><th>Type</th><td><?php echo e($place->place_type); ?></td></tr>
        <tr><th>Category</th><td><?php if($place->storeCategory): ?><?php echo e($place->storeCategory->store_category_name_ar); ?> / <?php echo e($place->storeCategory->store_category_name_en); ?><?php else: ?> - <?php endif; ?></td></tr>
        <tr><th>Area</th><td><?php echo e($place->area?->region?->region_name_ar); ?> - <?php echo e($place->area?->area_name_ar); ?></td></tr>
        <tr><th>Phone</th><td><?php echo e($place->place_phone); ?></td></tr>
        <tr><th>WhatsApp</th><td><a href="<?php echo e($place->whatsapp_link); ?>" target="_blank" rel="noopener noreferrer" dir="ltr"><?php echo e($place->place_whatsapp); ?></a></td></tr>
        <tr><th>Plan</th><td>
            <?php if($isPaid): ?>
                <span class="badge bg-success">Paid</span>
                <small><?php echo e($place->place_plan_expires_at ? 'until '.$place->place_plan_expires_at->timezone($tz)->format('Y-m-d H:i') : 'no expiry'); ?></small>
            <?php else: ?>
                <span class="badge bg-secondary">Free</span>
                <?php if($place->place_plan_expires_at): ?>
                    <small class="text-muted">expired <?php echo e($place->place_plan_expires_at->timezone($tz)->format('Y-m-d H:i')); ?></small>
                <?php endif; ?>
            <?php endif; ?>
        </td></tr>
        <tr><th>Owner</th><td><?php echo e($place->user?->user_full_name); ?> <small>(<?php echo e($place->user?->user_phone); ?>)</small> <small>#<?php echo e($place->user_id); ?></small></td></tr>
        <tr><th>Created</th><td><?php echo e($place->created_at?->timezone($tz)->format('Y-m-d H:i')); ?></td></tr>
        <tr><th>Approved</th><td><?php echo e($place->place_approved_at?->timezone($tz)->format('Y-m-d H:i') ?? '-'); ?></td></tr>
        <tr><th>Activated</th><td><?php echo e($place->place_activated_at?->timezone($tz)->format('Y-m-d H:i') ?? '-'); ?></td></tr>
    </table>
</div>
</div>
</div>
<div class="card-footer">
<?php if($canApprove): ?>
<button type="button" onclick="approvePlace(<?php echo e($place->id); ?>)" class="btn btn-success btn-sm">Approve</button>
<?php endif; ?>
<?php if($canReject): ?>
<button type="button" onclick="rejectPlace(<?php echo e($place->id); ?>)" class="btn btn-warning btn-sm">Reject</button>
<?php endif; ?>
<?php if($canSubscribe): ?>
<button type="button" onclick="subscribePlace(<?php echo e($place->id); ?>)" class="btn btn-primary btn-sm"><?php echo e($isPaid ? 'Renew subscription' : 'Activate subscription'); ?></button>
<?php endif; ?>
<?php if($isPaid): ?>
<button type="button" onclick="cancelSubscription(<?php echo e($place->id); ?>)" class="btn btn-outline-danger btn-sm">Cancel subscription</button>
<?php endif; ?>
<button type="button" onclick="deletePlace(<?php echo e($place->id); ?>)" class="btn btn-danger btn-sm">Delete</button>
<a href="<?php echo e(route('place.index')); ?>" class="btn btn-secondary btn-sm">Index</a>
</div>
</div>

<div class="card sub-card" style="margin-top: 16px;">
<div class="card-header"><strong>Subscription payments</strong> <small class="text-muted">(latest 10)</small></div>
<div class="table-responsive">
<table class="sub-table">
    <thead>
        <tr><th>#</th><th>Amount</th><th>Months</th><th>Starts</th><th>Ends</th><th>Notes</th><th>State</th><th></th></tr>
    </thead>
    <tbody>
        <?php $__empty_1 = true; $__currentLoopData = $place->subscriptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sub): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <tr>
            <td><?php echo e($sub->id); ?></td>
            <td><?php echo e($sub->subscription_amount); ?> <?php echo e($sub->subscription_currency); ?></td>
            <td><?php echo e($sub->subscription_period_months); ?></td>
            <td><?php echo e($sub->subscription_starts_at?->timezone($tz)->format('Y-m-d H:i')); ?></td>
            <td><?php echo e($sub->subscription_ends_at?->timezone($tz)->format('Y-m-d H:i')); ?></td>
            <td class="sub-notes" dir="auto"><?php echo e($sub->subscription_notes ?? '-'); ?></td>
            <td>
                <?php if($sub->subscription_cancelled_at): ?>
                    <span class="sub-pill is-cancelled">Cancelled <?php echo e($sub->subscription_cancelled_at->timezone($tz)->format('Y-m-d')); ?></span>
                <?php elseif($sub->subscription_ends_at?->isPast()): ?>
                    <span class="sub-pill is-ended">Ended</span>
                <?php else: ?>
                    <span class="sub-pill is-active">Active</span>
                <?php endif; ?>
            </td>
            <td class="text-end">
                <button type="button" class="sub-del" onclick="deleteSubscription(<?php echo e($sub->id); ?>)">Delete</button>
            </td>
        </tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <tr><td colspan="8" class="sub-empty">No payments yet.</td></tr>
        <?php endif; ?>
    </tbody>
</table>
</div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('scripts'); ?>
<script>
function approvePlace(id){
storeRoute('/cms/admins/place_approve/' + id, new FormData());
}

function rejectPlace(id){
Swal.fire({
title: 'رفض المحل؟',
icon: 'warning',
showCancelButton: true,
confirmButtonText: 'رفض',
cancelButtonText: 'إلغاء',
}).then((result) => {
if (result.isConfirmed) {
    storeRoute('/cms/admins/place_reject/' + id, new FormData());
}
});
}

function subscribePlace(id){
Swal.fire({
title: <?php echo json_encode($isPaid ? 'تجديد الباقة؟' : 'تفعيل الباقة؟', 15, 512) ?>,
html: <?php echo json_encode('المبلغ: '.config('subscription.price').' '.config('subscription.currency').' — المدة: '.config('subscription.period_months').' شهر'.($isPaid ? '<br>التجديد يبدأ من نهاية الباقة الحالية.' : ''), 15, 512) ?>,
icon: 'question',
input: 'text',
inputPlaceholder: 'ملاحظة (اختياري)',
inputAttributes: { maxlength: 255 },
showCancelButton: true,
confirmButtonText: 'تأكيد',
cancelButtonText: 'إلغاء',
}).then((result) => {
if (result.isConfirmed) {
    const data = new FormData();
    if (result.value) {
        data.append('notes', result.value);
    }
    storeRoute('/cms/admins/place_subscribe/' + id, data);
}
});
}

function cancelSubscription(id){
Swal.fire({
title: 'إلغاء الباقة؟',
text: 'سيرجع المحل مجانياً فوراً ويبقى سجل الدفعات.',
icon: 'warning',
showCancelButton: true,
confirmButtonText: 'إلغاء الباقة',
cancelButtonText: 'رجوع',
}).then((result) => {
if (result.isConfirmed) {
    storeRoute('/cms/admins/place_cancel_subscription/' + id, new FormData());
}
});
}

function deleteSubscription(id){
Swal.fire({
title: 'حذف سجل الاشتراك؟',
text: 'إذا كان الاشتراك فعّالاً سيرجع المحل مجانياً. لا يمكن التراجع عن الحذف.',
icon: 'warning',
showCancelButton: true,
confirmButtonText: 'حذف',
cancelButtonText: 'إلغاء',
}).then((result) => {
if (result.isConfirmed) {
    axios.delete('/cms/admins/place_subscription/' + id)
        .then(function (response) { window.location = response.data.redirect; })
        .catch(function (error) {
            showMessage(error.response ? error.response.data : { icon: 'error', title: 'Delete failed' });
        });
}
});
}

function deletePlace(id){
Swal.fire({
title: 'هل أنت متأكد من عملية الحذف ؟',
text: 'سيُحذف المحل مع كل بياناته وسجل اشتراكاته، ولا يمكن التراجع.',
icon: 'warning',
showCancelButton: true,
confirmButtonText: 'نعم',
cancelButtonText: 'لا',
}).then((result) => {
if (result.isConfirmed) {
    axios.delete('/cms/admins/place/' + id)
        .then(function () { window.location = '<?php echo e(route('place.index')); ?>'; })
        .catch(function (error) {
            showMessage(error.response ? error.response.data : { icon: 'error', title: 'Delete failed' });
        });
}
});
}
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('cms.parent', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\wamp64\www\gaza-market\resources\views/cms/place/show.blade.php ENDPATH**/ ?>