<?php

namespace App\Services;

use App\Models\Email;
use App\Models\JournalManuscript;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class JournalUserMailer
{
    public static function ensureTemplates(): void
    {
        $defaults = [
            'journal-user-registration' => [
                'subject' => 'User Registration | Welcome to Berkeley Journal',
                'body' => '<p>Dear {name},</p>'
                    . '<p>Welcome to Berkeley Journal. Your {role} account is ready.</p>'
                    . '<p><strong>Email:</strong> {email}<br><strong>Password:</strong> {password}</p>'
                    . '<p><a href="{login_url}">Sign in to Berkeley Journal</a></p>'
                    . '<p>Berkeley Journal</p>',
            ],
            'journal-manuscript-submitted' => [
                'subject' => 'Manuscript submitted | {manuscript_id}',
                'body' => '<p>Dear {name},</p>'
                    . '<p>Your manuscript <strong>{title}</strong> ({manuscript_id}) has been submitted to Berkeley Journal.</p>'
                    . '<p>The editorial office will screen the submission and contact you with the next step.</p>'
                    . '<p><a href="{manuscript_url}">View manuscript</a></p>'
                    . '<p>Berkeley Journal</p>',
            ],
            'journal-manuscript-revision' => [
                'subject' => 'Revision requested | {manuscript_id}',
                'body' => '<p>Dear {name},</p>'
                    . '<p>The editor has requested a revision for <strong>{title}</strong> ({manuscript_id}).</p>'
                    . '<p><strong>Editorial notes:</strong><br>{notes}</p>'
                    . '<p><a href="{manuscript_url}">Open manuscript and resubmit</a></p>'
                    . '<p>Berkeley Journal</p>',
            ],
            'journal-manuscript-accepted' => [
                'subject' => 'Manuscript accepted | {manuscript_id}',
                'body' => '<p>Dear {name},</p>'
                    . '<p>Your manuscript <strong>{title}</strong> ({manuscript_id}) has been accepted.</p>'
                    . '<p><strong>Editorial notes:</strong><br>{notes}</p>'
                    . '<p><a href="{manuscript_url}">View manuscript</a></p>'
                    . '<p>Berkeley Journal</p>',
            ],
            'journal-manuscript-published' => [
                'subject' => 'Manuscript published | {manuscript_id}',
                'body' => '<p>Dear {name},</p>'
                    . '<p>Your manuscript <strong>{title}</strong> ({manuscript_id}) is now published.</p>'
                    . '<p><a href="{article_url}">View published article</a></p>'
                    . '<p>Berkeley Journal</p>',
            ],
            'journal-reviewer-invited' => [
                'subject' => 'Peer review invitation | {manuscript_id}',
                'body' => '<p>Dear {name},</p>'
                    . '<p>You have been invited to review <strong>{title}</strong> ({manuscript_id}).</p>'
                    . '<p><a href="{review_url}">Open the review assignment</a></p>'
                    . '<p>Berkeley Journal</p>',
            ],
            'journal-payment-reminder' => [
                'subject' => 'Payment pending | {manuscript_id}',
                'body' => '<p>Dear {name},</p>'
                    . '<p>Your manuscript <strong>{title}</strong> ({manuscript_id}) is submitted, and the publishing package payment is still pending.</p>'
                    . '<p>Package: {package}<br>Amount: {amount}</p>'
                    . '<p><a href="{payment_url}">Complete payment</a></p>'
                    . '<p>Berkeley Journal</p>',
            ],
        ];

        foreach ($defaults as $name => $data) {
            if (! Email::query()->where('name', $name)->exists()) {
                Email::query()->create([
                    'name' => $name,
                    'subject' => $data['subject'],
                    'body' => $data['body'],
                    'cc' => null,
                    'bcc' => null,
                ]);
            }
        }
    }

    public static function sendRegistration(User $user, string $password): void
    {
        self::ensureTemplates();

        $template = Email::query()->where('name', 'journal-user-registration')->first()
            ?: Email::query()->where('name', 'user-registration')->first();

        if (! $template) {
            return;
        }

        $roleName = (string) ($user->roles()->value('name') ?? 'journal_author');
        $roleLabel = function_exists('role_display_name')
            ? role_display_name($roleName)
            : ucfirst(str_replace('_', ' ', $roleName));
        $loginUrl = function_exists('path_login_url')
            ? path_login_url('journal')
            : url('/journal/login');

        $subject = self::journalize((string) $template->subject);
        $body = str_replace(
            ['{name}', '{email}', '{password}', '{role}', '{login_url}'],
            [$user->name, $user->email, $password, $roleLabel, $loginUrl],
            (string) $template->body
        );
        $body = self::journalize($body);

        $cc = ! empty($template->cc) ? array_filter(array_map('trim', explode(',', $template->cc))) : [];
        $bcc = ! empty($template->bcc) ? array_filter(array_map('trim', explode(',', $template->bcc))) : [];

        $mailable = function_exists('portal_user_mailable')
            ? portal_user_mailable($user, $subject, $body)
            : new \App\Mail\JournalMail($user, $subject, $body);

        Mail::to($user->email)
            ->cc($cc)
            ->bcc($bcc)
            ->send($mailable);
    }

    public static function sendManuscriptNotice(JournalManuscript $row, string $event): void
    {
        $map = [
            'submitted' => 'journal-manuscript-submitted',
            'revision' => 'journal-manuscript-revision',
            'accepted' => 'journal-manuscript-accepted',
            'published' => 'journal-manuscript-published',
        ];
        $templateName = $map[$event] ?? '';
        if ($templateName === '') {
            return;
        }

        self::ensureTemplates();
        $template = Email::query()->where('name', $templateName)->first();
        if (! $template) {
            return;
        }

        $row->loadMissing('author');
        $author = $row->author;
        $to = trim((string) ($row->corresponding_author_email ?: optional($author)->email));
        if ($to === '' || ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $name = trim((string) ($row->corresponding_author_name ?: optional($author)->name ?: 'Author'));
        $loginUrl = function_exists('path_login_url') ? path_login_url('journal') : url('/journal/login');
        $manuscriptUrl = url('/journal/manuscripts/' . $row->id);
        $articleUrl = $row->slug ? url('/journal/articles/' . $row->slug) : $manuscriptUrl;
        $notes = trim((string) ($row->decision_notes ?: 'Please sign in to view the editorial notes.'));
        $replacements = [
            '{name}' => $name,
            '{email}' => $to,
            '{manuscript_id}' => method_exists($row, 'publicCode') ? $row->publicCode() : ('BJM-' . $row->id),
            '{title}' => (string) $row->title,
            '{status}' => class_exists(JournalWorkflow::class) ? JournalWorkflow::statusLabel((string) $row->status) : (string) $row->status,
            '{notes}' => nl2br(e($notes)),
            '{manuscript_url}' => $manuscriptUrl,
            '{article_url}' => $articleUrl,
            '{login_url}' => $loginUrl,
        ];

        $subject = self::journalize(str_replace(array_keys($replacements), array_values($replacements), (string) $template->subject));
        $body = self::journalize(str_replace(array_keys($replacements), array_values($replacements), (string) $template->body));
        $cc = ! empty($template->cc) ? array_filter(array_map('trim', explode(',', $template->cc))) : [];
        $bcc = ! empty($template->bcc) ? array_filter(array_map('trim', explode(',', $template->bcc))) : [];

        $mailable = $author && function_exists('portal_user_mailable')
            ? portal_user_mailable($author, $subject, $body)
            : new \App\Mail\JournalMail($author, $subject, $body);

        try {
            Mail::to($to)->cc($cc)->bcc($bcc)->send($mailable);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public static function sendReviewerInvite(JournalManuscript $row, \App\Models\JournalPeerReview $review): void
    {
        self::ensureTemplates();
        $template = Email::query()->where('name', 'journal-reviewer-invited')->first();
        if (! $template) {
            return;
        }

        $review->loadMissing('reviewer');
        $reviewer = $review->reviewer;
        $to = trim((string) optional($reviewer)->email);
        if ($to === '' || ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $loginUrl = function_exists('path_login_url') ? path_login_url('journal') : url('/journal/login');
        $replacements = [
            '{name}' => (string) (optional($reviewer)->name ?: 'Reviewer'),
            '{email}' => $to,
            '{manuscript_id}' => method_exists($row, 'publicCode') ? $row->publicCode() : ('BJM-' . $row->id),
            '{title}' => (string) $row->title,
            '{review_url}' => url('/journal/reviews/' . $review->id),
            '{login_url}' => $loginUrl,
        ];

        $subject = self::journalize(str_replace(array_keys($replacements), array_values($replacements), (string) $template->subject));
        $body = self::journalize(str_replace(array_keys($replacements), array_values($replacements), (string) $template->body));
        $cc = ! empty($template->cc) ? array_filter(array_map('trim', explode(',', $template->cc))) : [];
        $bcc = ! empty($template->bcc) ? array_filter(array_map('trim', explode(',', $template->bcc))) : [];
        $mailable = $reviewer && function_exists('portal_user_mailable')
            ? portal_user_mailable($reviewer, $subject, $body)
            : new \App\Mail\JournalMail($reviewer, $subject, $body);

        try {
            Mail::to($to)->cc($cc)->bcc($bcc)->send($mailable);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public static function sendPaymentReminder(JournalManuscript $row): void
    {
        self::ensureTemplates();
        $template = Email::query()->where('name', 'journal-payment-reminder')->first();
        if (! $template) {
            return;
        }

        $row->loadMissing('author');
        $author = $row->author;
        $to = trim((string) ($row->corresponding_author_email ?: optional($author)->email));
        if ($to === '' || ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $name = trim((string) ($row->corresponding_author_name ?: optional($author)->name ?: 'Author'));
        $loginUrl = function_exists('path_login_url') ? path_login_url('journal') : url('/journal/login');
        $replacements = [
            '{name}' => $name,
            '{email}' => $to,
            '{manuscript_id}' => method_exists($row, 'publicCode') ? $row->publicCode() : ('BJM-' . $row->id),
            '{title}' => (string) $row->title,
            '{package}' => method_exists($row, 'packageLabel') ? $row->packageLabel() : 'Publishing package',
            '{amount}' => method_exists($row, 'paymentDetailsLabel') ? $row->paymentDetailsLabel() : 'Payment pending',
            '{payment_url}' => url('/journal/manuscripts/' . $row->id . '/checkout'),
            '{manuscript_url}' => url('/journal/manuscripts/' . $row->id),
            '{login_url}' => $loginUrl,
        ];

        $subject = self::journalize(str_replace(array_keys($replacements), array_values($replacements), (string) $template->subject));
        $body = self::journalize(str_replace(array_keys($replacements), array_values($replacements), (string) $template->body));
        $cc = ! empty($template->cc) ? array_filter(array_map('trim', explode(',', $template->cc))) : [];
        $bcc = ! empty($template->bcc) ? array_filter(array_map('trim', explode(',', $template->bcc))) : [];
        $mailable = $author && function_exists('portal_user_mailable')
            ? portal_user_mailable($author, $subject, $body)
            : new \App\Mail\JournalMail($author, $subject, $body);

        try {
            Mail::to($to)->cc($cc)->bcc($bcc)->send($mailable);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public static function journalize(string $text): string
    {
        $loginUrl = function_exists('path_login_url')
            ? path_login_url('journal')
            : url('/journal/login');

        $replacements = [
            'https://eduberkeley.com/login' => $loginUrl,
            'http://eduberkeley.com/login' => $loginUrl,
            url('/login') => $loginUrl,
            'Berkeley School of Business, Arts &amp; Sciences' => 'Berkeley Journal',
            'Berkeley School of Business, Arts & Sciences' => 'Berkeley Journal',
            'Administration Department' => 'Berkeley Journal',
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $text);
    }
}
