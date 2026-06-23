<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceBillingItems extends Model
{
    public $table = "service_bill_items";

    public $fillable = [
        "service_id",
        "service_name",
        "bill_id",
        "gst",
        "price",
        "amount",
        "discount",
        "item_status",
    ];

    /**
     * The attributes that should be casted to native types.
     *
     * @var array
     */
    protected $casts = [
        "id" => "integer",
        "service_name" => "string",
        "bill_id" => "integer",

        "price" => "double",
        "amount" => "double",
    ];

    /**
     * Validation rules
     *
     * @var array
     */
    public static $rules = [
        "service_name" => "required",

        "price" => 'required|regex:/^\d*(\.\d{1,2})?$/',
    ];

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function service()
    {
        return $this->belongsTo(Service::class, "service_id", "id");
    }
}
