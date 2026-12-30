@php
    $selectedTypes = $selectedTypes ?? [];
    if (is_string($selectedTypes) && trim($selectedTypes) !== '') {
        $selectedTypes = [trim($selectedTypes)];
    } elseif (is_array($selectedTypes)) {
        $selectedTypes = array_values(array_filter(array_map(static fn ($value) => trim((string) $value), $selectedTypes)));
    } else {
        $selectedTypes = [];
    }
    if ($selectedTypes === []) {
        $legacyType = trim((string) ($legacyType ?? ''));
        $selectedTypes = $legacyType !== '' ? [$legacyType] : [];
    }
    $selectedTopics = $selectedTopics ?? [];
    if (is_string($selectedTopics) && trim($selectedTopics) !== '') {
        $selectedTopics = [trim($selectedTopics)];
    } elseif (is_array($selectedTopics)) {
        $selectedTopics = array_values(array_filter(array_map(static fn ($value) => trim((string) $value), $selectedTopics)));
    } else {
        $selectedTopics = [];
    }
    if ($selectedTopics === []) {
        $legacyTopic = trim((string) ($legacyTopic ?? ''));
        $selectedTopics = $legacyTopic !== '' ? [$legacyTopic] : [];
    }
    $showTypeFilter = array_key_exists('showTypeFilter', get_defined_vars())
        ? (bool) $showTypeFilter
        : true;
    $showTopicFilter = array_key_exists('showTopicFilter', get_defined_vars())
        ? (bool) $showTopicFilter
        : true;
    $typeOptions = [];
    try {
        $typeOptions = \App\Models\Event::typeOptions(true);
    } catch (\Throwable $e) {
        $typeOptions = \App\Models\Event::TYPES;
    }
    $topicOptions = $topicOptions ?? collect();
    $fieldPrefix = $fieldPrefix ?? 'sections[0]';
    $fieldId = $fieldId ?? 'sections_0';
@endphp
<div class="col-md-6">
    <label class="form-label d-block">Type:</label>
    <p class="text-muted mb-1" style="font-size:12px;">Tick one type, or several. Leave all unticked for every type.</p>
    <div style="border:1px solid #e5e7eb;padding:8px 10px;max-height:180px;overflow:auto;background:#fff;">
        @foreach($typeOptions as $typeKey => $typeLabel)
            <label class="form-check form-label" style="display:block;margin:0 0 4px;">
                <input type="checkbox" name="{{ $fieldPrefix }}[default_types][]" value="{{ $typeKey }}" @checked(in_array((string) $typeKey, $selectedTypes, true) || in_array((string) $typeLabel, $selectedTypes, true))>
                {{ $typeLabel }}
            </label>
        @endforeach
    </div>
    <input type="hidden" name="{{ $fieldPrefix }}[show_type_filter]" value="0">
    <label class="form-check form-label" style="margin-top:6px;">
        <input type="checkbox" name="{{ $fieldPrefix }}[show_type_filter]" value="1" @checked($showTypeFilter)>
        Show Type filter
    </label>
</div>
<div class="col-md-6">
    <label class="form-label d-block">Topic:</label>
    <p class="text-muted mb-1" style="font-size:12px;">Tick one topic, or several. Leave all unticked for every topic.</p>
    <div style="border:1px solid #e5e7eb;padding:8px 10px;max-height:180px;overflow:auto;background:#fff;">
        @forelse($topicOptions as $topic)
            <label class="form-check form-label" style="display:block;margin:0 0 4px;">
                <input type="checkbox" name="{{ $fieldPrefix }}[default_topics][]" value="{{ $topic->slug }}" @checked(in_array((string) $topic->slug, $selectedTopics, true))>
                {{ $topic->name }}
            </label>
        @empty
            <p class="text-muted mb-0">No topics yet.</p>
        @endforelse
    </div>
    <input type="hidden" name="{{ $fieldPrefix }}[show_topic_filter]" value="0">
    <label class="form-check form-label" style="margin-top:6px;">
        <input type="checkbox" name="{{ $fieldPrefix }}[show_topic_filter]" value="1" @checked($showTopicFilter)>
        Show Topic filter
    </label>
</div>
