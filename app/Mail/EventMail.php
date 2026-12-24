<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class EventMail extends Mailable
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
        return $this->from('events@eduberkeley.com', 'Berkeley Events')
            ->subject($this->subject)
            ->view('emails.events-layout')
            ->with([
                'subject' => $this->subject,
                'body' => $this->body,
            ]);
    }
}
