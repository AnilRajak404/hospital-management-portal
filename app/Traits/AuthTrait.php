<?php

namespace App\Traits;

use App\Models\MultiTenant;
use App\Models\OtpVerificationModel;
use App\Models\User;
use Image;
use Auth;

use Session;
use File;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;
use DB;

trait AuthTrait
{
    public $successcode = 200;
    public $errorcode = 400;
    public $servererror = 500;

    public function GetTenant()
    {
        $tenant = DB::table("tenants")
            ->where("tenant_username", User::CORDELIAADMIN)
            ->first();

        return $tenant;
    }

    public function ApiTenantUserInfo()
    {
        $user = User::where("tenant_id", $this->GetTenant()->id)
            ->where("is_super_admin_default", 1)
            ->first();

        return $user;
    }

    public function GetTenantUserInfo($tenant_id)
    {
        $tenant = MultiTenant::where("id", $tenant_id)->first();

        $tenant_info = MultiTenant::select(
            "tenants.id as tenant_id",
            "tenant_username",
            "hospital_name",
            \DB::raw(
                'GROUP_CONCAT(CASE WHEN settings.key = "hospital_latitude" THEN settings.value END) as hospital_latitude'
            ),
            \DB::raw(
                'GROUP_CONCAT(CASE WHEN settings.key = "app_logo" THEN settings.value END) as hospital_logo'
            ),
            \DB::raw(
                'GROUP_CONCAT(CASE WHEN settings.key = "hospital_address" THEN settings.value END) as hospital_address'
            ),
            \DB::raw(
                'GROUP_CONCAT(CASE WHEN settings.key = "hospital_longitude" THEN settings.value END) as hospital_longitude'
            ),
            \DB::raw(
                'GROUP_CONCAT(CASE WHEN settings.key = "about_us" THEN settings.value END) as about_us'
            ),
            \DB::raw(
                'GROUP_CONCAT(CASE WHEN settings.key = "hospital_regfee" THEN settings.value END) as hospital_regfee'
            )
        )
            ->join("settings", "settings.tenant_id", "=", "tenants.id")
            ->where("tenants.id", $tenant_id)
            ->first();

        $user = User::withoutGlobalScope(
            new \Stancl\Tenancy\Database\TenantScope()
        )
            ->where("username", $tenant->tenant_username)
            ->first();

        return [$tenant, $user, $tenant_info];
    }

    public function CheckuserExists($input)
    {
        if ($input["login_type"] === User::PATIENT_LOGIN) {
            $user = User::where([
                "department_id" => User::PATIENT_DEPARTMENT,
                "tenant_id" => $this->GetTenant()->id,
                "phone" => "+" . $input["prefix_code"] . $input["phone"],
            ])->first();

            return $user;
        }
        if ($input["login_type"] === "doctor") {
            $user = User::where([
                "department_id" => User::DOCTOR_DEPARTMENT,
                "tenant_id" => $this->GetTenant()->id,
                "phone" => "+" . $input["prefix_code"] . $input["phone"],
            ])->first();

            return $user;
        }
    }

    public function SendotpMobile($phonenumber = null, $department_id)
    {
        try {
            $otp = $this->GenerateOtp();

            // before send next otp null previous otps

            OtpVerificationModel::where([
                "mobile" => $phonenumber,
                "department_id" => $department_id,
            ])->update(["otpverify" => null]);

            $otpsend = $this->SendOtp($otp, $phonenumber);

            if ($otpsend) {
                $exptime = date("Y-m-d H:i:s", time() + 3600);
                // before save new otp set null for previous all otp in this mobile number
                OtpVerificationModel::where("mobile", $phonenumber)->update([
                    "otpverify" => null,
                ]);
                $otp_info = new OtpVerificationModel();

                $otp_info->mobile = $phonenumber;
                $otp_info->exp_time = $exptime;
                $otp_info->send_time = Carbon::now();
                $otp_info->otpverify = $otp;
                $otp_info->department_id = $department_id;
                $otp_info->tenant_id = $this->GetTenant()->id;
                $otp_info->save();

                $length = strlen($phonenumber);
                $obfuscatedMobile =
                    str_repeat("x", $length - 3) . substr($phonenumber, -3);

                if (true) {
                    return [
                        "message" =>
                            "Successfully Otp Send " . $obfuscatedMobile,
                        "code" => $this->successcode,
                        "otp" => $otp,
                        "phone" => $phonenumber,
                    ];
                }
            } else {
                return [
                    "message" => "Whoops Something Wrong",
                    "code" => $this->servererror,
                ];
            }
        } catch (\Exception $e) {
            return [
                "message" => $e->getMessage(),
                "code" => $this->servererror,
            ];
        }
    }

    public function GenerateOtp()
    {
        $otp = mt_rand(10000, 99999);

        return $otp;
    }

    public function SendOtp($otp, $phonenumber)
    {
        if (true) {
            $fields = [
                "sender_id" => "COHMSO",
                "message" => "163332",
                "variables_values" => "Hms" . "|" . $otp,
                "route" => "dlt",
                "numbers" => $phonenumber,
            ];
            $curl = curl_init();

            curl_setopt_array($curl, [
                CURLOPT_URL => "https://www.fast2sms.com/dev/bulkV2",
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_SSL_VERIFYPEER => 0,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "POST",
                CURLOPT_POSTFIELDS => json_encode($fields),
                CURLOPT_HTTPHEADER => [
                    "authorization:" . config("services.fast2-sms.api_key"),
                    "accept: */*",
                    "cache-control: no-cache",
                    "content-type: application/json",
                ],
            ]);

            $response = curl_exec($curl);
            $err = curl_error($curl);

            curl_close($curl);

            if ($err) {
                return false;
            } else {
                return true;
            }
        } else {
            return [
                "success" => true,
                "data" => "Otp Send Succesfully",
            ];
        }
    }

    public function CheckRole($role, $user)
    {
    }
}
