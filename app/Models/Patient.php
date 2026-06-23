<?php

namespace App\Models;

use App\Traits\PopulateTenantID;
use Eloquent as Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;
use Str;

/**
 * Class Patient
 *
 * @version February 14, 2020, 5:53 am UTC
 *
 * @property int user_id
 * @property int $id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 *
 * @method static Builder|Patient newModelQuery()
 * @method static Builder|Patient newQuery()
 * @method static Builder|Patient query()
 * @method static Builder|Patient whereCreatedAt($value)
 * @method static Builder|Patient whereId($value)
 * @method static Builder|Patient whereUpdatedAt($value)
 * @method static Builder|Patient whereUserId($value)
 * @mixin Model
 *
 * @property int $is_default
 * @property-read \App\Models\Address|null $address
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\PatientAdmission[] $admissions
 * @property-read int|null $admissions_count
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\AdvancedPayment[] $advancedpayments
 * @property-read int|null $advancedpayments_count
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\Appointment[] $appointments
 * @property-read int|null $appointments_count
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\Bill[] $bills
 * @property-read int|null $bills_count
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\PatientCase[] $cases
 * @property-read int|null $cases_count
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\Document[] $documents
 * @property-read int|null $documents_count
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\Invoice[] $invoices
 * @property-read int|null $invoices_count
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\VaccinatedPatients[] $vaccinations
 * @property-read int|null $vaccinations_count
 *
 * @method static Builder|Patient whereIsDefault($value)
 */
class Patient extends Model
{
    use BelongsToTenant, PopulateTenantID;

    public $table = "patients";

    public $fillable = [
        "user_id",
        "tenant_id",
        "father_name",
        "registration_type",
        "aadhar_number",
        "pan_number",
        "passport_number",
        "emergencycontact",
        "emergency_prefix_code",
        "emergencycontact_relation",
        "referrel",
        "patient_unique_id",
        "relation_id",
        "relation",
        "pre_book",
        "cordelia_patient_id",
        "obesity",
        "diabetes",
        "high_blood_pressure",
        "heart_disease",
        "high_blood_lipid_levels",
        "arthritis",
        "asthma",
        "sleep_apnea",
        "respiratory_disease",
        "mental_health_issues",
        "cerebrovascular_disease",
        "joint_disease",
        "sensory_impairment",
    ];

    const STATUS_ALL = 2;

    const ACTIVE = 1;

    const INACTIVE = 0;

    const STATUS_ARR = [
        self::STATUS_ALL => "All",
        self::ACTIVE => "Active",
        self::INACTIVE => "Deactive",
    ];

    const REGISTRATIONTYPE = [
        1 => "Aadhar Number",
        2 => "PanCard Number",
        3 => "PassPort Number",
        4 => "ABHA Number",
    ];
    const PAYMENTTYPE = [
        1 => "Cash",
        2 => "Razorpay",
    ];

    const PAYMENTTYPECC = [
        1 => "Cash",
        2 => "CC Avenue",
    ];

    const FILTER_STATUS_ARR = [
        0 => "All",
        1 => "Active",
        2 => "Deactive",
    ];
    const ABHAREGISTRATIONTYPE = [
        1 => "Aadhar Number",
        2 => "Mobile Number",
        3 => "Abha Number",
    ];

    const ABHAOTPTYPE = [
        1 => "Aadhar OTP",
        2 => "Abha/Mobile OTP",
    ];


    /**
     * The attributes that should be casted to native types.
     *
     * @var array
     */
    protected $casts = [
        "id" => "integer",
        "user_id" => "integer",
    ];

    /**
     * Validation rules
     *
     * @var array
     */
    public static $rules = [
        "first_name" => "required",
        "last_name" => "required",
        "email" => "required|email:filter|unique:users,email",
        "father_name" => "required",
        "dob" => "required|date",
        "phone" => "required|numeric",
        "password" => "nullable",
        "gender" => "required",
        "image" => "mimes:jpeg,png,jpg,gif,webp",
    ];

    public static function getActivePatientNames()
    {
        $patients = DB::table("users")
            ->where("status", User::ACTIVE)
            ->where("patients.tenant_id", getLoggedInUser()->tenant_id)
            ->join("patients", "users.id", "=", "patients.user_id")
            ->select(["users.first_name", "users.last_name", "patients.id"])
            ->orderBy("first_name")
            ->get();
        $patientsNames = collect();
        foreach ($patients as $patient) {
            $patientsNames[$patient->id] =
                ucfirst($patient->first_name) .
                " " .
                ucfirst($patient->last_name);
        }

        return $patientsNames;
    }

    public static function generateUniquePatientNumber()
    {
        $PatientNumber = date("Y") . strtoupper(Str::random(8));
        while (true) {
            $isExist = self::wherePatientUniqueId($PatientNumber)->exists();
            if ($isExist) {
                self::generateUniqueOpdNumber();
            }
            break;
        }

        return $PatientNumber;
    }

    /**
     * @return BelongsTo
     */
    public function patientUser()
    {
        return $this->belongsTo(User::class, "user_id");
    }

    /**
     * @return BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(User::class, "user_id");
    }

    /**
     * @return MorphOne
     */
    public function address()
    {
        return $this->morphOne(Address::class, "owner");
    }

    public function registrationpayment()
    {
        return $this->morphOne(PaymentHistory::class, "owner");
    }

    /**
     * @return HasMany
     */
    public function cases()
    {
        return $this->hasMany(PatientCase::class, "patient_id");
    }

    /**
     * @return HasMany
     */
    public function appointments()
    {
        return $this->hasMany(Appointment::class, "patient_id");
    }

    /**
     * @return HasMany
     */
    public function admissions()
    {
        return $this->hasMany(PatientAdmission::class, "patient_id");
    }

    /**
     * @return HasMany
     */
    public function bills()
    {
        return $this->hasMany(Bill::class, "patient_id");
    }

    /**
     * @return HasMany
     */
    public function invoices()
    {
        return $this->hasMany(Invoice::class, "patient_id");
    }

    /**
     * @return HasMany
     */
    public function advancedpayments()
    {
        return $this->hasMany(AdvancedPayment::class, "patient_id");
    }

    /**
     * @return HasMany
     */
    public function documents()
    {
        return $this->hasMany(Document::class, "patient_id");
    }

    /**
     * @return HasMany
     */
    public function vaccinations()
    {
        return $this->hasMany(VaccinatedPatients::class, "patient_id");
    }

    public function opd()
    {
        return $this->hasMany(OpdPatientDepartment::class, "patient_id");
    }
}
