<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Barryvdh\DomPDF\Facade\Pdf;

class PatientOpdMail extends Mailable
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
        $patientOpd,
        $appointment = false,
        $is_api = false,
        $tenant_id = null
    ) {
        $this->view = $view;
        $this->subject = $subject;
        $this->data = $data;
        $this->user = $user;
        $this->sendInvoice = $sendInvoice;
        $this->patientOpd = $patientOpd;
        $this->appointment = $appointment;
        $this->is_api = $is_api;
        $this->tenant_id = $tenant_id;
    }

    public function build()
    {
        $invoicepdf = null;

        $view = $this->appointment
            ? "patients.includes.patientappointmentinvoice"
            : "patients.includes.patientopdinvoice";

        if ($this->sendInvoice) {
            $invoicepdf = Pdf::loadView($view, [
                "logo" => $this->is_api
                    ? parse_url(getLogoUrlApi($this->tenant_id), PHP_URL_PATH)
                    : parse_url(getLogoUrl(), PHP_URL_PATH),
                "hoslogo" => parse_url(getSuperAdminAppLogoUrl(), PHP_URL_PATH),
                "user" => $this->user,
                "patientOpd" => $this->patientOpd,
                "image" => parse_url($this->user->image_pdf_url, PHP_URL_PATH),
            ]);
        }

        $sendInvoice = $this->sendInvoice;
        return $this->subject($this->subject)
            ->markdown($this->view)
            ->with([
                "data" => $this->data,
                "user" => $this->user,
                "patientOpd" => $this->patientOpd,
                "is_api" => $this->is_api,
                "tenant_id" => $this->tenant_id,
            ])

            ->when($sendInvoice, function ($message) use ($invoicepdf) {
                $message->attachData($invoicepdf->output(), "INVOICE.pdf", [
                    "mime" => "application/pdf",
                ]);
            });
    }
}
