<?php

namespace App\Models;

use App\Traits\PopulateTenantID;
use Eloquent as Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

class DoctorProfileVerification extends Model
{
    use BelongsToTenant, PopulateTenantID;

    public $table = "doctor_profile_verification";

    public $fillable = ["doctor_id", "document_url", "is_verified"];

    protected $casts = [
        "id" => "integer",
    ];
}
