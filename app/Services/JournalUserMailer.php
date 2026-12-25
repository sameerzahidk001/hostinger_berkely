<?php

namespace App\Services;

use App\Models\Email;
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
