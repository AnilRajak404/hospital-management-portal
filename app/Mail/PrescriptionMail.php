<?php

namespace App\Mail;

use App\Http\Controllers\PrescriptionController;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PrescriptionMail extends Mailable
{
    use Queueable, SerializesModels;

    private $data;
    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($view, $subject, $user = null, $pdf)
    {
        $this->view = $view;
        $this->subject = $subject;

        $this->user = $user;
        $this->pdf = $pdf;
    }
    public function build()
    {
        return $this->subject($this->subject)
            ->markdown($this->view)
            ->with([
                "user" => $this->user,
            ])
            ->attachData($this->pdf, "prescription.pdf", [
                "mime" => "application/pdf",
            ]);
    }
}
