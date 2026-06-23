<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

class BloodBankSeederModel extends Model
{
    use HasFactory;
    use BelongsToTenant;

    public $table = 'blood_banks';

    public $fillable = [
        'blood_group',
        'remained_bags',
        'tenant_id'
    ];

    protected $casts = [
        'id' => 'integer',
        'blood_group' => 'string',
        'remained_bags' => 'integer',
    ];

}
