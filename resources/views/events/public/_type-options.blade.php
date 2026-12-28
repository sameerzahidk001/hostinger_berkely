@php
    $eventTypeOptions = \App\Models\Event::typeOptions(true);
    $selectedType = (string) ($selectedType ?? '');
    $allowedTypes = array_values(array_filter((array) ($allowedTypes ?? [])));
    if ($selectedType !== '' && ! array_key_exists($selectedType, $eventTypeOptions)) {
        $allTypes = \App\Models\Event::typeOptions(false);
        if (isset($allTypes[$selectedType])) {
            $eventTypeOptions[$selectedType] = $allTypes[$selectedType];
        }
    }
    if ($allowedTypes !== []) {
        $eventTypeOptions = array_filter(
            $eventTypeOptions,
            fn ($label, $typeKey) => in_array((string) $typeKey, $allowedTypes, true),
            ARRAY_FILTER_USE_BOTH
        );
    }
@endphp
@if($allowedTypes === [] || count($eventTypeOptions) !== 1)
    <option value="">All types</option>
@endif
@foreach($eventTypeOptions as $typeKey => $typeLabel)
    <option value="{{ $typeKey }}" @selected($selectedType === (string) $typeKey)>{{ $typeLabel }}</option>
@endforeach
