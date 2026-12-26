<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class JournalMail extends Mailable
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
        $from = function_exists('portal_mail_from')
            ? portal_mail_from('journal')
            : ['address' => 'journals@eduberkeley.com', 'name' => 'Berkeley Journal'];

        return $this->mailer(function_exists('portal_mailer') ? portal_mailer('journal') : 'smtp_journal')
            ->from($from['address'], $from['name'])
            ->subject($this->subject)
            ->view('emails.journals-layout')
            ->with([
                'subject' => $this->subject,
                'body' => $this->body,
            ]);
    }
}
