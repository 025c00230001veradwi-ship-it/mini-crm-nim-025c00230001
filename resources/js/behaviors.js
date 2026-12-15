/**
 * Perilaku UI umum berbasis atribut data-*, menggantikan atribut inline (onclick/onsubmit/onchange)
 * agar Content-Security-Policy tidak memerlukan 'unsafe-inline' pada script-src.
 *
 *  - data-confirm="pesan"   pada <form> atau tombol: minta konfirmasi sebelum submit.
 *  - data-autosubmit        pada <select>/<input>: submit form saat nilainya berubah.
 *  - data-submit-form       pada tautan: submit form induk (mis. Log Out).
 */
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form instanceof HTMLFormElement && form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
    }
});

document.addEventListener('click', (event) => {
    const target = event.target instanceof Element ? event.target : null;
    if (!target) {
        return;
    }

    const confirmer = target.closest('button[data-confirm], input[data-confirm]');
    if (confirmer && !window.confirm(confirmer.dataset.confirm)) {
        event.preventDefault();
        return;
    }

    const submitter = target.closest('[data-submit-form]');
    if (submitter) {
        event.preventDefault();
        submitter.closest('form')?.submit();
        return;
    }

    const passwordToggle = target.closest('[data-toggle-password]');
    if (passwordToggle) {
        const selector = passwordToggle.getAttribute('data-toggle-password');
        const input = selector ? document.querySelector(selector) : null;
        if (input instanceof HTMLInputElement) {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';

            const eyeOpen = passwordToggle.querySelector('[data-eye-open]');
            const eyeClosed = passwordToggle.querySelector('[data-eye-closed]');
            if (eyeOpen && eyeClosed) {
                eyeOpen.classList.toggle('hidden', show);
                eyeClosed.classList.toggle('hidden', !show);
                passwordToggle.setAttribute('aria-pressed', show ? 'true' : 'false');
                const label = show ? passwordToggle.dataset.labelHide : passwordToggle.dataset.labelShow;
                if (label) {
                    passwordToggle.setAttribute('aria-label', label);
                }
            } else {
                passwordToggle.textContent = show ? 'Sembunyikan' : 'Tampilkan';
            }
            input.focus({ preventScroll: true });
        }
    }
});

