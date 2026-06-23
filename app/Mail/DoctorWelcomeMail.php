<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DoctorWelcomeMail extends Mailable
{
    use Queueable, SerializesModels;
    protected $data;
    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(
        $view,
        $subject,
        $data = [],
        $user = null,
        $is_superadmin = null,
        $hospitallogo = null
    ) {
        //
        $this->view = $view;
        $this->subject = $subject;
        $this->data = $data;
        $this->user = $user;
        $this->is_superadmin = $is_superadmin;
        $this->hospitallogo = $hospitallogo;
    }

    public function build()
    {
        return $this->subject($this->subject)
            ->markdown($this->view)
            ->with([
                "data" => $this->data,
                "user" => $this->user,
                "is_superadmin" => $this->is_superadmin,
                "hospitallogo" => $this->hospitallogo,
            ]);
    }
}
