<?php
namespace App\Models;

use App\Traits\PopulateTenantID;
use Eloquent as Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

class AppointmentTeleconsultation extends Model
{
    use BelongsToTenant, PopulateTenantID;

    public $table = "appointments_teleconsultation";

    public $fillable = [
        "appointment_id",
        "meeting_id",
        "duration",
        "tenant_id",
    ];
    protected $casts = [
        "id" => "integer",
        "appointment_id" => "integer",
    ];
}
