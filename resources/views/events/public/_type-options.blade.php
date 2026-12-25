@php
    $eventTypeOptions = \App\Models\Event::typeOptions(true);
    $selectedType = (string) ($selectedType ?? '');
    if ($selectedType !== '' && ! array_key_exists($selectedType, $eventTypeOptions)) {
        $allTypes = \App\Models\Event::typeOptions(false);
        if (isset($allTypes[$selectedType])) {
            $eventTypeOptions[$selectedType] = $allTypes[$selectedType];
        }
    }
@endphp
<option value="">All types</option>
@foreach($eventTypeOptions as $typeKey => $typeLabel)
    <option value="{{ $typeKey }}" @selected($selectedType === (string) $typeKey)>{{ $typeLabel }}</option>
@endforeach
