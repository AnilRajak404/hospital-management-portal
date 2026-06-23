<?php

namespace App\Repositories;

use App\Models\Department;
use App\Models\Doctor;
use App\Models\DoctorDepartment;
use App\Models\HospitalType;
use App\Models\MultiTenant;
use App\Models\OpdPatientDepartment;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserTenant;
use Carbon\Carbon;
use Exception;
use Hash;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Class UserRepository
 *
 * @version January 11, 2020, 11:09 am UTC
 */
class HospitalRepository extends BaseRepository
{
    /**
     * @var array
     */
    protected $fieldSearchable = ["name", "email", "phone"];

    /**
     * Return searchable fields
     *
     * @return array
     */
    public function getFieldsSearchable()
    {
        return $this->fieldSearchable;
    }

    /**
     * Configure the Model
     **/
    public function model()
    {
        return User::class;
    }

    /**
     * @param $input
     * @return bool
     *
     * @throws \Throwable
     */
    public function store($input)
    {
        try {
            DB::beginTransaction();

            $input["password"] = Hash::make($input["password"]);
            $input["status"] = User::ACTIVE;
            $input["first_name"] = $input["hospital_name"];

            $adminRole = Department::whereName("Admin")->first();
            $input["phone"] = preparePhoneNumber($input, "phone");
            $input["department_id"] = $adminRole->id;
            $user = User::create($input);
            $user->sendEmailVerificationNotification();
            $user->assignRole($adminRole);

            $tenant = MultiTenant::create([
                "tenant_username" => $input["username"],
                "hospital_name" => $input["hospital_name"],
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
            $arrayData = [
                "address" => $input["address"],
                "zip" => $input["hospital_zip"],
                "city" => $input["hospital_city"],
                "state" => $input["hospital_state"],
                "country" => $input["hospital_country"],
                "hospital_latitude" => $input["hospital_latitude"],
                "hospital_longitude" => $input["hospital_longitude"],
            ];

            // upload documents

            if (isset($input["documents"]) && sizeof($input["documents"])) {
                // save documents
                foreach ($input["documents"] as $key => $file) {
                    # code...

                    StoreImageandDocument(
                        $user,
                        $file,
                        false,
                        "s3",
                        User::COLLECTION_HOSPITAL_DOCS,
                        null
                    );
                }
            }
            session(["addressInfo" => $arrayData]);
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

            // assign the default plan to the user when they registers.
            $subscriptionPlan = SubscriptionPlan::where(
                "is_default",
                1
            )->first();
            $trialDays = $subscriptionPlan->trial_days;
            $subscription = [
                "user_id" => $user->id,
                "subscription_plan_id" => $subscriptionPlan->id,
                "plan_amount" => $subscriptionPlan->price,
                "plan_frequency" => $subscriptionPlan->frequency,
                "starts_at" => Carbon::now(),
                "ends_at" => Carbon::now()->addDays($trialDays),
                "trial_ends_at" => Carbon::now()->addDays($trialDays),
                "status" => Subscription::ACTIVE,
                "sms_limit" => $subscriptionPlan->sms_limit,
            ];
            Subscription::create($subscription);

            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            throw new UnprocessableEntityHttpException($e->getMessage());
        }

        return true;
    }

    /**
     * @param $input
     * @param $user
     * @return bool
     */
    public function updateHospital($input, $user)
    {
        try {
            DB::beginTransaction();

            $input["phone"] = preparePhoneNumber($input, "phone");
            $input["first_name"] = $input["hospital_name"];

            $user->update(Arr::except($input, ["username"]));
            $userTenant = MultiTenant::find($user->tenant_id);
            $userTenant->hospital_name = $input["hospital_name"];
            $userTenant->save();

            if (isset($input["documents"]) && sizeof($input["documents"])) {
                // save documents
                foreach ($input["documents"] as $key => $file) {
                    # code...

                    StoreImageandDocument(
                        $user,
                        $file,
                        false,
                        "s3",
                        User::COLLECTION_HOSPITAL_DOCS,
                        null
                    );
                }
            }

            $settingInputArray = [
                "enable_email",
                "enable_sms",
                "enable_whatsapp",
            ];

            foreach ($settingInputArray as $value) {
                $Value = isset($input[$value]) ? 1 : 0;
                $settingExists = Setting::dontCache()
                    ->where("key", "=", $value)
                    ->where("tenant_id", "=", $user->tenant_id)
                    ->first();

                if ($settingExists) {
                    $settingExists->update(["value" => $Value]);
                } else {
                    $settings = new Setting();
                    $settings->key = $value;
                    $settings->value = $Value;
                    $settings->tenant_id = $user->tenant_id;
                    $settings->saveQuietly();
                }
            }

            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            throw new UnprocessableEntityHttpException($e->getMessage());
        }
    }

    /**
     * @param $id
     * @return bool
     */
    public function deleteHospital($id)
    {
        try {
            Db::beginTransaction();
            /**
             * @var User $user
             */
            // DB::statement("SET FOREIGN_KEY_CHECKS=0;");
            $user = User::findOrFail($id);
            $tenant = MultiTenant::where("id", $user->tenant_id);

            // delete all the users

            $users = User::whereNotNull("id")
                ->where("tenant_id", $user->tenant_id)
                ->get();

            if ($users) {
                foreach ($users as $user) {
                    # code...
                    $user->clearMediaCollection(
                        User::COLLECTION_PROFILE_PICTURES
                    );
                    $user->delete();
                }
            }

            Doctor::whereNotNull("id")
                ->where("tenant_id", $user->tenant_id)
                ->delete();
            $tenant->delete();
            if ($tenant) {
                $user->clearMediaCollection(User::COLLECTION_PROFILE_PICTURES);
                $user->delete();
            }

            DB::commit();
            //DB::statement("SET FOREIGN_KEY_CHECKS=1;");

            return true;
        } catch (Exception $e) {
            DB::rollBack();
            throw new UnprocessableEntityHttpException($e->getMessage());
        }
    }

    /**
     * @param $id
     * @return Builder[]|null
     */
    public function getUserData($id)
    {
        $data["hospital"] = User::with(["roles", "hospital"])
            ->findOrFail($id)
            ->append(["gender_string", "image_url"]);
        $data["hospitalUser"] = User::with(["roles"])
            ->where("tenant_id", $data["hospital"]->tenant_id)
            ->where("id", "!=", $id)
            ->get();
        $data["statusArr"] = User::STATUS_ARR;
        $userRole = ["Admin", "Super Admin"];
        $data["roles"] = Department::whereNotIn("name", $userRole)
            ->orderBy("name")
            ->pluck("name", "id")
            ->toArray();
        $data["paymentType"] = Transaction::PAYMENT_TYPES;

        return $data;
    }

    public function getSyncList()
    {
        $data["hospitalType"] = HospitalType::select(["name", "id"])
            ->toBase()
            ->pluck("name", "id")
            ->toArray();

        return $data;
    }
}
