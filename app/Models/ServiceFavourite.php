<?php

namespace App\Models;

use App\Traits\PopulateTenantID;
use Eloquent as Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

class ServiceFavourite extends Model
{
    use BelongsToTenant, PopulateTenantID;

    public $fillable = ["service_id", "tenant_id", "user_id"];

    public $table = "service_favourite";
}