document.addEventListener('change', (event) => {
    const target = event.target;
    if (target instanceof Element && target.hasAttribute('data-autosubmit')) {
        target.closest('form')?.submit();
    }
});

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-auto-open-modal]').forEach((el) => {
        if (window.bootstrap?.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(el).show();
        }
    });

    const board = document.querySelector('[data-pipeline-board]');
    const moveForm = document.getElementById('pipelineMoveForm');
    if (board && moveForm instanceof HTMLFormElement) {
        let draggedCard = null;
        let pendingUrl = '';

        const submitMove = (url, stage, reason = '') => {
            moveForm.action = url;
            moveForm.querySelector('input[name="pipeline_status"]').value = stage;
            moveForm.querySelector('input[name="lost_reason"]').value = reason;
            moveForm.submit();
        };

        board.addEventListener('dragstart', (event) => {
            const card = event.target instanceof Element ? event.target.closest('.kan-card[draggable="true"]') : null;
            if (!card) {
                return;
            }
            draggedCard = card;
            card.classList.add('is-dragging');
            if (event.dataTransfer) {
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', card.dataset.leadId || '');
            }
        });

        board.addEventListener('dragend', () => {
            draggedCard?.classList.remove('is-dragging');
            draggedCard = null;
            board.querySelectorAll('.kan-col.is-drop-target').forEach((col) => col.classList.remove('is-drop-target'));
        });

        board.addEventListener('dragover', (event) => {
            if (!draggedCard) {
                return;
            }
            const col = event.target instanceof Element ? event.target.closest('.kan-col[data-stage]') : null;
            if (!col) {
                return;
            }
            event.preventDefault();
            board.querySelectorAll('.kan-col.is-drop-target').forEach((other) => {
                if (other !== col) {
                    other.classList.remove('is-drop-target');
                }
            });
            col.classList.add('is-drop-target');
        });

        board.addEventListener('dragleave', (event) => {
            const col = event.target instanceof Element ? event.target.closest('.kan-col[data-stage]') : null;
            if (col && event.relatedTarget instanceof Node && !col.contains(event.relatedTarget)) {
                col.classList.remove('is-drop-target');
            }
        });

        board.addEventListener('drop', (event) => {
            const col = event.target instanceof Element ? event.target.closest('.kan-col[data-stage]') : null;
            if (!col || !draggedCard) {
                return;
            }
            event.preventDefault();
            col.classList.remove('is-drop-target');

            const targetStage = col.dataset.stage || '';
            const currentStage = draggedCard.dataset.leadStage || '';
            const statusUrl = draggedCard.dataset.statusUrl || '';
            if (!targetStage || !statusUrl || targetStage === currentStage) {
                return;
            }

            if (targetStage === 'Lost') {
                const modalEl = document.getElementById('lostReasonModal');
                const inputEl = document.getElementById('pipelineLostReasonInput');
                if (modalEl && inputEl instanceof HTMLInputElement && window.bootstrap?.Modal) {
                    pendingUrl = statusUrl;
                    inputEl.value = '';
                    window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
                    window.setTimeout(() => inputEl.focus(), 150);
                    return;
                }
            }

            submitMove(statusUrl, targetStage);
        });

        const lostForm = document.getElementById('lostReasonForm');
        if (lostForm instanceof HTMLFormElement) {
            lostForm.addEventListener('submit', (event) => {
                event.preventDefault();
                const inputEl = document.getElementById('pipelineLostReasonInput');
                const reason = inputEl instanceof HTMLInputElement ? inputEl.value.trim() : '';
                if (!reason || !pendingUrl) {
                    inputEl?.focus();
                    return;
                }
                submitMove(pendingUrl, 'Lost', reason);
            });
        }
    }
});

/**
 * UX halaman login (tanpa skrip inline agar tetap sesuai CSP):
 *  - peringatan Caps Lock pada kolom password ([data-caps-source] + [data-caps-hint]);
 *  - tombol Login dinonaktifkan sesaat setelah submit agar tidak terkirim ganda ([data-login-form]).
 */
const syncCapsHint = (event) => {
    const input = event.target;
    if (!(input instanceof HTMLInputElement) || !input.hasAttribute('data-caps-source') || typeof event.getModifierState !== 'function') {
        return;
    }
    const hint = input.closest('.login-group')?.querySelector('[data-caps-hint]');
    if (hint) {
        hint.hidden = !event.getModifierState('CapsLock');
    }
};
document.addEventListener('keydown', syncCapsHint);
document.addEventListener('keyup', syncCapsHint);
document.addEventListener('focusout', (event) => {
    const target = event.target;
    if (target instanceof Element && target.hasAttribute('data-caps-source')) {
        const hint = target.closest('.login-group')?.querySelector('[data-caps-hint]');
        if (hint) {
            hint.hidden = true;
        }
    }
});

const resetLoginButton = (form) => {
    const button = form.querySelector('button[type="submit"]');
    if (button instanceof HTMLButtonElement && button.dataset.originalText) {
        button.disabled = false;
        button.textContent = button.dataset.originalText;
        delete button.dataset.originalText;
    }
};

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-login-form') || event.defaultPrevented) {
        return;
    }
    if (!form.checkValidity()) {
        event.preventDefault();
        form.reportValidity();
        return;
    }
    const button = form.querySelector('button[type="submit"]');
    if (button instanceof HTMLButtonElement && !button.disabled) {
        button.dataset.originalText = button.textContent.trim();
        button.textContent = button.dataset.loadingText || button.textContent;
        // Ditunda satu tick: tombol yang langsung disabled tidak ikut terkirim pada beberapa peramban.
        window.setTimeout(() => { button.disabled = true; }, 0);
    }
});

// Tombol "Kembali" peramban (bfcache) tidak boleh meninggalkan tombol dalam keadaan "Memproses…".
window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        document.querySelectorAll('[data-login-form]').forEach(resetLoginButton);
    }
});
