<?php

namespace App\Models;

use App\Traits\CreatedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;
use App\Traits\PopulateTenantID;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Str;

class PaymentHistory extends Model
{
    use HasFactory;
    use BelongsToTenant, CreatedBy;

    protected $table = "payment_history";

    protected $fillable = [
        "owner_id",
        "owner_type",
        "payment_type",
        "payment_method",
        "pay_amount",
        "razorpay_order_id",
        "razorpay_payment_id",
        "payment_status",
        "payment_date",
        "currency",
        "invoice_number",
        "patient_id",
        "created_by",
        "tracking_id",
        "bank_ref_no",
        "payment_mode",
        "trans_date",
        "bill_status",
        "razerpay_transfer_id",
        "razerpay_transfer_amount",
        "razerpay_transfer_to",
    ];

    protected $casts = [
        "owner_id" => "integer",
        "owner_type" => "string",
    ];

    const PAYMENT_TYPE = [
        1 => "Patient Registration Fee",
        2 => "OPD Registration Fee",
        3 => "Service Billing",
        4 => "Appointment Registration Fee",
    ];

    const BILLSTATUS = [
        1 => "Completed",
        2 => "Cancelled",
        3 => "Partially Cancelled",
        4 => "Failed",
        5 => "Pending",
    ];

    const PAYMENT_METHOD = [
        1 => "Cash",

        2 => "Razorpay",
    ];

    /**
     * @return MorphTo
     */
    public function owner()
    {
        return $this->morphTo();
    }

    public static function generateUniqueInvoiceNumber()
    {
        $InvoiceNumber = "INVOICE" . strtoupper(Str::random(8));
        while (true) {
            $isExist = self::whereInvoiceNumber($InvoiceNumber)->exists();
            if ($isExist) {
                self::generateUniqueInvoiceNumber();
            }
            break;
        }

        return $InvoiceNumber;
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class, "patient_id", "id");
    }

    public function author()
    {
        return $this->belongsTo(User::class, "created_by", "id");
    }
}
