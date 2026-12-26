@php
    $publishingPackages = $publishingPackages ?? collect();
    $packageActionTemplate = route('journal.manuscripts.package', ['id' => '__ID__']);
@endphp
<style>
    .jd-pkg-overlay {
        position: fixed;
        inset: 0;
        background: rgba(0, 4, 53, 0.55);
        z-index: 80;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
        box-sizing: border-box;
    }
    .jd-pkg-overlay.is-open { display: flex; }
    .jd-pkg-modal {
        width: 100%;
        max-width: 640px;
        max-height: 90vh;
        overflow: auto;
        background: #fff;
        border-radius: 18px;
        box-shadow: 0 24px 48px rgba(0, 4, 53, 0.28);
        border-top: 4px solid #c9a227;
    }
    .jd-pkg-head { padding: 20px 20px 8px; }
    .jd-pkg-head h2 { margin: 0 0 6px; color: #000435; font-size: 22px; }
    .jd-pkg-head p { margin: 0; color: #4b5563; font-size: 14px; }
    .jd-pkg-body { padding: 12px 20px 8px; }
    .jd-pkg-option {
        display: block;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        padding: 12px 14px;
        margin: 0 0 10px;
        cursor: pointer;
        background: #f8fafc;
    }
    .jd-pkg-option.is-selected { border-color: #1c5fb8; background: #eef4ff; }
    .jd-pkg-option strong { display: block; color: #000435; margin: 0 0 4px; }
    .jd-pkg-option span { display: block; color: #4b5563; font-size: 13px; }
    .jd-pkg-foot { display: flex; flex-wrap: wrap; gap: 10px; justify-content: flex-end; padding: 8px 20px 20px; }
    .jd-btn-sm { padding: 6px 10px; font-size: 12px; border-radius: 8px; }
</style>
<div class="jd-pkg-overlay" id="jd-package-overlay" hidden>
    <div class="jd-pkg-modal" role="dialog" aria-modal="true" aria-labelledby="jd-package-title">
        <div class="jd-pkg-head">
            <h2 id="jd-package-title">Choose publishing package</h2>
            <p id="jd-package-copy">Select slow or fast publishing. You will pay the submission fee next. The processing fee is due after acceptance.</p>
        </div>
        <form method="POST" id="jd-package-form" action="#">
            @csrf
            <div class="jd-pkg-body">
                @forelse($publishingPackages as $package)
                    <label class="jd-pkg-option">
                        <div style="display:flex;gap:10px;align-items:flex-start;">
                            <input type="radio" name="publishing_package_id" value="{{ $package->id }}" required>
                            <div>
                                <strong>{{ $package->name }}</strong>
                                <span>{{ $package->paceLabel() }} · Target Review {{ $package->targetReviewLabel() }}</span>
                                <span>Submission fee: {{ $package->currencyCode() }} {{ number_format((float) $package->processing_fee, 2) }}</span>
                                <span>Processing fee: {{ $package->currencyCode() }} {{ number_format((float) $package->publishing_fee, 2) }}</span>
                                <span><strong>Total: {{ $package->feeLabel() }}</strong></span>
                            </div>
                        </div>
                    </label>
                @empty
                    <p class="jd-muted">No publishing packages are available yet. Please contact the journal office.</p>
                @endforelse
            </div>
            <div class="jd-pkg-foot">
                <button type="button" class="jd-btn jd-btn-light" id="jd-package-cancel">Cancel</button>
                @if($publishingPackages->isNotEmpty())
                    <button type="submit" class="jd-btn jd-btn-gold">Continue to submission fee</button>
                @endif
            </div>
        </form>
    </div>
</div>
<script>
(function () {
    var overlay = document.getElementById('jd-package-overlay');
    var form = document.getElementById('jd-package-form');
    var copy = document.getElementById('jd-package-copy');
    var actionTemplate = @json($packageActionTemplate);
    if (!overlay || !form) return;

    function closeModal() {
        overlay.classList.remove('is-open');
        overlay.hidden = true;
    }
    function openModal(id, title, currentPackage) {
        form.action = actionTemplate.replace('__ID__', String(id));
        copy.textContent = (title ? title + '. ' : '') + (currentPackage && currentPackage !== '—'
            ? 'Current package: ' + currentPackage + '. Choose a package to continue.'
            : 'Select slow or fast publishing for this manuscript.');
        overlay.hidden = false;
        overlay.classList.add('is-open');
    }

    document.querySelectorAll('.js-choose-package').forEach(function (btn) {
        btn.addEventListener('click', function () {
            openModal(btn.getAttribute('data-id'), btn.getAttribute('data-title') || '', btn.getAttribute('data-package') || '');
        });
    });
    document.getElementById('jd-package-cancel').addEventListener('click', closeModal);
    overlay.addEventListener('click', function (e) {
        if (e.target === overlay) closeModal();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeModal();
    });
    overlay.querySelectorAll('.jd-pkg-option input').forEach(function (input) {
        input.addEventListener('change', function () {
            overlay.querySelectorAll('.jd-pkg-option').forEach(function (opt) { opt.classList.remove('is-selected'); });
            if (input.checked) input.closest('.jd-pkg-option').classList.add('is-selected');
        });
    });

    @if(request()->boolean('choose_package'))
        var autoBtn = document.querySelector('.js-choose-package');
        if (autoBtn) autoBtn.click();
    @endif
})();
</script>
