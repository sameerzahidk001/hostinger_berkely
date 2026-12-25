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
    public $attachmentData;
    public $attachmentName;

    public function __construct($user, $subject, $body, ?string $attachmentData = null, ?string $attachmentName = null)
    {
        $this->user = $user;
        $this->subject = $subject;
        $this->body = $body;
        $this->attachmentData = $attachmentData;
        $this->attachmentName = $attachmentName;
    }

    public function build()
    {
        $mail = $this->from('events@eduberkeley.com', 'Berkeley Events')
            ->subject($this->subject)
            ->view('emails.events-layout')
            ->with([
                'subject' => $this->subject,
                'body' => $this->body,
            ]);

        if (is_string($this->attachmentData) && $this->attachmentData !== '') {
            $mail->attachData($this->attachmentData, $this->attachmentName ?: 'ticket.pdf', [
                'mime' => 'application/pdf',
            ]);
        }

        return $mail;
    }
}
