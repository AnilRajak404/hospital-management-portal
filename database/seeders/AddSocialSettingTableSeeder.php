<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class AddSocialSettingTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $userTenantId = session("tenant_id", null);
        $favicon = "web/img/CordeliaKare_Favicon.png";

        Setting::create([
            "key" => "favicon",
            "value" => $favicon,
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
        Setting::create([
            "key" => "facebook_url",
            "value" => "https://www.facebook.com/test",
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
        Setting::create([
            "key" => "twitter_url",
            "value" => "https://twitter.com/test?lang=en",
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
        Setting::create([
            "key" => "instagram_url",
            "value" => "https://www.instagram.com/?hl=en",
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
        Setting::create([
            "key" => "linkedIn_url",
            "value" => "https://www.linkedin.com/test",
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
        Setting::create([
            "key" => "about_us",
            "value" =>
                "Reimagine the Healthcare IT by using our SaaS product. CordeliaKare is a scalable product for all different sizes of healthcare providers to manage the operations in a patient centric way",
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
    }
}
