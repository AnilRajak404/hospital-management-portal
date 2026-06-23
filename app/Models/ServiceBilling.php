<?php

namespace App\Models;

use App\Traits\PopulateTenantID;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;
use Str;
use Carbon\Carbon;
class ServiceBilling extends Model
{
    use BelongsToTenant, PopulateTenantID;

    public $table = "service_bills";

    public $fillable = [
        "patient_id",
        "patient_opd_id",
        "bill_id",
        "bill_date",
        "amount",
        "refund_amount",
    ];

    /**
     * The attributes that should be casted to native types.
     *
     * @var array
     */
    protected $casts = [
        "id" => "integer",

        "patient_id" => "integer",
        "bill_date" => "datetime",
        "amount" => "double",
    ];

    /**
     * Validation rules
     *
     * @var array
     */
    public static $rules = [
        "patient_id" => "required|integer|min:1",
        "bill_date" => "required|string",
    ];

    public static $messages = [
        "patient_id.required" => "The Admission id field is required.",
        "min" => "Please select at least one patient.",
    ];

    const BILLTYPES = [
        1 => "Bill",
        2 => "Service Bill",
    ];

    /**
     * @return HasMany
     */
    public function billItems()
    {
        return $this->hasMany(ServiceBillingItems::class, "bill_id", "id");
    }

    public function registrationpayment()
    {
        return $this->morphOne(PaymentHistory::class, "owner");
    }

    /**
     * @return BelongsTo
     */
    public function patient()
    {
        return $this->belongsTo(Patient::class, "patient_id");
    }

    public function setBillDateAttribute($value)
    {
        $this->attributes["bill_date"] = Carbon::parse($value)->format(
            "Y-m-d H:i:s"
        );
    }

    /**
     * @return HasOne
     */
    public function patientAdmission()
    {
        return $this->hasOne(
            PatientAdmission::class,
            "patient_id",
            "patient_id"
        );
    }

    /**
     * @return string
     */
    public static function generateUniqueBillId()
    {
        $billId = mb_strtoupper(Str::random(6));
        while (true) {
            $isExist = self::whereBillId($billId)->exists();
            if ($isExist) {
                self::generateUniqueBillId();
            }
            break;
        }

        return $billId;
    }
}
