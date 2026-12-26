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

    public function __construct($user, $subject, $body)
    {
        $this->user = $user;
        $this->subject = $subject;
        $this->body = $body;
    }

    public function build()
    {
        $mail = $this->subject($this->subject)
            ->view('emails.layout')
            ->with([
                'subject' => $this->subject,
                'body' => $this->body
                    ]);

        if (function_exists('path_auth_prefix') && path_auth_prefix() === 'consulting' && function_exists('portal_mail_from')) {
            $from = portal_mail_from('consulting');
            if (! empty($from['address'])) {
                $mail->from($from['address'], $from['name'] ?? 'Berkeley Consulting');
            }
        }

        return $mail;
    }
}