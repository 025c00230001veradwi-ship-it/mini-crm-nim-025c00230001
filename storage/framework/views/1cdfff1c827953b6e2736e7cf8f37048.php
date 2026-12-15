<?php $__env->startSection('title', 'Customer'); ?>

<?php
    $sortLabels = ['terbaru' => 'Terbaru', 'terlama' => 'Terlama', 'nama' => 'Nama A-Z', 'nama_desc' => 'Nama Z-A'];
    $kpis = [
        ['Total Customer', $stats['total'], 'bi-people', 'tone-indigo'],
        ['Sudah Customer', $stats['customers'], 'bi-patch-check', 'tone-green'],
        ['Masih Prospect', $stats['prospects'], 'bi-hourglass-split', 'tone-amber'],
        ['Baru Bulan Ini', $stats['newThisMonth'], 'bi-person-plus', 'tone-sky'],
        ['Customer VIP', $stats['vip'], 'bi-gem', 'tone-indigo'],
        ['Belum Punya Lead', $stats['withoutLead'], 'bi-bullseye', 'tone-slate'],
    ];
    $select = function (string $name, string $placeholder, $items) use ($params) {
        $html = '<select name="'.$name.'" class="form-select"><option value="">'.e($placeholder).'</option>';
        foreach ($items as $value => $label) {
            $html .= '<option value="'.e($value).'"'.(($params[$name] ?? null) === (string) $value ? ' selected' : '').'>'.e($label).'</option>';
        }

        return new \Illuminate\Support\HtmlString($html.'</select>');
    };
    $asMap = fn ($collection) => collect($collection)->mapWithKeys(fn ($v) => [$v => $v])->all();
?>

