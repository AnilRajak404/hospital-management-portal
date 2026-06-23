<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\DoctorDepartment;
use App\Models\MultiTenant;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserTenant;
use Carbon\Carbon;
use Exception;
use Hash;
class CreateAdminHospital extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        try {
            DB::beginTransaction();
            $adminRole = Department::whereName("Admin")->first();
            $input = [
                "first_name" => "CordeliaKare",
                "last_name" => "Admin",
                "email" => "hms@cordeliatech.com",
                "password" => Hash::make("zD233@"),
                "phone" => "+919632211381",
                "prefix_code" => "91",
                "is_super_admin_default" => 1,
                "status" => 1,
                "username" => "CordeliaKareAdmin",
                "hospital_name" => "CordeliaKareAdmin",
                "email_verified_at" => Carbon::now(),
                "department_id" => $adminRole->id,
            ];

            $user = User::create($input);

            $user->assignRole($adminRole);

            $tenant = MultiTenant::create([
                "tenant_username" => "CordeliaKareAdmin",
                "hospital_name" => "CordeliakareAdmin",
            ]);

            $user->update([
                "tenant_id" => $tenant->id,
            ]);

            UserTenant::create([
                "tenant_id" => $tenant->id,
                "user_id" => $user->id,
                "last_login_at" => Carbon::now(),
            ]);

            $doctorDep = new DoctorDepartment();
            $doctorDep->tenant_id = $tenant->id;
            $doctorDep->title = "Doctor";
            $doctorDep->saveQuietly();

            /*
            $subscription = [
                'user_id'    => $user->id,
                'start_date' => Carbon::now(),
                'end_date'   => Carbon::now()->addDays(6),
                'status'     => 1,
            ];
            Subscription::create($subscription);
            */

            // creating settings and assigning the modules to the created user.
            session(["tenant_id" => $tenant->id]);

            Artisan::call("db:seed", [
                "--class" => "SettingsTableSeeder",
                "--force" => true,
            ]);
            Artisan::call("db:seed", [
                "--class" => "BloodBankSeeder",
                "--force" => true,
            ]);
            Artisan::call("db:seed", [
                "--class" => "AddSocialSettingTableSeeder",
                "--force" => true,
            ]);
            Artisan::call("db:seed", [
                "--class" => "DefaultModuleSeeder",
                "--force" => true,
            ]);
            Artisan::call("db:seed", [
                "--class" => "FrontSettingHomeTableSeeder",
                "--force" => true,
            ]);
            Artisan::call("db:seed", [
                "--class" => "FrontSettingTableSeeder",
                "--force" => true,
            ]);
            Artisan::call("db:seed", [
                "--class" => "AddAppointmentFrontSettingTableSeeder",
                "--force" => true,
            ]);
            Artisan::call("db:seed", [
                "--class" => "AddHomePageBoxContentSeeder",
                "--force" => true,
            ]);
            Artisan::call("db:seed", [
                "--class" => "AddDoctorFrontSettingTableSeeder",
                "--force" => true,
            ]);
            Artisan::call("db:seed", [
                "--class" => "FrontServiceSeeder",
                "--force" => true,
            ]);
            Artisan::call("db:seed", [
                "--class" => "GoogleRecaptchaSettingSeeder",
                "--force" => true,
            ]);

            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            \Log::error($e->getMessage());
        }
    }
}
