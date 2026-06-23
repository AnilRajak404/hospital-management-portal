<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ExceptionEmail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */

    public function __construct(
        $view,
        $subject,
        $existsemail = [],
        $is_superadmin
    ) {
        $this->view = $view;
        $this->subject = $subject;
        $this->existsemail = $existsemail;
        $this->is_superadmin = $is_superadmin;
    }

    public function build()
    {
        \Log::channel("import")->error("mail Size: ");
        return $this->subject($this->subject)
            ->markdown($this->view)
            ->with([
                "existsemail" => $this->existsemail,
                "superadmin" => $this->is_superadmin,
            ]);
    }
}
