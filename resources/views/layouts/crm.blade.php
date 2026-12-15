<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="only light">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Mini CRM') · Mini CRM</title>
    @vite(['resources/css/crm.css'])
</head>
<body>

<div class="crm-shell">
    <aside class="crm-sidebar" id="crmSidebar" aria-label="Navigasi utama">
        <a class="crm-brand" href="{{ route('dashboard') }}">
            <span class="crm-brand-mark">C</span>
            <span>Mini CRM</span>
        </a>
        <nav class="crm-nav">
            @foreach ($menu as [$routeName, $label, $icon, $active])
                <a href="{{ route($routeName) }}" class="crm-nav-link {{ $active ? 'active' : '' }}" @if ($active) aria-current="page" @endif>
                    <i class="bi {{ $icon }}"></i><span>{{ $label }}</span>
                </a>
            @endforeach
        </nav>
        <div class="crm-sidebar-foot">
            <div class="small text-white-50">Masuk sebagai</div>
            <div class="fw-semibold text-white">{{ $authUser->name }}</div>
            <span class="badge crm-role">{{ ucfirst($authUser->role) }}</span>
        </div>
    </aside>
    <div class="crm-backdrop" id="crmBackdrop"></div>

    <div class="crm-main">
        <header class="crm-topbar">
            <button class="btn btn-light border-0 d-lg-none" id="crmMenuBtn" type="button" aria-label="Buka menu" aria-controls="crmSidebar" aria-expanded="false">
                <i class="bi bi-list fs-5"></i>
            </button>
            <h1 class="crm-page-title">@yield('title', 'Mini CRM')</h1>

            <div class="ms-auto d-flex align-items-center gap-2 flex-shrink-0">
                <div class="dropdown">
                    <button class="btn btn-light border-0 position-relative" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-label="Pengingat follow-up">
                        <i class="bi bi-bell fs-5"></i>
                        @if ($reminderCount > 0)
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $reminderCount > 9 ? '9+' : $reminderCount }}</span>
                        @endif
                    </button>
                    <div class="dropdown-menu dropdown-menu-end crm-reminder p-0">
                        <div class="px-3 py-2 border-bottom fw-semibold">Reminder Follow Up</div>
                        @forelse ($reminders as $reminder)
                            <a href="{{ route('leads.show', $reminder->lead_id) }}" class="dropdown-item py-2 text-wrap">
                                <div class="small fw-semibold">{{ $reminder->lead->contact->name }}</div>
                                <div class="small text-muted">{{ $reminder->next_action ?? 'Tindak lanjut' }}</div>
                                <div class="small {{ $reminder->isOverdue() ? 'text-danger' : 'text-primary' }}">
                                    <i class="bi {{ $reminder->isOverdue() ? 'bi-exclamation-circle' : 'bi-clock' }}"></i>
                                    {{ $reminder->next_followup_at->format('d M Y H:i') }}{{ $reminder->isOverdue() ? ' · terlambat' : '' }}@if ($reminder->isReminderActive() && ! $reminder->isOverdue()) · <strong>segera</strong>@endif
                                </div>
                            </a>
                        @empty
                            <div class="px-3 py-4 text-center text-muted small">Tidak ada reminder baru</div>
                        @endforelse
                        <a href="{{ route('follow-ups.index', ['tab' => 'today']) }}" class="dropdown-item text-center small text-primary border-top py-2">Lihat semua</a>
                    </div>
                </div>

                <div class="dropdown">
                    <button class="btn btn-light border-0 d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-label="Menu akun">
                        <span class="crm-avatar">{{ $initial }}</span>
                        <span class="text-start d-none d-sm-block lh-sm">
                            <span class="d-block fw-semibold small">{{ $authUser->name }}</span>
                            <span class="d-block text-muted small-role">{{ ucfirst($authUser->role) }}</span>
                        </span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end">
                        <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#changePasswordModal">
                            <i class="bi bi-key me-2"></i>Ubah Password
                        </button>
                        <div class="dropdown-divider"></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="dropdown-item"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="crm-content">
            @if (session('success'))
                <div class="alert alert-success d-flex align-items-center gap-2 border-0 shadow-sm" role="alert">
                    <i class="bi bi-check-circle-fill"></i><div>{{ session('success') }}</div>
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger d-flex align-items-center gap-2 border-0 shadow-sm" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i><div>{{ session('error') }}</div>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

@stack('scripts')
<div class="modal fade" id="changePasswordModal" tabindex="-1" aria-labelledby="changePasswordModalLabel" aria-hidden="true" @if ($errors->updatePassword->any()) data-auto-open-modal @endif>
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('password.update') }}" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title" id="changePasswordModalLabel">Ubah Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="current_password" class="form-label">Password Saat Ini</label>
                    <input id="current_password" name="current_password" type="password" class="form-control @error('current_password', 'updatePassword') is-invalid @enderror" required autocomplete="current-password">
                    @error('current_password', 'updatePassword')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label for="new_password" class="form-label">Password Baru</label>
                    <input id="new_password" name="password" type="password" class="form-control @error('password', 'updatePassword') is-invalid @enderror" minlength="8" required autocomplete="new-password">
                    @error('password', 'updatePassword')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-0">
                    <label for="new_password_confirmation" class="form-label">Konfirmasi Password Baru</label>
                    <input id="new_password_confirmation" name="password_confirmation" type="password" class="form-control" minlength="8" required autocomplete="new-password">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Password</button>
            </div>
        </form>
    </div>
</div>
@vite(['resources/js/crm.js'])
</body>
</html>
