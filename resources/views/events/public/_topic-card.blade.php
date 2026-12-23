<a href="{{ route('events.topics.show', $topic->slug) }}"
   class="flex flex-col no-underline overflow-hidden"
   style="background:#000435;border:1px solid #000435;color:#ffffff;min-height:100%;height:100%;border-radius:16px;overflow:hidden;box-shadow:0 8px 20px rgba(0,4,53,0.16);">
    <div class="p-4 flex flex-col flex-1" style="padding:16px;display:flex;flex-direction:column;flex:1;">
        <h3 class="text-base font-semibold mb-2 leading-snug" style="margin:0 0 8px;color:#f0c36a;font-family:Georgia,'Times New Roman',serif;font-size:22px;font-weight:700;line-height:1.2;">{{ $topic->name }}</h3>
        @if(!empty($topic->description))
            <p class="text-sm mb-3" style="color:#e8eef8;">{{ \Illuminate\Support\Str::limit($topic->description, 110) }}</p>
        @endif
        <p class="text-sm mb-1" style="color:#ffffff;"><strong>Upcoming:</strong> {{ (int) ($topic->upcoming_events_count ?? 0) }} event(s)</p>
        <p class="text-sm mb-3" style="color:#ffffff;"><strong>Past:</strong> {{ (int) ($topic->past_events_count ?? 0) }} event(s)</p>
        <span class="mt-auto inline-block text-center text-sm px-4 py-2" style="margin-top:auto;display:block;width:100%;box-sizing:border-box;text-align:center;background:#ffffff;color:#000435;font-size:14px;font-weight:700;padding:10px 16px;border-radius:8px;">View events</span>
    </div>
</a>
