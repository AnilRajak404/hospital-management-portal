<?php

namespace App\Jobs;

use App\Imports\PatientImport;
use App\Mail\ExceptionEmail;
use App\Mail\PatientWelcomeMail;
use App\Models\Address;
use App\Models\Department;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Carbon\Carbon;
use Hash;
use Mail;
use PDF;
use App\Traits\ExcelUploadTrait;
use App\Traits\Fast2SmsTrait;
use Illuminate\Bus\Batchable;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;
class PatientImportJob implements ShouldQueue
{
    use Dispatchable,
        Batchable,
        InteractsWithQueue,
        Queueable,
        SerializesModels;
    use Fast2SmsTrait;
    public $tries = null;
    /**
     * Create a new job instance.
     *
     * @return void
     */
    public $tenant_id;
    public $file;
    public $filename;
    public $hospitalemail;

    public $is_superadmin;
    public $data;
    public $header;

    public function __construct(
        $tenant_id = null,
        $filename = null,
        $hospitalemail = null,
        $is_superadmin,
        $data = null,
        $header = null
    ) {
        $this->tenant_id = $tenant_id;
        $this->file = storage_path("tmp/uploads/excel_files/" . $filename);
        $this->filename = $filename;
        $this->hospitalemail = $hospitalemail;
        $this->is_superadmin = $is_superadmin;
        $this->data = $data;
        $this->header = $header;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        \Log::channel("import")->info(
            "enter Patient Import new" . Carbon::now()->toDateTimeString()
        );

        try {
            foreach ($this->data as $key => $value) {
                // check This Department Already Exists
                $input = array_combine($this->header, $value);

                if ($input["phone"] != null) {
                    $exists = User::where(
                        "department_id",
                        User::PATIENT_DEPARTMENT
                    )
                        ->where("tenant_id", $this->tenant_id)
                        ->where("excel_no", $input["no"])
                        ->first();

                    if (!$exists) {
                        $password = Generatepassword(5);

                        $phone_Number = $input["phone"];
                        $input["phone"] = preparePhoneNumber($input, "phone");
                        $input["emergencycontact"] = preparePhoneNumber(
                            $input,
                            "emergencycontact"
                        );
                        $input["department_id"] = Department::whereName(
                            "Patient"
                        )->first()->id;

                        $input["dob"] = !empty($input["dob"])
                            ? $input["dob"]
                            : null;

                        $input["password"] = Hash::make($password);
                        $input["excel_no"] = $input["no"];

                        $input["tenant_id"] = $this->tenant_id;
                        $input["status"] = 1;

                        if ($input["dob"]) {
                            $originalDate = Carbon::createFromFormat(
                                "d-m-Y",
                                $input["dob"]
                            );

                            // Format the date as 'Y-m-d'
                            $formattedDate = $originalDate->format("Y-m-d");

                            $input["dob"] = $formattedDate;
                        }

                        if ($input["gender"]) {
                            if ($input["gender"] == "Male") {
                                $input["gender"] = 0;
                            } elseif ($input["gender"] == "Female") {
                                $input["gender"] = 1;
                            } else {
                                $input["gender"] = 2;
                            }
                        }

                        $user = User::create($input);
                        // if ($input["email"] != null) {
                        //     $user->sendEmailVerificationNotification();
                        // }

                        // save as patient

                        $patient_data = [
                            "user_id" => $user->id,
                            "patient_unique_id" => Patient::generateUniquePatientNumber(),
                            "father_name" => $input["father_name"],

                            "tenant_id" => $this->tenant_id,
                        ];

                        $patient = Patient::create($patient_data);

                        $ownerId = $patient->id;
                        $ownerType = Patient::class;

                        // if (
                        //     !empty(
                        //         ($address = Address::prepareAddressArray(
                        //             $input
                        //         ))
                        //     )
                        // ) {
                        //     Address::create(
                        //         array_merge($address, [
                        //             "owner_id" => $ownerId,
                        //             "owner_type" => $ownerType,
                        //             "state" => $input["state"],
                        //             "country" => $input["country"],
                        //             "tenant_id" => $this->tenant_id,
                        //         ])
                        //     );
                        // }

                        $user->update([
                            "owner_id" => $ownerId,
                            "owner_type" => $ownerType,
                            "email_verified_at" => Carbon::now(),
                        ]);
                        $user->assignRole($input["department_id"]);
                        $pdf = Pdf::loadView("patients.includes.idcard", [
                            "logo" => parse_url(getLogoUrl(), PHP_URL_PATH),
                            "hoslogo" => parse_url(
                                getSuperAdminAppLogoUrl(),
                                PHP_URL_PATH
                            ),
                            "user" => $user,
                            "image" => parse_url(
                                $user->image_pdf_url,
                                PHP_URL_PATH
                            ),
                        ]);

                        $fileName =
                            "HMS" . $user->patient->patient_unique_id . ".pdf";

                        $url = storeS3Storage(
                            $user,
                            $pdf,
                            true,
                            "s3",
                            User::COLLECTION_PATIENTID,
                            $fileName,
                            true
                        );

                        if (
                            $input["email"] != null &&
                            CheckOptionsExists("email", $user->tenant_id)
                        ) {
                            $mail_data = [
                                "name" =>
                                    $input["first_name"] .
                                    " " .
                                    $input["last_name"],
                                "email" => $user->email,
                                "password" => $password,
                            ];
                            Mail::to($user->email)->send(
                                new PatientWelcomeMail(
                                    "emails.patient-welcome-mail-import",
                                    "Welcome Mail ",
                                    $mail_data,
                                    $user,
                                    false,
                                    $url,
                                    $this->is_superadmin
                                )
                            );
                        }

                        $send = $this->SendSms(
                            [
                                "name" =>
                                    $user->first_name . " " . $user->last_name,
                                "patientid" =>
                                    $user->patient->patient_unique_id,
                            ],
                            $phone_Number,
                            "registration",
                            $user->tenant_id
                        );

                        $hospitalSettingValue = getSettingApiValue(
                            $this->tenant_id
                        );

                        $wp = $this->WhatsappMessage(
                            [
                                "name" =>
                                    $user->first_name . " " . $user->last_name,
                                "patientid" =>
                                    $user->patient->patient_unique_id,
                                "email" => $user->email ? $user->email : "N/A",
                                "link" => $url,
                                "login_link" => route("login"),
                                "hospital_name" => isset(
                                    $hospitalSettingValue["company_name"][
                                        "value"
                                    ]
                                )
                                    ? $hospitalSettingValue["company_name"][
                                        "value"
                                    ]
                                    : "",
                                "address" => isset(
                                    $hospitalSettingValue["hospital_address"][
                                        "value"
                                    ]
                                )
                                    ? $hospitalSettingValue["hospital_address"][
                                        "value"
                                    ]
                                    : "",
                                "hospital_phone" => isset(
                                    $hospitalSettingValue["hospital_phone"][
                                        "value"
                                    ]
                                )
                                    ? $hospitalSettingValue["hospital_phone"][
                                        "value"
                                    ]
                                    : "",
                            ],
                            $phone_Number,
                            $user->tenant_id
                        );

                        // insert data
                    }
                }
            }
        } catch (\Exception $e) {
            \Log::channel("import")->error(
                "Error importing Patient Excel data: " . $e
            );
        }
    }

    public function failed(Throwable $exception)
    {
        // Send user notification of failure, etc...
        $errorMessage = $exception->getMessage();

        // Log or handle the error message as needed

        \Log::channel("import")->error("Job failed: " . $errorMessage);
    }
}
