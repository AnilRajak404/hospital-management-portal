<?php

namespace Database\Seeders;

use App\Models\FrontSetting;
use Illuminate\Database\Seeder;

/**
 * Class FrontSettingTableSeeder
 */
class FrontSettingTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $userTenantId = session("tenant_id", null);
        $imageUrl = "assets/img/default_image.jpg";
        FrontSetting::create([
            "key" => "about_us_title",
            "value" => "About For HMS",
            "type" => FrontSetting::ABOUT_US,
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
        FrontSetting::create([
            "key" => "about_us_description",
            "value" => 'Hospitals Management is one of the foremost Healthcare B2B portal that caters to every need of
industry suppliers, experts, and manufacturers. Our heterogeneous management systems, such as
software for appointment scheduling, telemedicine, diagnosis, electronic health records, and billing,
are used by hospital are used by hospitals.',
            "type" => FrontSetting::ABOUT_US,
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
        FrontSetting::create([
            "key" => "about_us_mission",
            "value" =>
                "We are providing advanced emergency services. We have well-equipped emergency and trauma center with facilities.",
            "type" => FrontSetting::ABOUT_US,
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
        FrontSetting::create([
            "key" => "about_us_image",
            "value" => $imageUrl,
            "type" => FrontSetting::ABOUT_US,
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
    }
}
