@php
    $membershipTypes = $membershipTypes ?? collect();
    $savedRules = old('apply_rules');
    if (! is_array($savedRules)) {
        $savedRules = method_exists($row, 'membershipApplyRules') ? $row->membershipApplyRules() : [];
    }
    $applyRuleBlocks = [
        'attend' => 'Attendee registration',
        'speak' => 'Speaker registration',
        'award' => 'Award nomination',
    ];
@endphp
<div style="margin-top:14px;">
    <label style="display:block;margin-bottom:8px;">Registration fees and membership access</label>
    <p class="text-muted" style="margin-top:0;">Set a fixed fee for every member, or a different fee for each membership. You can allow every membership, or only selected memberships. Members who are not allowed will be asked to upgrade.</p>
    @foreach($applyRuleBlocks as $applyKey => $applyLabel)
        @php
            $rule = is_array($savedRules[$applyKey] ?? null) ? $savedRules[$applyKey] : [];
            $feeMode = (($rule['fee_mode'] ?? 'fixed') === 'membership') ? 'membership' : 'fixed';
            $allowMode = (($rule['allow_mode'] ?? 'all') === 'selected') ? 'selected' : 'all';
            $legacyCurrency = $applyKey === 'award' ? ($row->award_currency ?: 'AED') : ($row->attend_currency ?: 'AED');
            $legacyAmount = $applyKey === 'award' ? ($row->award_amount ?? 0) : ($applyKey === 'attend' ? ($row->attend_amount ?? 0) : 0);
            $fixedCurrency = strtoupper((string) ($rule['fixed_currency'] ?? $legacyCurrency)) ?: 'AED';
            $fixedAmount = $rule['fixed_amount'] ?? $legacyAmount;
        @endphp
        <div class="event-apply-rule-block" data-apply-rule="{{ $applyKey }}" style="border:1px solid #e7eaec;padding:14px 14px 8px;margin-bottom:12px;background:#fff;">
            <h4 style="margin:0 0 10px;font-size:15px;">{{ $applyLabel }}</h4>
            <div class="row">
                <div class="col-md-6 form-group">
                    <label style="display:block;">Fee</label>
                    <label class="radio-inline" style="margin-right:14px;">
                        <input type="radio" name="apply_rules[{{ $applyKey }}][fee_mode]" value="fixed" data-apply-fee-mode {{ $feeMode === 'fixed' ? 'checked' : '' }}>
                        Fixed amount for all members
                    </label>
                    <label class="radio-inline">
                        <input type="radio" name="apply_rules[{{ $applyKey }}][fee_mode]" value="membership" data-apply-fee-mode {{ $feeMode === 'membership' ? 'checked' : '' }}>
                        Different amount for each membership
                    </label>
                </div>
                <div class="col-md-6 form-group">
                    <label style="display:block;">Who can register</label>
                    <label class="radio-inline" style="margin-right:14px;">
                        <input type="radio" name="apply_rules[{{ $applyKey }}][allow_mode]" value="all" data-apply-allow-mode {{ $allowMode === 'all' ? 'checked' : '' }}>
                        All memberships
                    </label>
                    <label class="radio-inline">
                        <input type="radio" name="apply_rules[{{ $applyKey }}][allow_mode]" value="selected" data-apply-allow-mode {{ $allowMode === 'selected' ? 'checked' : '' }}>
                        Only selected memberships
                    </label>
                </div>
            </div>
            <div class="row event-apply-fixed-fee" @if($feeMode !== 'fixed') style="display:none;" @endif>
                <div class="col-md-3 form-group">
                    <label>Currency</label>
                    <select name="apply_rules[{{ $applyKey }}][fixed_currency]" class="form-control js-type-find" @if($applyKey === 'attend') data-sync-attend-currency @elseif($applyKey === 'award') data-sync-award-currency @endif>
                        @foreach(\App\Models\Event::CURRENCIES as $cur)
                            <option value="{{ $cur }}" @selected($fixedCurrency === $cur)>{{ $cur }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label>Amount (0 = Free)</label>
                    <input type="number" step="0.01" min="0" name="apply_rules[{{ $applyKey }}][fixed_amount]" class="form-control" value="{{ $fixedAmount }}" @if($applyKey === 'attend') data-sync-attend-amount @elseif($applyKey === 'award') data-sync-award-amount @endif>
                </div>
            </div>
            @if($applyKey === 'attend')
                <input type="hidden" name="attend_currency" value="{{ $fixedCurrency }}" data-attend-currency-hidden>
                <input type="hidden" name="attend_amount" value="{{ $fixedAmount }}" data-attend-amount-hidden>
            @elseif($applyKey === 'award')
                <input type="hidden" name="award_currency" value="{{ $fixedCurrency }}" data-award-currency-hidden>
                <input type="hidden" name="award_amount" value="{{ $fixedAmount }}" data-award-amount-hidden>
            @endif
            <div class="table-responsive event-apply-type-table" @if($feeMode !== 'membership' && $allowMode !== 'selected') style="display:none;" @endif>
                <table class="table table-bordered" style="margin-bottom:8px;">
                    <thead>
                        <tr>
                            <th>Membership</th>
                            <th class="event-apply-allow-col" @if($allowMode !== 'selected') style="display:none;" @endif>Allowed</th>
                            <th class="event-apply-fee-col" @if($feeMode !== 'membership') style="display:none;" @endif>Currency</th>
                            <th class="event-apply-fee-col" @if($feeMode !== 'membership') style="display:none;" @endif>Amount (0 = Free)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($membershipTypes as $membershipType)
                            @php
                                $typeRule = is_array($rule['types'][(string) $membershipType->id] ?? null)
                                    ? $rule['types'][(string) $membershipType->id]
                                    : (is_array($rule['types'][$membershipType->id] ?? null) ? $rule['types'][$membershipType->id] : []);
                                $typeAllowed = array_key_exists('allowed', $typeRule) ? ! empty($typeRule['allowed']) : true;
                                $typeCurrency = strtoupper((string) ($typeRule['currency'] ?? $fixedCurrency)) ?: $fixedCurrency;
                                $typeAmount = $typeRule['amount'] ?? 0;
                            @endphp
                            <tr>
                                <td>{{ $membershipType->name }}</td>
                                <td class="event-apply-allow-col" @if($allowMode !== 'selected') style="display:none;" @endif>
                                    <input type="checkbox" name="apply_rules[{{ $applyKey }}][types][{{ $membershipType->id }}][allowed]" value="1" {{ $typeAllowed ? 'checked' : '' }}>
                                </td>
                                <td class="event-apply-fee-col" @if($feeMode !== 'membership') style="display:none;" @endif>
                                    <select name="apply_rules[{{ $applyKey }}][types][{{ $membershipType->id }}][currency]" class="form-control js-type-find">
                                        @foreach(\App\Models\Event::CURRENCIES as $cur)
                                            <option value="{{ $cur }}" @selected($typeCurrency === $cur)>{{ $cur }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="event-apply-fee-col" @if($feeMode !== 'membership') style="display:none;" @endif>
                                    <input type="number" step="0.01" min="0" name="apply_rules[{{ $applyKey }}][types][{{ $membershipType->id }}][amount]" class="form-control" value="{{ $typeAmount }}">
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">No membership types found. Add membership types first.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach
</div>
<script>
(function () {
    function syncHiddenFees() {
        var attendCurrency = document.querySelector('[data-sync-attend-currency]');
        var attendAmount = document.querySelector('[data-sync-attend-amount]');
        var awardCurrency = document.querySelector('[data-sync-award-currency]');
        var awardAmount = document.querySelector('[data-sync-award-amount]');
        var attendCurrencyHidden = document.querySelector('[data-attend-currency-hidden]');
        var attendAmountHidden = document.querySelector('[data-attend-amount-hidden]');
        var awardCurrencyHidden = document.querySelector('[data-award-currency-hidden]');
        var awardAmountHidden = document.querySelector('[data-award-amount-hidden]');
        if (attendCurrency && attendCurrencyHidden) attendCurrencyHidden.value = attendCurrency.value;
        if (attendAmount && attendAmountHidden) attendAmountHidden.value = attendAmount.value;
        if (awardCurrency && awardCurrencyHidden) awardCurrencyHidden.value = awardCurrency.value;
        if (awardAmount && awardAmountHidden) awardAmountHidden.value = awardAmount.value;
    }
    function refreshBlock(block) {
        var feeMode = (block.querySelector('[data-apply-fee-mode]:checked') || {}).value || 'fixed';
        var allowMode = (block.querySelector('[data-apply-allow-mode]:checked') || {}).value || 'all';
        var fixed = block.querySelector('.event-apply-fixed-fee');
        var table = block.querySelector('.event-apply-type-table');
        if (fixed) fixed.style.display = feeMode === 'fixed' ? '' : 'none';
        if (table) table.style.display = (feeMode === 'membership' || allowMode === 'selected') ? '' : 'none';
        block.querySelectorAll('.event-apply-allow-col').forEach(function (cell) {
            cell.style.display = allowMode === 'selected' ? '' : 'none';
        });
        block.querySelectorAll('.event-apply-fee-col').forEach(function (cell) {
            cell.style.display = feeMode === 'membership' ? '' : 'none';
        });
    }
    document.querySelectorAll('[data-apply-rule]').forEach(function (block) {
        block.addEventListener('change', function () {
            refreshBlock(block);
            syncHiddenFees();
        });
        refreshBlock(block);
    });
    document.querySelectorAll('[data-sync-attend-currency], [data-sync-attend-amount], [data-sync-award-currency], [data-sync-award-amount]').forEach(function (el) {
        el.addEventListener('input', syncHiddenFees);
        el.addEventListener('change', syncHiddenFees);
    });
    syncHiddenFees();
})();
</script>
