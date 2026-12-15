document.addEventListener('DOMContentLoaded', () => {
    // Disable submit buttons on form submission to prevent accidental double-clicks.
    // Server-side row locking and unique constraints remain the source of truth for integrity.
    document.querySelectorAll('form[data-disable-on-submit]').forEach((form) => {
        form.addEventListener('submit', () => {
            const buttons = form.querySelectorAll('button[type="submit"], input[type="submit"]');
            buttons.forEach((button) => {
                button.disabled = true;
                button.setAttribute('aria-disabled', 'true');
                button.classList.add('opacity-60', 'cursor-not-allowed');
                const busyText = button.dataset.busyText;
                if (busyText && button.tagName === 'BUTTON') {
                    button.textContent = busyText;
                }
            });
        });
    });

    // Quick-fill sample credentials on the login page.
    document.querySelectorAll('[data-fill-login]').forEach((button) => {
        button.addEventListener('click', () => {
            const emailInput = document.getElementById('email');
            const passwordInput = document.getElementById('password');
            if (!emailInput || !passwordInput) {
                return;
            }
            emailInput.value = button.dataset.email || '';
            passwordInput.value = button.dataset.password || 'password';
            emailInput.focus();
        });
    });

    // Live character counter for reason textareas.
    document.querySelectorAll('textarea[data-char-counter]').forEach((textarea) => {
        const counterEl = document.getElementById(textarea.dataset.charCounter);
        if (!counterEl) {
            return;
        }
        const max = textarea.getAttribute('maxlength') || '500';
        const update = () => {
            counterEl.textContent = `${textarea.value.length} / ${max}`;
        };
        textarea.addEventListener('input', update);
        update();
    });

    // Accessible confirmation dialog for Principal Approve / Reject actions.
    const dialog = document.getElementById('decision-confirm-dialog');
    if (dialog && typeof dialog.showModal === 'function') {
        const form = dialog.querySelector('#decision-confirm-form');
        const titleEl = dialog.querySelector('#decision-confirm-title');
        const summaryEl = dialog.querySelector('#decision-confirm-summary');
        const noteInput = dialog.querySelector('#decision-confirm-note');
        const submitBtn = dialog.querySelector('#decision-confirm-submit');
        const cancelBtn = dialog.querySelector('#decision-confirm-cancel');

        document.querySelectorAll('[data-decision-trigger]').forEach((trigger) => {
            trigger.addEventListener('click', (event) => {
                event.preventDefault();

                const action = trigger.dataset.action || '';
                const mode = trigger.dataset.mode || 'approve';
                const student = trigger.dataset.student || 'this student';
                const className = trigger.dataset.className || '';
                const dateLabel = trigger.dataset.date || '';
                const currentStatus = trigger.dataset.currentStatus || '';
                const proposedStatus = trigger.dataset.proposedStatus || '';

                form.setAttribute('action', action);
                noteInput.value = '';

                // Reset submit button state in case a previous modal was canceled.
                submitBtn.disabled = false;
                submitBtn.removeAttribute('aria-disabled');
                submitBtn.classList.remove('opacity-60', 'cursor-not-allowed');

                if (mode === 'approve') {
                    titleEl.textContent = `Confirm Approval for ${student}`;
                    summaryEl.textContent = `Approve correction for ${student} (${className}, ${dateLabel}): change attendance from ${currentStatus} to ${proposedStatus}.`;
                    submitBtn.textContent = 'Confirm Approval';
                    submitBtn.dataset.busyText = 'Approving...';
                    submitBtn.className = 'inline-flex w-full sm:w-auto justify-center items-center rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-emerald-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600';
                } else {
                    titleEl.textContent = `Confirm Rejection for ${student}`;
                    summaryEl.textContent = `Reject correction for ${student} (${className}, ${dateLabel}): keep attendance as ${currentStatus} and decline change to ${proposedStatus}.`;
                    submitBtn.textContent = 'Confirm Rejection';
                    submitBtn.dataset.busyText = 'Rejecting...';
                    submitBtn.className = 'inline-flex w-full sm:w-auto justify-center items-center rounded-lg border border-rose-600 bg-white px-4 py-2.5 text-sm font-semibold text-rose-700 shadow-xs hover:bg-rose-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-600';
                }

                dialog.showModal();
                cancelBtn.focus();
            });
        });

        cancelBtn?.addEventListener('click', () => {
            dialog.close();
        });

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });
    }
});
