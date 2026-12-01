<?php $__env->startSection('title', 'edit area'); ?>

<?php $__env->startSection('styles'); ?>

<?php $__env->stopSection(); ?>


<?php $__env->startSection('content'); ?>
    <div class="card">
    <div class="card-header">
        <strong>Editing area details.</strong>
    </div>
    <div class="card-body card-body">
        <form id="create_form">
            <div class="row">
                <div class="col-lg-6 mb-3">
                    <label for="area_name_en" class="form-control-label">Area Name (English)</label>
                    <input type="text" id="area_name_en" name="area_name_en" maxlength="45"
                    value="<?php echo e($area->area_name_en); ?>" placeholder="Enter Area Name in English.." class="form-control">
                    <span class="help-block">Please enter the area name in English</span>
                </div>
                <div class="col-lg-6 mb-3">
                    <label for="area_name_ar" class="form-control-label">Area Name (Arabic)</label>
                    <input type="text" id="area_name_ar" name="area_name_ar" maxlength="45"
                    value="<?php echo e($area->area_name_ar); ?>" placeholder="Enter Area Name in Arabic.." class="form-control">
                    <span class="help-block">Please enter the area name in Arabic</span>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-6 mb-3">
                    <label for="region_id" class="form-control-label">Region</label>
                    <select id="region_id" name="region_id" class="form-control">
                        <option value="">Select Region</option>
                        <?php $__currentLoopData = $regions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $region): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($region->id); ?>" <?php if($area->region_id == $region->id): echo 'selected'; endif; ?>><?php echo e($region->region_name_en); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <span class="help-block">Please select the region of this area</span>
                </div>
                <div class="col-lg-6 mb-3">
                    <label for="area_sort_order" class="form-control-label">Sort Order</label>
                    <input type="number" id="area_sort_order" name="area_sort_order" min="0" max="127"
                    value="<?php echo e($area->area_sort_order); ?>" placeholder="Enter Sort Order.." class="form-control">
                    <span class="help-block">Please enter the sort order (0 - 127)</span>
                </div>
            </div>
        </form>
    </div>
    <div class="card-footer">
        <button type="button" onclick="performUpdate(<?php echo e($area->id); ?>)" class="btn btn-primary btn-sm">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-plus preview-icon"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
            Update
        </button>
        <a href="<?php echo e(route('area.index')); ?>" type="button" class="btn btn-secondary btn-sm">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-table-of-contents preview-icon"><path d="M16 5H3"/><path d="M16 12H3"/><path d="M16 19H3"/><path d="M21 5h.01"/><path d="M21 12h.01"/><path d="M21 19h.01"/></svg>
            Index
        </a>

    </div>
</div>
<?php $__env->stopSection(); ?>


<?php $__env->startSection('scripts'); ?>
<script>
    function performUpdate(id){
        let formData = new FormData();
        formData.append('area_name_en', document.getElementById('area_name_en').value);
        formData.append('area_name_ar', document.getElementById('area_name_ar').value);
        formData.append('region_id', document.getElementById('region_id').value);
        formData.append('area_sort_order', document.getElementById('area_sort_order').value);
        storeRoute('/cms/admins/area_update/' + id, formData);
    }
    </script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('cms.parent', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\wamp64\www\gaza-market\resources\views\cms\area\edit.blade.php ENDPATH**/ ?>