<?php $__env->startSection('content'); ?>
<div class="page-head">
    <div>
        <h2>Customer Management</h2>
        <p>Kelola data customer, kontak, dan riwayat hubungan bisnis.</p>
    </div>
    <div class="page-head-actions">
        <a href="<?php echo e(route('contacts.export', array_filter($params))); ?>" class="btn btn-outline-secondary bg-white"><i class="bi bi-download me-1"></i>Export CSV</a>
        <a href="<?php echo e(route('contacts.create')); ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Tambah Customer</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <?php $__currentLoopData = $kpis; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $value, $icon, $tone]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="col-6 col-md-4 col-xl">
            <div class="card kpi"><div><div class="kpi-label"><?php echo e($label); ?></div><div class="kpi-value"><?php echo e(number_format($value)); ?></div></div>
                <span class="kpi-icon <?php echo e($tone); ?>"><i class="bi <?php echo e($icon); ?>"></i></span></div>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="<?php echo e(route('contacts.index')); ?>">
            <div class="row g-2 align-items-center">
                <div class="col-lg">
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                        <input name="search" value="<?php echo e($params['search']); ?>" class="form-control" placeholder="Cari nama, perusahaan, atau email">
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3"><?php echo e($select('sort', 'Urutkan: Terbaru', collect($sortLabels)->except('terbaru')->all())); ?></div>
                <div class="col-auto">
                    <button class="btn btn-outline-primary position-relative" type="button" data-bs-toggle="collapse" data-bs-target="#filterPanel" aria-expanded="<?php echo e($activeFilters ? 'true' : 'false'); ?>">
                        <i class="bi bi-funnel me-1"></i>Filter
                        <?php if($activeFilters): ?><span class="badge rounded-pill bg-primary ms-1"><?php echo e($activeFilters); ?></span><?php endif; ?>
                    </button>
                </div>
                <div class="col-auto"><button class="btn btn-primary">Cari</button></div>
            </div>

            <div class="collapse <?php echo e($activeFilters ? 'show' : ''); ?> mt-3 pt-3 border-top" id="filterPanel">
                <div class="row g-3">
                    <div class="col-6 col-lg-3"><label class="form-label small fw-semibold">Status</label><?php echo e($select('status', 'Semua status', ['Prospect' => 'Prospect', 'Customer' => 'Customer'])); ?></div>
                    <div class="col-6 col-lg-3"><label class="form-label small fw-semibold">Tipe</label><?php echo e($select('type', 'Semua tipe', ['Individual' => 'Individual', 'Company' => 'Company'])); ?></div>
                    <div class="col-6 col-lg-3"><label class="form-label small fw-semibold">Segmen</label><?php echo e($select('segment', 'Semua segmen', $asMap($options['segment']))); ?></div>
                    <div class="col-6 col-lg-3"><label class="form-label small fw-semibold">Sumber</label><?php echo e($select('source', 'Semua sumber', $asMap($options['source']))); ?></div>
                    <div class="col-6 col-lg-3"><label class="form-label small fw-semibold">Industri</label><?php echo e($select('industry', 'Semua industri', $asMap($options['industry']))); ?></div>
                    <div class="col-6 col-lg-3"><label class="form-label small fw-semibold">Kota</label><?php echo e($select('city', 'Semua kota', $asMap($options['city']))); ?></div>
                    <div class="col-6 col-lg-3"><label class="form-label small fw-semibold">Lead</label><?php echo e($select('has_lead', 'Semua', ['ada' => 'Ada Lead', 'belum' => 'Belum Ada Lead'])); ?></div>
                    <div class="col-6 col-lg-3"><label class="form-label small fw-semibold">Terdaftar dari</label><input type="date" name="from" value="<?php echo e($params['from']); ?>" class="form-control"></div>
                    <div class="col-6 col-lg-3"><label class="form-label small fw-semibold">Terdaftar sampai</label><input type="date" name="to" value="<?php echo e($params['to']); ?>" class="form-control"></div>
                </div>
                <div class="mt-3 d-flex flex-wrap gap-2">
                    <button class="btn btn-primary">Terapkan</button>
                    <a href="<?php echo e(route('contacts.index')); ?>" class="btn btn-outline-secondary">Reset</a>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
    <form method="GET" action="<?php echo e(route('contacts.index')); ?>" class="d-flex align-items-center gap-2">
        <?php $__currentLoopData = array_filter($params, fn ($v, $k) => $v !== null && $k !== 'per_page', ARRAY_FILTER_USE_BOTH); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $val): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <input type="hidden" name="<?php echo e($key); ?>" value="<?php echo e($val); ?>">
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <label for="per_page" class="small text-muted mb-0">Per halaman</label>
        <select id="per_page" name="per_page" class="form-select form-select-sm w-auto" data-autosubmit>
            <?php $__currentLoopData = $perPageOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $opt): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($opt); ?>" <?php if($perPage === $opt): echo 'selected'; endif; ?>><?php echo e($opt); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
    </form>
    <div class="btn-group btn-group-sm" role="group" aria-label="Mode tampilan">
        <a href="<?php echo e(route('contacts.index', array_merge(array_filter($params), ['view' => 'table']))); ?>"
           class="btn <?php echo e($viewMode === 'table' ? 'btn-primary' : 'btn-outline-secondary bg-white'); ?>"
           aria-label="Tampilan daftar"><i class="bi bi-list-ul"></i></a>
        <a href="<?php echo e(route('contacts.index', array_merge(array_filter($params), ['view' => 'grid']))); ?>"
           class="btn <?php echo e($viewMode === 'grid' ? 'btn-primary' : 'btn-outline-secondary bg-white'); ?>"
           aria-label="Tampilan kartu"><i class="bi bi-grid-3x3-gap"></i></a>
    </div>
</div>

<?php if($viewMode === 'grid'): ?>
    <?php if($contacts->isEmpty()): ?>
        <?php if (isset($component)) { $__componentOriginal53747ceb358d30c0105769f8471417f6 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal53747ceb358d30c0105769f8471417f6 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.card','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?><div class="text-center text-muted py-4"><?php echo e($activeFilters || $params['search'] ? 'Tidak ada customer yang cocok dengan filter.' : 'Belum ada data customer.'); ?></div> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal53747ceb358d30c0105769f8471417f6)): ?>
