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
        return $this->from('journals@eduberkeley.com', 'Berkeley Journal')
            ->subject($this->subject)
            ->view('emails.journals-layout')
            ->with([
                'subject' => $this->subject,
                'body' => $this->body,
            ]);
    }
}
