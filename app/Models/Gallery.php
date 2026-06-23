<?php

namespace App\Models;

use App\Traits\PopulateTenantID;
use Eloquent;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

/**
 * App\Models\Gallery
 *
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read mixed $document_url
 * @property-read Collection|Media[] $media
 * @property-read int|null $media_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Gallery newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Gallery newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Gallery query()
 * @method static \Illuminate\Database\Eloquent\Builder|Gallery whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Gallery whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Gallery whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Gallery whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Gallery whereUpdatedAt($value)
 * @mixin Eloquent
 */
class Gallery extends Model implements HasMedia
{
    use InteractsWithMedia, BelongsToTenant, PopulateTenantID;

    const PATH = "galleries";

    const MEDIACOLLECTION = "gallery/media";

    protected $table = "gallery";

    protected $fillable = ["name", "description"];

    /**
     * Validation rules
     *
     * @var array
     */
    public static $rules = [
        //'name' => 'required',
        //  'description' => 'required',
        // 'profile' => 'required,mimes:jpeg,png,jpg,gif,webp,svg',
        "profile" =>
            "required|mimes:jpeg,png,jpg,gif,webp,svg|dimensions:min_width=400,max_width=1200,min_height=400,max_height=600",
    ];

    public static $Updaterules = [
        //'name' => 'required',
        //  'description' => 'required',
        // 'profile' => 'required,mimes:jpeg,png,jpg,gif,webp,svg',
        "profile" =>
            "mimes:jpeg,png,jpg,gif,webp,svg|dimensions:min_width=400,max_width=1200,min_height=400,max_height=600",
    ];

    /**
     * @var array
     */
    protected $appends = ["document_url"];

    /**
     * @return mixed
     */
    public function getDocumentUrlAttribute()
    {
        /**
         * @var Media $media
         */
        $media = $this->media->first();
        if (!empty($media)) {
            return $media->getFullUrl();
        }

        return getUserImageInitial($this->id, $this->name);
    }
}
