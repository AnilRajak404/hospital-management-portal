<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Traits\PopulateTenantID;
use Eloquent as Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Carbon;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

class NurseDoctorMapping extends Model
{
    use BelongsToTenant, PopulateTenantID;

    public $table = "nurse_doctor_mapping";

    public $fillable = ["nurse_id", "doctor_id"];

    protected $casts = [
        "id" => "integer",
        "nurse_id" => "integer",
        "doctor_id" => "integer",
    ];
}
