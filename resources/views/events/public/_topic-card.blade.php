<a href="{{ route('events.topics.show', $topic->slug) }}"
   class="flex flex-col no-underline overflow-hidden"
   style="background:#000435;border:1px solid #000435;color:#ffffff;min-height:100%;height:100%;">
    <div class="p-4 flex flex-col flex-1">
        <div class="text-xs uppercase tracking-wide mb-1" style="color:#f0c36a;">Topic</div>
        <h3 class="text-base font-semibold mb-2 leading-snug" style="color:#ffffff;">{{ $topic->name }}</h3>
        @if(!empty($topic->description))
            <p class="text-sm mb-3" style="color:#e8eef8;">{{ \Illuminate\Support\Str::limit($topic->description, 110) }}</p>
        @endif
        <p class="text-sm mb-1" style="color:#ffffff;"><strong>Upcoming:</strong> {{ (int) ($topic->upcoming_events_count ?? 0) }} event(s)</p>
        <p class="text-sm mb-3" style="color:#ffffff;"><strong>Past:</strong> {{ (int) ($topic->past_events_count ?? 0) }} event(s)</p>
        <span class="mt-auto inline-block text-center text-sm px-4 py-2" style="background:#ffffff;color:#000435;">View events</span>
    </div>
</a>
