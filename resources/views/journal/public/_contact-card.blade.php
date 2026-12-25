@php
    $cardConfig = is_array($cardConfig ?? null) ? $cardConfig : [];
    $heading = trim((string) ($cardConfig['title'] ?? 'Contact Editorial Office'));
    $cardIntro = trim((string) ($cardConfig['description'] ?? 'Send a message to the journal editorial office.'));
@endphp
@include('journal.public._form-card-styles')
<div class="journal-form-shell">
    <div class="journal-form-card">
        @if($heading !== '')
            <h2>{{ $heading }}</h2>
        @endif
        @if($cardIntro !== '')
            <div class="journal-form-note">{!! function_exists('render_cms_html') ? render_cms_html($cardIntro) : e($cardIntro) !!}</div>
        @endif
        <form method="POST" action="{{ route('zoho.contact-us') }}">
            @csrf
            <input type="hidden" name="Inquiry_Source" value="Journal Website">
            <input type="hidden" name="Date_of_Entry" value="">
            <div class="journal-form-grid">
                <div>
                    <label for="journal-contact-first">First Name</label>
                    <input id="journal-contact-first" type="text" name="Student_First_Name" required>
                </div>
                <div>
                    <label for="journal-contact-last">Last Name</label>
                    <input id="journal-contact-last" type="text" name="Student_Last_Name" required>
                </div>
                <div>
                    <label for="journal-contact-email">Email Address</label>
                    <input id="journal-contact-email" type="email" name="Parent_Email" required>
                </div>
                <div>
                    <label for="journal-contact-phone">Mobile No</label>
                    <input id="journal-contact-phone" type="tel" name="Phone_No">
                </div>
            </div>
            <label for="journal-contact-query">Your Message</label>
            <textarea id="journal-contact-query" name="Query" rows="6" required></textarea>
            <button type="submit">Send Message</button>
        </form>
    </div>
</div>
