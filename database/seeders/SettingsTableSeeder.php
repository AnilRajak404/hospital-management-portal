<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;
use Session;

class SettingsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $userTenantId = session("tenant_id", null);
        $addressArray = Session::get("addressInfo");

        $imageUrl = "web/img/hms-saas-logo.png";
        $imageUrl_icon = "web/img/CordeliaKare_Favicon.png";

        Setting::create([
            "key" => "app_name",
            "value" => "CordeliaKare",
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
        Setting::create([
            "key" => "app_logo",
            "value" => $imageUrl,
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);

        Setting::create([
            "key" => "company_name",
            "value" => "CordeliaKare",
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
        Setting::create([
            "key" => "current_currency",
            "value" => "inr",
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
        Setting::create([
            "key" => "hospital_address",
            "value" => "address",
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
        Setting::create([
            "key" => "hospital_city",
            "value" => isset($addressArray["city"])
                ? $addressArray["city"]
                : null,
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
        Setting::create([
            "key" => "hospital_zip",
            "value" => isset($addressArray["zip"])
                ? $addressArray["zip"]
                : null,
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
        Setting::create([
            "key" => "hospital_state",
            "value" => isset($addressArray["state"])
                ? $addressArray["state"]
                : null,
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
        Setting::create([
            "key" => "hospital_country",
            "value" => isset($addressArray["country"])
                ? $addressArray["country"]
                : null,
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
        Setting::create([
            "key" => "hospital_latitude",
            "value" => isset($addressArray["hospital_latitude"])
                ? $addressArray["hospital_latitude"]
                : null,
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
        Setting::create([
            "key" => "hospital_longitude",
            "value" => isset($addressArray["hospital_longitude"])
                ? $addressArray["hospital_longitude"]
                : null,
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
        Setting::create([
            "key" => "hospital_email",
            "value" => "hms@cordeliatech.com",
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
        Setting::create([
            "key" => "hospital_phone",
            "value" => "+919632211381",
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
        Setting::create([
            "key" => "hospital_from_day",
            "value" => "Mon to Fri",
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
        Setting::create([
            "key" => "hospital_from_time",
            "value" => "9:00 AM to 9:00 PM",
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
        Setting::create([
            "key" => "hospital_regfee",
            "value" => "0",
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
        Setting::create([
            "key" => "hospital_theme_color",
            "value" => "3dc1d3",
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
        Setting::create([
            "key" => "hospital_theme_rgb",
            "value" => "61,194,211",
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
    }
}
