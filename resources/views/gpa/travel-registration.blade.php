@extends(($memberWorkspace ?? false) ? 'layouts.gpa-dashboard' : 'layouts.gpa')

@section('title', 'Work and Travel Registration 2027')

@section(($memberWorkspace ?? false) ? 'dashboard-content' : 'content')
    @inject('memberSession', 'App\Services\Auth\GpaSession')
    <header class="gpa-page-hero gpa-wizard-header">
        <div class="gpa-container">
            <p class="gpa-eyebrow">GPA Caribbean</p>
            <h1>Summer Work and Travel Registration 2027</h1>
            <p>Applicant registration · Updated June 2026</p>
        </div>
    </header>

    <div class="gpa-container gpa-section gpa-wizard">
        <p>Complete each step, then review your application. Your entries are kept as you move Back and Next. This form can be printed or saved as a PDF using your browser.</p>
        @if ($errors->any())
            <ul class="gpa-error" role="alert">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
        <nav class="gpa-wizard-nav" aria-label="Application progress" data-gpa-step-navigation hidden>
            <ol>
                @foreach ($applicationForm['steps'] as $label)
                    <li><button type="button" data-gpa-step-link="{{ $loop->index }}">{{ $label }}</button></li>
                @endforeach
            </ol>
        </nav>
        <h2 tabindex="-1" data-gpa-step-heading hidden></h2>
        <p data-gpa-review-note hidden>Review your information and payment before submitting. Uploaded receipts are listed by filename below.</p>

        <form class="gpa-stack" id="registration" method="post" enctype="multipart/form-data"
            action="{{ route('gpa.travel.store') }}" data-gpa-wat-wizard @if(session('gpa.submitted')) data-gpa-submitted @endif novalidate>
            @csrf
            <fieldset class="gpa-panel" data-gpa-step="0">
                <legend>01 · Personal information</legend>
                @include('partials.gpa-application-fields', ['fields' => $applicationForm['personal']])
            </fieldset>
            <fieldset class="gpa-panel" data-gpa-step="1">
                <legend>02 · University information</legend>
                @include('partials.gpa-application-fields', ['fields' => $applicationForm['university']])
            </fieldset>
            <fieldset class="gpa-panel" data-gpa-step="2">
                <legend>03 · Emergency contacts</legend>
                <div class="gpa-stack">
                    @foreach ([1, 2] as $contactNumber)
                        <h3>Emergency contact {{ $contactNumber }}</h3>
                        @include('partials.gpa-application-fields', ['fields' => $applicationForm['emergency'], 'prefix' => 'Emergency'.$contactNumber])
                    @endforeach
                </div>
            </fieldset>
            <fieldset class="gpa-panel" data-gpa-step="3">
                <legend>04 · Programme information</legend>
                @include('partials.gpa-application-fields', ['fields' => $applicationForm['programme']])
            </fieldset>
            <fieldset class="gpa-panel" data-gpa-step="4">
                <legend>05 · Programme acknowledgements</legend>
                <p>Read each statement and enter your initials in the adjacent box. Statements are adapted from the registration form for GPA Caribbean.</p>
                <div class="gpa-stack">
                    @foreach ($applicationForm['acknowledgements'] as $statement)
                        <div class="gpa-acknowledgement">
                            <input type="text" id="ack{{ $loop->iteration }}" name="initials[{{ $loop->index }}]" aria-label="Initials for acknowledgement {{ $loop->iteration }}" maxlength="12" required>
                            <label for="ack{{ $loop->iteration }}">{{ $statement }}</label>
                        </div>
                    @endforeach
                    <div class="gpa-field-grid">
                        <label class="gpa-field">Applicant signature (type name or sign printed copy)<input name="applicant_signature" autocomplete="off" required></label>
                        <label class="gpa-field">Date<input type="date" name="signature_date" required></label>
                    </div>
                </div>
            </fieldset>
            <fieldset class="gpa-panel" data-gpa-step="5">
                <legend>06 · Payment and proof of payment</legend>
                <p>Enter the payment details exactly as shown on your receipt. The payment will be recorded for review, not automatically verified.</p>
                <div class="gpa-field-grid">
                    <label class="gpa-field">Amount paid<input type="number" name="AmountPaid" min="0.01" max="999999999.99" step="0.01" required></label>
                    <label class="gpa-field">Currency
                        <select name="CurrencyCode" required><option value="USD">USD</option><option value="JMD">JMD</option></select>
                    </label>
                    <label class="gpa-field">Payment reference<input name="PaymentReference" maxlength="100" placeholder="Transaction or receipt number" required></label>
                    <label class="gpa-field">Date of payment<input type="date" name="SubmittedAt"></label>
                    <label class="gpa-field gpa-span">Notes (optional)<textarea name="Notes" maxlength="1000" rows="3"></textarea></label>
                    <div class="gpa-field gpa-span gpa-receipt">
                        <label for="payment-receipt">Payment receipt document <span aria-hidden="true">*</span></label>
                        <input type="file" name="receipt" id="payment-receipt" accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf" required>
                        <small>JPG, PNG, WEBP or PDF; 5 MB maximum. Ensure all transaction details are legible.</small>
                        <p data-gpa-receipt-selected aria-live="polite" hidden></p>
                        <button type="button" class="gpa-button gpa-button-outline" data-gpa-remove-receipt hidden>Remove receipt</button>
                    </div>
                </div>
            </fieldset>
            <fieldset class="gpa-panel" data-gpa-step="6">
                <legend>07 · Review and office information</legend>
                <div class="gpa-tint-blue gpa-payment-summary" data-gpa-payment-summary hidden>
                    <h3>Payment summary</h3>
                    <dl class="gpa-description-list">
                        <div><dt>Amount</dt><dd data-gpa-summary="amount"></dd></div>
                        <div><dt>Reference</dt><dd data-gpa-summary="reference"></dd></div>
                        <div><dt>Payment date</dt><dd data-gpa-summary="date"></dd></div>
                        <div><dt>Proof</dt><dd data-gpa-summary="receipt"></dd></div>
                    </dl>
                </div>
                <p>Your application will be reviewed by GPA staff after submission. Office processing information is completed by staff.</p>

            </fieldset>
            <p>Your entries are not automatically saved. A submission is complete only when confirmation appears below. A typed name is provided for convenience; confirm signature requirements with the agency.</p>
            <div class="gpa-actions gpa-wizard-actions">
                <button type="button" class="gpa-button gpa-button-outline" data-gpa-back hidden>Back</button>
                <button type="button" class="gpa-button gpa-button-gold" data-gpa-next hidden>Next</button>
                @if ($memberSession->current())
                    <button type="submit" class="gpa-button gpa-button-gold" data-gpa-submit @disabled(session('gpa.submitted'))>Submit application</button>
                @else
                    <a class="gpa-button gpa-button-gold" href="{{ route('gpa.travel.start') }}" data-gpa-submit>Log in to submit</a>
                @endif
                <button type="button" class="gpa-button gpa-button-outline" data-gpa-print hidden>Print / save as PDF</button>
                <button type="reset" class="gpa-button gpa-button-outline">Clear form</button>
            </div>
            <div role="status" class="gpa-wizard-status" data-gpa-form-status>{{ session('gpa.submitted') }}</div>
        </form>
        <p class="gpa-wizard-source">Based on WAT Registration form 2026–27 · Summer Work and Travel Registration 2027 · Source updated June 2026</p>
    </div>
@endsection
