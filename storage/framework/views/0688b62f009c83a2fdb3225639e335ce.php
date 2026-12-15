
<form method="POST" action="<?php echo e($action); ?>" class="row g-2">
    <?php echo csrf_field(); ?>
    <?php if($followUp->exists): ?>
        <?php echo method_field('PUT'); ?>
    <?php endif; ?>

    <div class="col-md-4">
        <label class="form-label small">Waktu aktivitas</label>
        <input type="datetime-local" name="activity_datetime" required
               class="form-control <?php $__errorArgs = ['activity_datetime'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
               value="<?php echo e(old('activity_datetime', $followUp->activity_datetime?->format('Y-m-d\TH:i'))); ?>">
        <?php $__errorArgs = ['activity_datetime'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
    <div class="col-md-4">
        <label class="form-label small">Kanal</label>
        <select name="channel" class="form-select">
            <?php $__currentLoopData = \App\Models\FollowUp::CHANNELS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $channel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($channel); ?>" <?php if(old('channel', $followUp->channel?->value) === $channel): echo 'selected'; endif; ?>><?php echo e($channel); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label small">Jadwal berikutnya</label>
        <input type="datetime-local" name="next_followup_at"
               class="form-control <?php $__errorArgs = ['next_followup_at'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
               value="<?php echo e(old('next_followup_at', $followUp->next_followup_at?->format('Y-m-d\TH:i'))); ?>">
        <?php $__errorArgs = ['next_followup_at'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
    <div class="col-md-4">
        <label class="form-label small">Reminder</label>
        <select name="reminder_minutes" class="form-select <?php $__errorArgs = ['reminder_minutes'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
            <option value="">Tanpa reminder</option>
            <?php $__currentLoopData = \App\Models\FollowUp::REMINDER_OPTIONS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $minutes => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($minutes); ?>" <?php if((string) old('reminder_minutes', $followUp->reminder_minutes) === (string) $minutes): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <?php $__errorArgs = ['reminder_minutes'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
    <div class="col-12">
        <textarea name="activity_summary" rows="2" required placeholder="Ringkasan aktivitas"
                  class="form-control <?php $__errorArgs = ['activity_summary'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"><?php echo e(old('activity_summary', $followUp->activity_summary)); ?></textarea>
        <?php $__errorArgs = ['activity_summary'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
    <div class="col-md-6">
        <input name="followup_result" class="form-control" placeholder="Hasil tindak lanjut"
               value="<?php echo e(old('followup_result', $followUp->followup_result)); ?>">
    </div>
    <div class="col-md-6">
        <input name="next_action" class="form-control" placeholder="Tindakan berikutnya"
               value="<?php echo e(old('next_action', $followUp->next_action)); ?>">
    </div>
    <div class="col-12">
        <button class="btn btn-sm btn-primary"><?php echo e($followUp->exists ? 'Perbarui Follow-up' : 'Catat Follow-up'); ?></button>
    </div>
</form>
<?php /**PATH D:\Downloads\mini-crm-login-ui-updated-v2\mini-crm-login-ui-updated\resources\views/follow-ups/_form.blade.php ENDPATH**/ ?>