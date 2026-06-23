<?php

namespace App\Models;

use App\Traits\PopulateTenantID;
use Eloquent as Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

class ServiceDepartment extends Model
{
    use BelongsToTenant, PopulateTenantID;

    const STATUS_ALL = 2;

    const ACTIVE = 1;

    const INACTIVE = 0;

    const STATUS_ARR = [
        self::STATUS_ALL => "All",
        self::ACTIVE => "Active",
        self::INACTIVE => "Deactive",
    ];

    const FILTER_STATUS_ARRAY = [
        0 => "All",
        1 => "Active",
        2 => "Deactive",
    ];
    public $fillable = [
        "department_name",
        "tenant_id",
        "description",
        "status",
    ];

    public $table = "service_department";
}
