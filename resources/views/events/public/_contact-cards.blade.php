@php
    $contactPeople = is_array($contactPeople ?? null) ? $contactPeople : [];
@endphp
<style>
    .event-contact-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 16px;
    }
    @media (min-width: 640px) {
        .event-contact-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (min-width: 900px) {
        .event-contact-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }
    @media (min-width: 1200px) {
        .event-contact-grid {
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 14px;
        }
    }
    .event-contact-card {
        background: #fff;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 10px 28px rgba(0, 4, 53, 0.08);
        display: flex;
        flex-direction: column;
        min-width: 0;
    }
    .event-contact-photo {
        position: relative;
        width: 100%;
        aspect-ratio: 1 / 1;
        background: #eef2f7;
        overflow: hidden;
    }
    .event-contact-photo a,
    .event-contact-photo img,
    .event-contact-fallback {
        display: block;
        width: 100%;
        height: 100%;
    }
    .event-contact-photo img {
        object-fit: cover;
        object-position: center top;
    }
    .event-contact-fallback {
        display: flex;
        align-items: center;
        justify-content: center;
        background: #eef2f7;
        color: #000435;
        font-weight: 700;
        font-size: 72px;
    }
    .event-contact-body {
        padding: 12px 12px 14px;
        display: flex;
        flex-direction: column;
        flex: 1;
    }
    .event-contact-name {
        font-family: Canela, canela, Georgia, serif;
        font-size: 20px;
        line-height: 1.15;
        font-weight: 700;
        color: #000435;
        margin: 0 0 6px;
    }
    .event-contact-name a {
        color: inherit;
        text-decoration: none;
    }
    .event-contact-role,
    .event-contact-company {
        font-size: 13px;
        line-height: 1.35;
        color: #6b7280;
        margin: 0 0 2px;
    }
    .event-contact-company {
        margin-bottom: 8px;
    }
    .event-contact-line {
        font-size: 13px;
        line-height: 1.4;
        margin: 0 0 4px;
        word-break: break-word;
    }
    .event-contact-line a {
        color: #9b1c31;
        text-decoration: underline;
    }
</style>
<div class="event-contact-grid">
    @foreach($contactPeople as $person)
        @php
            $name = trim((string) ($person['name'] ?? ''));
            $initial = mb_strtoupper(mb_substr($name !== '' ? $name : 'C', 0, 1));
            $jobTitle = trim((string) ($person['job_title'] ?? ''));
            $organisation = trim((string) ($person['organisation'] ?? ''));
            $email = trim((string) ($person['email'] ?? ''));
            $phone = trim((string) ($person['phone'] ?? ''));
            $profileUrl = trim((string) ($person['profile_url'] ?? ''));
            $photo = trim((string) ($person['photo'] ?? ''));
        @endphp
        <article class="event-contact-card">
            <div class="event-contact-photo">
                @if($photo !== '')
                    @if($profileUrl !== '')
                        <a href="{{ $profileUrl }}">
                            <img src="{{ $photo }}" alt="{{ $name }}" width="480" height="480" onerror="this.style.display='none'; var fb=this.closest('.event-contact-photo').querySelector('.event-contact-fallback'); if(fb){fb.style.display='flex';}">
                        </a>
                    @else
                        <img src="{{ $photo }}" alt="{{ $name }}" width="480" height="480" onerror="this.style.display='none'; var fb=this.closest('.event-contact-photo').querySelector('.event-contact-fallback'); if(fb){fb.style.display='flex';}">
                    @endif
                    <div class="event-contact-fallback" style="display:none;">{{ $initial }}</div>
                @else
                    <div class="event-contact-fallback">{{ $initial }}</div>
                @endif
            </div>
            <div class="event-contact-body">
                <h3 class="event-contact-name">
                    @if($profileUrl !== '')
                        <a href="{{ $profileUrl }}">{{ $name }}</a>
                    @else
                        {{ $name }}
                    @endif
                </h3>
                @if($jobTitle !== '')
                    <p class="event-contact-role">{{ $jobTitle }}</p>
                @endif
                @if($organisation !== '')
                    <p class="event-contact-company">{{ $organisation }}</p>
                @endif
                @if($email !== '')
                    <p class="event-contact-line"><strong>Email:</strong> <a href="mailto:{{ $email }}">{{ $email }}</a></p>
                @endif
                @if($phone !== '')
                    <p class="event-contact-line"><strong>Phone:</strong> <a href="tel:{{ preg_replace('/\s+/', '', $phone) }}">{{ $phone }}</a></p>
                @endif
            </div>
        </article>
    @endforeach
</div>
