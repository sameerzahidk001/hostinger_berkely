@php
    $manuscript = $manuscript ?? null;
    $hasPath = $manuscript && trim((string) ($manuscript->pdf_path ?? '')) !== '';
    $hasFile = $manuscript && method_exists($manuscript, 'hasPdfFile') ? $manuscript->hasPdfFile() : $hasPath;
@endphp
@if($manuscript)
    <section style="background:#fff;border:1px solid #e5e7eb;border-radius:18px;box-shadow:0 12px 28px rgba(0,4,53,0.08);padding:20px;margin:0 0 20px;">
        <h2 style="margin:0 0 12px;color:#000435;font-size:20px;">Manuscript file</h2>
        @if($hasFile)
            <p style="margin:0 0 12px;color:#6b7280;font-size:14px;">{{ basename((string) $manuscript->pdf_path) }}</p>
            <div style="display:flex;flex-wrap:wrap;gap:10px;">
                <a href="{{ route('journal.manuscripts.file', $manuscript->id) }}" target="_blank" rel="noopener" style="display:inline-block;background:#000435;color:#fff;border-radius:10px;padding:9px 16px;text-decoration:none;font-weight:700;">View file</a>
                <a href="{{ route('journal.manuscripts.file.download', $manuscript->id) }}" style="display:inline-block;background:#c9a227;color:#000435;border-radius:10px;padding:9px 16px;text-decoration:none;font-weight:700;">Download file</a>
            </div>
        @elseif($hasPath)
            <p style="margin:0;color:#6b7280;font-size:14px;">The uploaded file is recorded, but it is not available on the server right now.</p>
        @else
            <p style="margin:0;color:#6b7280;font-size:14px;">No manuscript file has been uploaded.</p>
        @endif
    </section>
@endif
