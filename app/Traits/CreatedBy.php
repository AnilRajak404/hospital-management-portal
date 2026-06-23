<?php

namespace App\Traits;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Class SaveTenantID
 */
trait CreatedBy
{
    protected static function booted()
    {
        if (Auth::check()) {
            $user = Auth::user();

            $id = $user->id;

            if ($user->hasRole("Patient")) {
                $authUser = User::withoutGlobalScope(
                    new \Stancl\Tenancy\Database\TenantScope()
                )
                    ->where("tenant_id", $user->owner->tenant_id)
                    ->first();

                $id = $authUser->id;
            }
            static::saving(function ($modal) use ($id) {
                $modal->created_by = $id;
                $modal->tenant_id = Auth::user()->tenant_id;
            });
        } else {
            static::saving(function ($modal) {
                $modal->created_by = null;
                $modal->tenant_id = $modal->tenant_id;
            });
        }
    }
}
