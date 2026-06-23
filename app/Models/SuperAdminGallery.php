<?php

namespace App\Models;

use Eloquent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class SuperAdminGallery extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;

    public $table = "super_admin_galleries";

    public $fillable = ["title", "description", "status"];

    const MEDIACOLLECTION = "superadmin/gallery";
}
