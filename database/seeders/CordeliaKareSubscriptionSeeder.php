<?php

namespace Database\Seeders;

use App\Models\MultiTenant;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CordeliaKareSubscriptionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $subscriptionPlan = SubscriptionPlan::where("is_default", 1)->first();
        $trialDays = $subscriptionPlan->trial_days;

        $cordelia_tenant = MultiTenant::where(
            "tenant_username",
            User::CORDELIAADMIN
        )->first()->id;

        $user = User::where("tenant_id", $cordelia_tenant)
            ->where("is_super_admin_default", 1)
            ->first();
        $subscription = [
            "user_id" => $user->id,
            "subscription_plan_id" => $subscriptionPlan->id,
            "plan_amount" => $subscriptionPlan->price,
            "plan_frequency" => $subscriptionPlan->frequency,
            "starts_at" => Carbon::now(),
            "ends_at" => Carbon::now()->addDays($trialDays),
            "trial_ends_at" => null,
            "status" => Subscription::ACTIVE,
            "sms_limit" => $subscriptionPlan->sms_limit,
        ];
        Subscription::create($subscription);
    }
}
