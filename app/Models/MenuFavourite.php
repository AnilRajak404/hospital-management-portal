<?php

namespace App\Models;

use App\Traits\PopulateTenantID;
use Eloquent as Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

class MenuFavourite extends Model
{
    use BelongsToTenant, PopulateTenantID;
    public $table = "menu_favourite";

    public $fillable = [
        "id",
        "user_id",
        "route_name",
        "module_id",
        "tenant_id",
        "icon",
        "image",
        "color",
        "menu_title",
    ];
}
