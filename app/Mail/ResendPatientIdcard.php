<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Barryvdh\DomPDF\Facade\Pdf;

class ResendPatientIdcard extends Mailable
{
    use Queueable, SerializesModels;

    private $data;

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
        $pdfurl
    ) {
        $this->view = $view;
        $this->subject = $subject;
        $this->data = $data;
        $this->user = $user;
        $this->pdf_url = $pdfurl;
    }

    public function build()
    {
        return $this->subject($this->subject)
            ->markdown($this->view)
            ->with([
                "data" => $this->data,
                "user" => $this->user,
            ])
            ->attachData(file_get_contents($this->pdf_url), "HMSCARD.pdf", [
                "mime" => "application/pdf",
            ]);
    }
}