<?php $attributes = $__attributesOriginal53747ceb358d30c0105769f8471417f6; ?>
<?php unset($__attributesOriginal53747ceb358d30c0105769f8471417f6); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal53747ceb358d30c0105769f8471417f6)): ?>
<?php $component = $__componentOriginal53747ceb358d30c0105769f8471417f6; ?>
<?php unset($__componentOriginal53747ceb358d30c0105769f8471417f6); ?>
<?php endif; ?>
    <?php else: ?>
        <div class="row g-3 mb-3">
            <?php $__currentLoopData = $contacts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $contact): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="col-md-6 col-xl-4">
                    <div class="card h-100">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <div class="small text-muted"><?php echo e($contact->contact_code); ?></div>
                                    <a href="<?php echo e(route('contacts.show', $contact)); ?>" class="fw-semibold text-decoration-none text-reset"><?php echo e($contact->name); ?></a>
                                    <?php if($contact->company_name): ?><div class="small text-muted"><?php echo e($contact->company_name); ?></div><?php endif; ?>
                                </div>
                                <?php if (isset($component)) { $__componentOriginal8c81617a70e11bcf247c4db924ab1b62 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8c81617a70e11bcf247c4db924ab1b62 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.status-badge','data' => ['prefix' => 'life','value' => $contact->lifecycle_status]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('status-badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['prefix' => 'life','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($contact->lifecycle_status)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8c81617a70e11bcf247c4db924ab1b62)): ?>
<?php $attributes = $__attributesOriginal8c81617a70e11bcf247c4db924ab1b62; ?>
<?php unset($__attributesOriginal8c81617a70e11bcf247c4db924ab1b62); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8c81617a70e11bcf247c4db924ab1b62)): ?>
<?php $component = $__componentOriginal8c81617a70e11bcf247c4db924ab1b62; ?>
<?php unset($__componentOriginal8c81617a70e11bcf247c4db924ab1b62); ?>
<?php endif; ?>
                            </div>
                            <div class="small text-muted mb-3">
                                <?php if($contact->email): ?><div><i class="bi bi-envelope me-1"></i><?php echo e($contact->email); ?></div><?php endif; ?>
                                <?php if($contact->phone): ?><div><i class="bi bi-telephone me-1"></i><?php echo e($contact->phone); ?></div><?php endif; ?>
                                <div><i class="bi bi-bullseye me-1"></i><?php echo e($contact->leads_count); ?> lead · <?php echo e($contact->assignedSales?->name ?? '-'); ?></div>
                            </div>
                            <div class="mt-auto d-flex justify-content-end gap-2">
                                <a href="<?php echo e(route('contacts.show', $contact)); ?>" class="btn btn-sm btn-outline-primary">Detail</a>
                                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('update', $contact)): ?>
                                    <a href="<?php echo e(route('contacts.edit', $contact)); ?>" class="btn btn-sm btn-outline-secondary">Ubah</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <small class="text-muted">Menampilkan <?php echo e($contacts->firstItem()); ?>-<?php echo e($contacts->lastItem()); ?> dari <?php echo e($contacts->total()); ?> customer</small>
            <?php echo e($contacts->links()); ?>

        </div>
    <?php endif; ?>
