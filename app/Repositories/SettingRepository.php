<?php

namespace App\Repositories;

use App\Models\Setting;
use App\Models\SuperAdminSetting;
use App\Models\User;
use Arr;
use Carbon\Carbon;
use Spatie\MediaLibrary\Exceptions\FileCannotBeAdded\DiskDoesNotExist;
use Spatie\MediaLibrary\Exceptions\FileCannotBeAdded\FileDoesNotExist;
use Spatie\MediaLibrary\Exceptions\FileCannotBeAdded\FileIsTooBig;
use Spatie\MediaLibrary\Exceptions\MediaCannotBeDeleted;

/**
 * Class SettingRepository
 *
 * @version February 19, 2020, 1:45 pm UTC
 */
class SettingRepository extends BaseRepository
{
    /**
     * @var array
     */
    protected $fieldSearchable = ["app_name", "app_logo"];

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
        return Setting::class;
    }

    public function getSyncList()
    {
        return Setting::pluck("value", "key")->toArray();
    }

    public function getSyncListForSuperAdmin()
    {
        return SuperAdminSetting::pluck("value", "key")->toArray();
    }

    /**
     * @param  array  $input
     *
     * @throws DiskDoesNotExist
     * @throws FileDoesNotExist
     * @throws FileIsTooBig
     * @throws MediaCannotBeDeleted
     */
    public function updateSetting($input)
    {
        if (isset($input["app_logo"]) && !empty($input["app_logo"])) {
            /** @var Setting $setting */
            $setting = Setting::where("key", "=", "app_logo")->first();
            $setting->clearMediaCollection(Setting::PATH);
            $setting
                ->addMedia($input["app_logo"])
                ->toMediaCollection(Setting::PATH, config("app.media_disc"));
            $setting = $setting->refresh();
            $setting->update(["value" => $setting->logo_url]);
        }
        if (isset($input["favicon"]) && !empty($input["favicon"])) {
            /** @var Setting $setting */
            $setting = Setting::where("key", "=", "favicon")->first();
            $setting->clearMediaCollection(Setting::PATH);
            $setting
                ->addMedia($input["favicon"])
                ->toMediaCollection(Setting::PATH, config("app.media_disc"));
            $setting = $setting->refresh();
            $setting->update(["value" => $setting->logo_url]);
        }

        $input["hospital_phone"] = preparePhoneNumber($input, "hospital_phone");
        $loggingUserSetting = Setting::where(
            "key",
            "enable_google_recaptcha"
        )->exists();
        if (!$loggingUserSetting) {
            $userSettings = [
                "key" => "enable_google_recaptcha",
                "value" => 0,
                "created_at" => Carbon::now(),
                "updated_at" => Carbon::now(),
                "tenant_id" => getLoggedInUser()->tenant_id,
            ];
            Setting::insert($userSettings);
        } else {
            $input["enable_google_recaptcha"] = !isset(
                $input["enable_google_recaptcha"]
            )
                ? false
                : $input["enable_google_recaptcha"];
        }

        // enable service bill editable

        $loggingenable_bill = Setting::where(
            "key",
            "enable_service_bill_edit"
        )->exists();
        if (!$loggingenable_bill) {
            $enable_bill = [
                "key" => "enable_service_bill_edit",
                "value" => 0,
                "created_at" => Carbon::now(),
                "updated_at" => Carbon::now(),
                "tenant_id" => getLoggedInUser()->tenant_id,
            ];
            Setting::insert($enable_bill);
        } else {
            $input["enable_service_bill_edit"] = !isset(
                $input["enable_service_bill_edit"]
            )
                ? 0
                : $input["enable_service_bill_edit"];
        }

        $loggingUserSetting_razerpay = Setting::where(
            "key",
            "enable_razerpay"
        )->exists();
        if (!$loggingUserSetting_razerpay) {
            $userSettings_razerpay = [
                "key" => "enable_razerpay",
                "value" => 0,
                "created_at" => Carbon::now(),
                "updated_at" => Carbon::now(),
                "tenant_id" => getLoggedInUser()->tenant_id,
            ];
            Setting::insert($userSettings_razerpay);
        } else {
            $input["enable_razerpay"] = !isset($input["enable_razerpay"])
                ? false
                : $input["enable_razerpay"];
        }

        // exists regfee
        $loggingUserRegfee = Setting::where("key", "hospital_regfee")->exists();

        if (!$loggingUserRegfee) {
            $info = [
                "key" => "hospital_regfee",
                "value" => 0,
                "created_at" => Carbon::now(),
                "updated_at" => Carbon::now(),
                "tenant_id" => getLoggedInUser()->tenant_id,
            ];
            Setting::insert($info);
        }

        $loggingUserServicediscount = Setting::where(
            "key",
            "hospital_service_discount"
        )->exists();

        if (!$loggingUserServicediscount) {
            $info = [
                "key" => "hospital_service_discount",
                "value" => 0,
                "created_at" => Carbon::now(),
                "updated_at" => Carbon::now(),
                "tenant_id" => getLoggedInUser()->tenant_id,
            ];
            Setting::insert($info);
        }

        // exists timezone
        $loggingUsertimezone = Setting::where("key", "timezone")->exists();

        if (!$loggingUsertimezone) {
            $info = [
                "key" => "timezone",
                "value" => "Asia/Kolkata",
                "created_at" => Carbon::now(),
                "updated_at" => Carbon::now(),
                "tenant_id" => getLoggedInUser()->tenant_id,
            ];
            Setting::insert($info);
        }

        // exists gstnumber
        $loggingUsergst = Setting::where("key", "hospital_gst")->exists();

        if (!$loggingUsergst) {
            $info = [
                "key" => "hospital_gst",
                "value" => "21AAACA5443N3ZS",
                "created_at" => Carbon::now(),
                "updated_at" => Carbon::now(),
                "tenant_id" => getLoggedInUser()->tenant_id,
            ];
            Setting::insert($info);
        }

        //exists theme color

        $loggingUserTheme = Setting::where(
            "key",
            "hospital_theme_color"
        )->exists();

        // dd($loggingUserTheme);

        if (!$loggingUserTheme) {
            $info = [
                "key" => "hospital_theme_color",
                "value" => "3dc1d3",
                "created_at" => Carbon::now(),
                "updated_at" => Carbon::now(),
                "tenant_id" => getLoggedInUser()->tenant_id,
            ];
            Setting::insert($info);
        }

        //exists theme color

        $loggingUserThemeRgb = Setting::where(
            "key",
            "hospital_theme_rgb"
        )->exists();

        // dd($loggingUserTheme);

        if (!$loggingUserThemeRgb) {
            $info = [
                "key" => "hospital_theme_rgb",
                "value" => "61 194 211",
                "created_at" => Carbon::now(),
                "updated_at" => Carbon::now(),
                "tenant_id" => getLoggedInUser()->tenant_id,
            ];
            Setting::insert($info);
        }

        //dd($input);

        $settingInputArray = Arr::only($input, [
            "app_name",
            "company_name",
            "hospital_email",
            "hospital_phone",
            "hospital_from_day",
            "hospital_from_time",
            "hospital_address",
            "current_currency",
            "facebook_url",
            "twitter_url",
            "instagram_url",
            "linkedIn_url",
            "about_us",
            "enable_google_recaptcha",
            "enable_razerpay",
            "hospital_regfee",
            "hospital_service_discount",
            "hospital_theme_color",
            "hospital_theme_rgb",
            "hospital_gst",
            "timezone",
            "hospital_latitude",
            "hospital_longitude",
            "hospital_zip",
            "hospital_city",
            "hospital_state",
            "hospital_country",
            "enable_service_bill_edit",
        ]);
        foreach ($settingInputArray as $key => $value) {
            $settingExists = Setting::where("key", "=", $key)->first();

            if ($settingExists) {
                $settingExists->update(["value" => $value]);
            } else {
                Setting::create([
                    "key" => $key,
                    "value" => $value,
                ]);
            }
        }

        // update bank account info to user table

        User::find(getLoggedInUser()->id)->update([
            "account_number" => isset($input["account_number"])
                ? $input["account_number"]
                : null,
            "branch_name" => isset($input["branch_name"])
                ? $input["branch_name"]
                : null,
            "bank_name" => isset($input["bank_name"])
                ? $input["bank_name"]
                : null,
            "ifsc_code" => isset($input["ifsc_code"])
                ? $input["ifsc_code"]
                : null,
        ]);
    }

    /**
     * @param  array  $input
     *
     * @throws DiskDoesNotExist
     * @throws FileDoesNotExist
     * @throws FileIsTooBig
     * @throws MediaCannotBeDeleted
     */
    public function updateSuperAdminSetting($input)
    {
        $setting = SuperAdminSetting::where("key", "=", "app_name")->first();
        $settingExpireNotification = SuperAdminSetting::where(
            "key",
            "=",
            "plan_expire_notification"
        )->first();
        $settingCountryCode = SuperAdminSetting::where(
            "key",
            "=",
            "default_country_code"
        )->first();
        $settingExpireNotification->update([
            "value" => $input["plan_expire_notification"],
        ]);
        $setting->update(["value" => $input["app_name"]]);
        $settingCountryCode->update([
            "value" => $input["default_country_code"],
        ]);
        $currencySetting = SuperAdminSetting::where(
            "key",
            "=",
            "super_admin_currency"
        )->first();
        $currencySetting->update([
            "value" => strtolower($input["super_admin_currency"]),
        ]);

        $input["enable_google_recaptcha"] = isset(
            $input["enable_google_recaptcha"]
        )
            ? 1
            : 0;
        $captchaSetting = SuperAdminSetting::where(
            "key",
            "=",
            "enable_google_recaptcha"
        )->first();
        $captchaSetting->update([
            "value" => strtolower($input["enable_google_recaptcha"]),
        ]);

        $captchaKey = SuperAdminSetting::where(
            "key",
            "=",
            "google_captcha_key"
        )->first();
        $captchaKey->update(["value" => $input["google_captcha_key"]]);

        $captchaSecret = SuperAdminSetting::where(
            "key",
            "=",
            "google_captcha_secret"
        )->first();
        $captchaSecret->update(["value" => $input["google_captcha_secret"]]);

        if (isset($input["app_logo"]) && !empty($input["app_logo"])) {
            /** @var SuperAdminSetting $setting */
            $setting = SuperAdminSetting::where(
                "key",
                "=",
                "app_logo"
            )->first();
            $setting->clearMediaCollection(SuperAdminSetting::PATH);
            $setting
                ->addMedia($input["app_logo"])
                ->toMediaCollection(
                    SuperAdminSetting::PATH,
                    config("app.media_disc")
                );
            $setting = $setting->refresh();
            $setting->update(["value" => $setting->logo_url]);
        }
        if (isset($input["favicon"]) && !empty($input["favicon"])) {
            /** @var SuperAdminSetting $setting */
            $setting = SuperAdminSetting::where("key", "=", "favicon")->first();
            $setting->clearMediaCollection(SuperAdminSetting::PATH);
            $setting
                ->addMedia($input["favicon"])
                ->toMediaCollection(
                    SuperAdminSetting::PATH,
                    config("app.media_disc")
                );
            $setting = $setting->refresh();
            $setting->update(["value" => $setting->logo_url]);
        }
    }

    /**
     * @param  array  $input
     */
    public function updateSuperFooterAdminSetting($input)
    {
        $input["phone"] = preparePhoneNumber($input, "phone");
        $inputArray = Arr::only($input, [
            "footer_text",
            "email",
            "phone",
            "address",
            "facebook_url",
            "twitter_url",
            "instagram_url",
            "linkedin_url",
        ]);
        foreach ($inputArray as $key => $value) {
            $setting = SuperAdminSetting::where("key", "=", $key)->first();
            $setting->update(["value" => $value]);
        }

        return $setting;
    }
}
