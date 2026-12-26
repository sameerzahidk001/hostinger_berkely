@php
    $ticketTypes = $ticketTypes ?? collect();
    $savedSpecialTickets = old('special_tickets');
    if (! is_array($savedSpecialTickets)) {
        $savedSpecialTickets = method_exists($row, 'specialTicketsData') ? $row->specialTicketsData() : [];
    }
    $specialEnabled = old('special_tickets_enabled', $savedSpecialTickets !== [] ? '1' : '0') === '1' || $savedSpecialTickets !== [];
    if (old('special_tickets_enabled') !== null) {
        $specialEnabled = old('special_tickets_enabled') === '1';
    }
    $defaultCurrency = strtoupper((string) old('attend_currency', $row->attend_currency ?: 'AED')) ?: 'AED';
@endphp
<div class="event-special-tickets-admin" style="border:1px solid #e7eaec;padding:14px 14px 8px;margin:14px 0 12px;background:#fff;">
    <h4 style="margin:0 0 8px;font-size:15px;">Special Seats</h4>
    <p class="text-muted" style="margin-top:0;">Optional for this event. Select one or more ticket types and set the amount.</p>
    <label class="checkbox-inline" style="margin-bottom:10px;">
        <input type="checkbox" name="special_tickets_enabled" value="1" data-special-tickets-enabled {{ $specialEnabled ? 'checked' : '' }}>
        Enable special seats
    </label>
    <div data-special-tickets-body @if(! $specialEnabled) style="display:none;" @endif>
        <div class="table-responsive">
            <table class="table table-bordered" style="margin-bottom:8px;">
                <thead>
                    <tr>
                        <th style="width:40px;">Select</th>
                        <th>Ticket</th>
                        <th>Currency</th>
                        <th>Amount (0 = Free)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($ticketTypes as $ticketType)
                        @php
                            $saved = collect($savedSpecialTickets)->first(function ($item) use ($ticketType) {
                                return (int) ($item['ticket_type_id'] ?? 0) === (int) $ticketType->id;
                            });
                            $selected = is_array($saved);
                            $currency = strtoupper((string) ($saved['currency'] ?? $defaultCurrency)) ?: $defaultCurrency;
                            $amount = $saved['amount'] ?? 0;
                        @endphp
                        <tr>
                            <td>
                                <input type="checkbox" name="special_tickets[{{ $ticketType->id }}][selected]" value="1" {{ $selected ? 'checked' : '' }}>
                            </td>
                            <td>{{ $ticketType->name }}</td>
                            <td>
                                <select name="special_tickets[{{ $ticketType->id }}][currency]" class="form-control js-type-find">
                                    @foreach(\App\Models\Event::CURRENCIES as $cur)
                                        <option value="{{ $cur }}" @selected($currency === $cur)>{{ $cur }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <input type="number" step="0.01" min="0" name="special_tickets[{{ $ticketType->id }}][amount]" class="form-control" value="{{ $amount }}">
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">No ticket types found. Add ticket types first.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($ticketTypes->isNotEmpty())
            <p class="help-block"><a href="{{ route('admin.events.ticket-types.index') }}">Manage ticket types</a></p>
        @endif
    </div>
</div>
<script>
(function () {
    var enabled = document.querySelector('[data-special-tickets-enabled]');
    var body = document.querySelector('[data-special-tickets-body]');
    if (!enabled || !body) return;
    enabled.addEventListener('change', function () {
        body.style.display = enabled.checked ? '' : 'none';
    });
})();
</script>