<?php else: ?>
<?php if (isset($component)) { $__componentOriginal53747ceb358d30c0105769f8471417f6 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal53747ceb358d30c0105769f8471417f6 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.card','data' => ['flush' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['flush' => true]); ?>
    <?php if (isset($component)) { $__componentOriginal163c8ba6efb795223894d5ffef5034f5 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal163c8ba6efb795223894d5ffef5034f5 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.table','data' => ['headers' => ['Customer', 'Kontak', '~Lokasi', 'Status', 'Lead', '~Sales', '>Aksi'],'empty' => $contacts->isEmpty(),'emptyText' => $activeFilters || $params['search'] ? 'Tidak ada customer yang cocok dengan filter.' : 'Belum ada data customer.','icon' => 'bi-people']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('table'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['headers' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(['Customer', 'Kontak', '~Lokasi', 'Status', 'Lead', '~Sales', '>Aksi']),'empty' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($contacts->isEmpty()),'empty-text' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($activeFilters || $params['search'] ? 'Tidak ada customer yang cocok dengan filter.' : 'Belum ada data customer.'),'icon' => 'bi-people']); ?>
        <?php $__currentLoopData = $contacts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $contact): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <tr>
                <td>
                    <a href="<?php echo e(route('contacts.show', $contact)); ?>" class="fw-semibold text-decoration-none text-reset"><?php echo e($contact->name); ?></a>
                    <div class="small text-muted"><?php echo e($contact->contact_code); ?><?php if($contact->company_name): ?> · <?php echo e($contact->company_name); ?><?php endif; ?></div>
                    <div class="small text-muted d-md-none"><?php echo e(collect([$contact->city, $contact->province])->filter()->implode(', ') ?: '-'); ?> · <?php echo e($contact->assignedSales?->name ?? '-'); ?></div>
                </td>
                <td class="small">
                    <?php if($contact->email): ?><div><i class="bi bi-envelope text-muted me-1"></i><?php echo e($contact->email); ?></div><?php endif; ?>
                    <?php if($contact->phone): ?><div><i class="bi bi-telephone text-muted me-1"></i><?php echo e($contact->phone); ?></div><?php endif; ?>
                    <?php if(! $contact->email && ! $contact->phone): ?><span class="text-muted">-</span><?php endif; ?>
                </td>
                <td class="small d-none d-md-table-cell"><?php echo e(collect([$contact->city, $contact->province])->filter()->implode(', ') ?: '-'); ?><?php if($contact->segment): ?><div class="text-muted"><?php echo e($contact->segment); ?></div><?php endif; ?></td>
                <td><?php if (isset($component)) { $__componentOriginal8c81617a70e11bcf247c4db924ab1b62 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8c81617a70e11bcf247c4db924ab1b62 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.status-badge','data' => ['prefix' => 'life','value' => $contact->lifecycle_status]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('status-badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['prefix' => 'life','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($contact->lifecycle_status)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8c81617a70e11bcf247c4db924ab1b62)): ?>
<?php $attributes = $__attributesOriginal8c81617a70e11bcf247c4db924ab1b62; ?>
<?php unset($__attributesOriginal8c81617a70e11bcf247c4db924ab1b62); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8c81617a70e11bcf247c4db924ab1b62)): ?>
<?php $component = $__componentOriginal8c81617a70e11bcf247c4db924ab1b62; ?>
<?php unset($__componentOriginal8c81617a70e11bcf247c4db924ab1b62); ?>
<?php endif; ?></td>
                <td><span class="badge text-bg-light border"><?php echo e($contact->leads_count); ?></span></td>
                <td class="small d-none d-md-table-cell"><?php echo e($contact->assignedSales?->name ?? '-'); ?></td>
                <?php if (isset($component)) { $__componentOriginal46b3bac9d56bec6271aaffa668486026 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal46b3bac9d56bec6271aaffa668486026 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.row-actions','data' => ['show' => route('contacts.show', $contact),'edit' => route('contacts.edit', $contact),'destroy' => route('contacts.destroy', $contact),'model' => $contact,'confirm' => 'Hapus customer ini?']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('row-actions'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['show' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('contacts.show', $contact)),'edit' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('contacts.edit', $contact)),'destroy' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('contacts.destroy', $contact)),'model' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($contact),'confirm' => 'Hapus customer ini?']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal46b3bac9d56bec6271aaffa668486026)): ?>
<?php $attributes = $__attributesOriginal46b3bac9d56bec6271aaffa668486026; ?>
<?php unset($__attributesOriginal46b3bac9d56bec6271aaffa668486026); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal46b3bac9d56bec6271aaffa668486026)): ?>
<?php $component = $__componentOriginal46b3bac9d56bec6271aaffa668486026; ?>
<?php unset($__componentOriginal46b3bac9d56bec6271aaffa668486026); ?>
<?php endif; ?>
            </tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal163c8ba6efb795223894d5ffef5034f5)): ?>
<?php $attributes = $__attributesOriginal163c8ba6efb795223894d5ffef5034f5; ?>
<?php unset($__attributesOriginal163c8ba6efb795223894d5ffef5034f5); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal163c8ba6efb795223894d5ffef5034f5)): ?>
<?php $component = $__componentOriginal163c8ba6efb795223894d5ffef5034f5; ?>
<?php unset($__componentOriginal163c8ba6efb795223894d5ffef5034f5); ?>
<?php endif; ?>
    <?php if($contacts->total() > 0): ?>
         <?php $__env->slot('footer', null, []); ?> 
            <small class="text-muted">Menampilkan <?php echo e($contacts->firstItem()); ?>-<?php echo e($contacts->lastItem()); ?> dari <?php echo e($contacts->total()); ?> customer</small>
            <?php echo e($contacts->links()); ?>

         <?php $__env->endSlot(); ?>
    <?php endif; ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal53747ceb358d30c0105769f8471417f6)): ?>
<?php $attributes = $__attributesOriginal53747ceb358d30c0105769f8471417f6; ?>
<?php unset($__attributesOriginal53747ceb358d30c0105769f8471417f6); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal53747ceb358d30c0105769f8471417f6)): ?>
<?php $component = $__componentOriginal53747ceb358d30c0105769f8471417f6; ?>
<?php unset($__componentOriginal53747ceb358d30c0105769f8471417f6); ?>
<?php endif; ?>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.crm', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Downloads\mini-crm-login-ui-updated-v2\mini-crm-login-ui-updated\resources\views/contacts/index.blade.php ENDPATH**/ ?>