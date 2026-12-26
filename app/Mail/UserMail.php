<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class UserMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $subject;
    public $body;
    public $fromPortal;

    public function __construct($user, $subject, $body, $fromPortal = null)
    {
        $this->user = $user;
        $this->subject = $subject;
        $this->body = $body;
        $this->fromPortal = $fromPortal;
    }

    public function build()
    {
        $mail = $this->subject($this->subject)
            ->view('emails.layout')
            ->with([
                'subject' => $this->subject,
                'body' => $this->body
                    ]);

        $fromPortal = $this->fromPortal;
        if (! $fromPortal && function_exists('path_auth_prefix') && path_auth_prefix() === 'consulting') {
            $fromPortal = 'consulting';
        }
        if ($fromPortal === 'consulting' && function_exists('portal_mail_from')) {
            $from = portal_mail_from('consulting');
            if (! empty($from['address'])) {
                $mail->from($from['address'], $from['name'] ?? 'Berkeley Consulting');
            }
            $mail->mailer(function_exists('portal_mailer') ? portal_mailer('consulting') : 'smtp_consulting');
        }

        return $mail;
    }
}