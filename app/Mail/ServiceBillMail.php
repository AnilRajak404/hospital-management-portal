<?php

namespace App\Mail;

use App\Models\Patient;
use App\Models\ServiceBilling;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Barryvdh\DomPDF\Facade\Pdf;

class ServiceBillMail extends Mailable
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
        $paymenthistory
    ) {
        $this->view = $view;
        $this->subject = $subject;
        $this->data = $data;
        $this->user = $user;
        $this->sendInvoice = $sendInvoice;
        $this->paymenthistory = $paymenthistory;
    }

    public function build()
    {
        $invoicepdf = null;

        if ($this->sendInvoice) {
            $patient_info = Patient::find($this->paymenthistory->patient_id);
            $serviceBill = ServiceBilling::find(
                $this->paymenthistory->owner->id
            );
            $invoicepdf = Pdf::loadView(
                "patients.includes.patientservicebill",
                [
                    "logo" => parse_url(getLogoUrl(), PHP_URL_PATH),
                    "hoslogo" => parse_url(
                        getSuperAdminAppLogoUrl(),
                        PHP_URL_PATH
                    ),
                    "user" => $patient_info->patientUser,
                    "bill" => $serviceBill,
                    "image" => parse_url(
                        $patient_info->patientUser->image_pdf_url,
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
                "amount" => $this->paymenthistory->pay_amount,
                "date" => date("Y-m-d"),
                "invoice_number" => $this->paymenthistory->invoice_number,
            ])

            ->when($sendInvoice, function ($message) use ($invoicepdf) {
                $message->attachData($invoicepdf->output(), "INVOICE.pdf", [
                    "mime" => "application/pdf",
                ]);
            });
    }
}
