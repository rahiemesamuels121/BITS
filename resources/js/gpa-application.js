const form = document.querySelector('[data-gpa-wat-wizard]');

if (form) {
    const wizard = form.closest('.gpa-wizard');
    const steps = [...form.querySelectorAll('[data-gpa-step]')];
    const navigation = wizard.querySelector('[data-gpa-step-navigation]');
    const stepLinks = [...navigation.querySelectorAll('[data-gpa-step-link]')];
    const heading = wizard.querySelector('[data-gpa-step-heading]');
    const reviewNote = wizard.querySelector('[data-gpa-review-note]');
    const paymentSummary = form.querySelector('[data-gpa-payment-summary]');
    const back = form.querySelector('[data-gpa-back]');
    const next = form.querySelector('[data-gpa-next]');
    const submit = form.querySelector('[data-gpa-submit]');
    const print = form.querySelector('[data-gpa-print]');
    const status = form.querySelector('[data-gpa-form-status]');
    const receipt = form.elements.receipt;
    const selection = form.querySelector('[data-gpa-receipt-selected]');
    const removeReceipt = form.querySelector('[data-gpa-remove-receipt]');
    const lastStep = steps.length - 1;
    let currentStep = 0;
    let sending = false;
    let submitted = form.hasAttribute('data-gpa-submitted');

    const text = (name) => form.elements.namedItem(name).value;

    function showPaymentSummary() {
        const date = text('SubmittedAt');
        const formattedDate = date
            ? new Intl.DateTimeFormat('en-GB', { day: '2-digit', month: 'short', year: 'numeric', timeZone: 'UTC' }).format(new Date(date))
            : 'Not specified';
        const summary = {
            amount: text('CurrencyCode') + ' ' + Number(text('AmountPaid')).toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            }),
            reference: text('PaymentReference'),
            date: formattedDate,
            receipt: receipt.files[0]?.name ?? 'No receipt selected',
        };

        for (const [key, value] of Object.entries(summary)) {
            paymentSummary.querySelector('[data-gpa-summary="' + key + '"]').textContent = value;
        }
    }

    function renderStep(focus = true) {
        const reviewing = currentStep === lastStep;
        heading.textContent = 'Step ' + (currentStep + 1) + ' of ' + steps.length + ': ' + stepLinks[currentStep].textContent.trim();
        steps.forEach((step, index) => {
            step.hidden = index !== currentStep && !reviewing;
            step.disabled = sending || submitted || (reviewing && index !== lastStep);
        });
        stepLinks.forEach((button, index) => {
            button.disabled = index > currentStep || sending || submitted;
            button.parentElement.toggleAttribute('data-current-step', index === currentStep);
            if (index === currentStep) {
                button.parentElement.setAttribute('aria-current', 'step');
            } else {
                button.parentElement.removeAttribute('aria-current');
            }
        });
        reviewNote.hidden = paymentSummary.hidden = !reviewing;
        if (reviewing) {
            showPaymentSummary();
        }
        back.hidden = currentStep === 0;
        back.disabled = sending || submitted;
        next.hidden = reviewing;
        next.disabled = sending || submitted;
        next.textContent = currentStep === lastStep - 1 ? 'Review application' : 'Next';
        submit.hidden = !reviewing;
        if (submit instanceof HTMLButtonElement) {
            submit.disabled = sending || submitted;
            submit.textContent = sending ? 'Submitting…' : (submitted ? 'Application submitted' : 'Submit application');
        }
        print.disabled = sending;
        form.querySelector('[type="reset"]').disabled = sending;
        if (focus) {
            heading.focus();
        }
    }

    function showReceipt() {
        const file = receipt.files[0];
        const accepted = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        let error = '';
        if (file && !accepted.includes(file.type)) {
            error = 'Upload a JPG, PNG, WEBP image or PDF document.';
        } else if (file && (file.size === 0 || file.size > 5 * 1024 * 1024)) {
            error = 'The receipt must be between 1 byte and 5 MB.';
        }
        receipt.setCustomValidity(error);
        selection.hidden = !file;
        selection.textContent = error || (file ? 'Selected: ' + file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)' : '');
        removeReceipt.hidden = !file;
    }

    function validateStep(index) {
        if (index === 1) {
            const start = text('DepartureDate');
            const end = text('ReturnDate');
            form.elements.ReturnDate.setCustomValidity(start && end && end < start
                ? 'Return date must be on or after the departure date.'
                : '');
        }
        if (index === 5) {
            showReceipt();
        }

        for (const input of steps[index].querySelectorAll('input, select, textarea')) {
            if (input.required && !['file', 'radio'].includes(input.type) && input.type !== 'date' && input.type !== 'number') {
                input.setCustomValidity(input.value.trim() ? '' : 'Please complete this field.');
            }
            if (!input.checkValidity()) {
                currentStep = index;
                renderStep(false);
                input.reportValidity();
                return false;
            }
        }
        return true;
    }

    function goTo(index) {
        if (sending || submitted) {
            return;
        }

        currentStep = index;
        status.textContent = '';
        renderStep();
    }

    function advance() {
        if (!sending && !submitted && currentStep < lastStep && validateStep(currentStep)) {
            goTo(currentStep + 1);
        }
    }

    next.addEventListener('click', advance);
    back.addEventListener('click', () => goTo(currentStep - 1));
    stepLinks.forEach((button, index) => button.addEventListener('click', () => goTo(index)));
    print.addEventListener('click', () => window.print());
    receipt.addEventListener('change', showReceipt);
    removeReceipt.addEventListener('click', () => {
        receipt.value = '';
        showReceipt();
        receipt.focus();
    });
    form.addEventListener('input', (event) => {
        if (typeof event.target.setCustomValidity === 'function') {
            event.target.setCustomValidity('');
        }
    });

    form.addEventListener('reset', (event) => {
        if (sending || !window.confirm('Clear all information entered in this form?')) {
            event.preventDefault();
            return;
        }
        queueMicrotask(() => {
            submitted = false;
            for (const input of form.querySelectorAll('input, select, textarea')) {
                input.setCustomValidity('');
            }
            showReceipt();
            goTo(0);
            status.textContent = 'Form cleared.';
        });
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (sending || submitted) {
            return;
        }
        if (currentStep < lastStep) {
            advance();
            return;
        }
        if (!(submit instanceof HTMLButtonElement)) {
            return;
        }
        steps.forEach((step) => { step.disabled = false; });
        if (!steps.every((_, index) => validateStep(index))) {
            return;
        }

        const data = new FormData(form);
        sending = true;
        status.textContent = 'Submitting your application, payment and receipt…';
        renderStep(false);
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: data,
                headers: { Accept: 'application/json' },
            });
            const result = await response.json();
            submitted = response.ok;
            status.textContent = result.message ?? 'The application could not be submitted.';
        } catch {
            status.textContent = 'Submission could not be confirmed. Check with the agency before retrying.';
        } finally {
            sending = false;
            renderStep(false);
        }
    });

    navigation.hidden = heading.hidden = print.hidden = false;
    if (submitted) {
        currentStep = lastStep;
    }
    renderStep(false);
}
