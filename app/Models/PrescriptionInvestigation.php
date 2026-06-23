<?php

namespace App\Models;

use App\Traits\PopulateTenantID;
use Eloquent as Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class PrescriptionInvestigation extends Model
{
    use BelongsToTenant, PopulateTenantID;

    public $table = "prescription_investigation";

    public $guarded = [];

    public function services()
    {
        return $this->belongsTo(Service::class, "service_id", "id");
    }
}
