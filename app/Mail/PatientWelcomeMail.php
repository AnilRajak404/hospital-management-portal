<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Barryvdh\DomPDF\Facade\Pdf;

class PatientWelcomeMail extends Mailable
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
        $sendInvoice = false,
        $pdfurl,
        $is_superadmin = null
    ) {
        $this->view = $view;
        $this->subject = $subject;
        $this->data = $data;
        $this->user = $user;
        $this->sendInvoice = $sendInvoice;
        $this->pdf_url = $pdfurl;
        $this->is_superadmin = $is_superadmin;
    }

    public function build()
    {
        // $pdf = Pdf::loadView("patients.includes.idcard", [
        //     "logo" => parse_url(getLogoUrl(), PHP_URL_PATH),
        //     "hoslogo" => parse_url(getSuperAdminAppLogoUrl(), PHP_URL_PATH),
        //     "user" => $this->user,
        //     "image" => parse_url($this->user->image_pdf_url, PHP_URL_PATH),
        // ]);

        $invoicepdf = null;

        if ($this->sendInvoice) {
            $invoicepdf = Pdf::loadView(
                "patients.includes.registrationinvoice",
                [
                    "logo" => parse_url(getLogoUrl(), PHP_URL_PATH),
                    "hoslogo" => parse_url(
                        getSuperAdminAppLogoUrl(),
                        PHP_URL_PATH
                    ),
                    "user" => $this->user,
                    "image" => parse_url(
                        $this->user->image_pdf_url,
                        PHP_URL_PATH
                    ),
                ]
            );
        }

        $sendInvoice = $this->sendInvoice;
        return $this->subject($this->subject)
            ->markdown($this->view)
            ->with([
                "data" => $this->data,
                "user" => $this->user,
                "is_superadmin" => $this->is_superadmin,
            ])
            ->attachData(file_get_contents($this->pdf_url), "HMSCARD.pdf", [
                "mime" => "application/pdf",
            ])

            ->when($sendInvoice, function ($message) use ($invoicepdf) {
                $message->attachData($invoicepdf->output(), "INVOICE.pdf", [
                    "mime" => "application/pdf",
                ]);
            });
    }
}
