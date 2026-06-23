<?php

namespace Database\Seeders;

use App\Models\FrontSetting;
use Illuminate\Database\Seeder;

class AddDoctorFrontSettingTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $userTenantId = session("tenant_id", null);
        $imageUrl = "web_front/images/healthcare-doctor/doctor-1.png";
        FrontSetting::create([
            "key" => "home_page_certified_doctor_image",
            "value" => $imageUrl,
            "type" => FrontSetting::HOME_PAGE,
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
        FrontSetting::create([
            "key" => "home_page_certified_doctor_text",
            "value" => "Quality Healthcare",
            "type" => FrontSetting::HOME_PAGE,
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
        FrontSetting::create([
            "key" => "home_page_certified_doctor_title",
            "value" => "Have Certified and High Quality Doctor For You",
            "type" => FrontSetting::HOME_PAGE,
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
        FrontSetting::create([
            "key" => "home_page_certified_doctor_description",
            "value" => 'We maintain a personalized environment while offering prompt, excellent care from the best
doctors. Reasonably priced patient care is provided by our hospital.',
            "type" => FrontSetting::HOME_PAGE,
            "tenant_id" => $userTenantId != null ? $userTenantId : null,
        ]);
    }
}
