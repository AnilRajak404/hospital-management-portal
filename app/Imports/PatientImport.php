<?php

namespace App\Imports;

use App\Mail\ExceptionEmail;
use App\Mail\PatientWelcomeMail;
use App\Models\Address;
use App\Models\Department;
use App\Models\Patient;
use App\Models\User;
use App\Traits\ExcelUploadTrait;
use App\Traits\Fast2SmsTrait;
use Hash;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Imports\HeadingRowFormatter;
use Mail;
use PDF;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Illuminate\Contracts\Queue\ShouldQueue;
HeadingRowFormatter::default("none");

class PatientImport implements
    ToCollection,
    WithHeadingRow,
    WithChunkReading,
    ShouldQueue
{
    use ExcelUploadTrait, Fast2SmsTrait;
    public $tries = null;
    /**
     * @param Collection $collection
     */
    public $count;
    public $filename;
    public $tenant_id;

    public $hospitalemail;
    public $is_superadmin;
    public function __construct(
        $filename,
        $tenant_id,
        $hospitalemail = null,
        $is_superadmin
    ) {
        $this->filename = $filename;
        $this->tenant_id = $tenant_id;
        $this->hospitalemail = $hospitalemail;
        $this->is_superadmin = $is_superadmin;
    }
    public function collection(Collection $rows)
    {
        $existsemails = [];
        if ($rows->count()) {
            foreach ($rows as $key => $input) {
                // check patients exis in this email
                $input = $input->toArray();

                ++$this->count;
                if ($input["phone"] != null) {
                    if ($input["email"] != null) {
                        $exists = User::where(
                            "department_id",
                            User::PATIENT_DEPARTMENT
                        )
                            ->where("tenant_id", $this->tenant_id)
                            ->where("email", $input["email"])
                            ->first();
                    } else {
                        $exists = false;
                    }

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
                        if ($input["email"] != null) {
                            $user->sendEmailVerificationNotification();
                        }

                        // save as patient

                        $patient_data = [
                            "user_id" => $user->id,
                            "patient_unique_id" => Patient::generateUniquePatientNumber(),
                            "father_name" => $input["father_name"],
                            "registration_type" => $input["registration_type"],
                            "aadhar_number" => isset($input["aadhar_number"])
                                ? $input["aadhar_number"]
                                : null,
                            "pan_number" => isset($input["pan_number"])
                                ? $input["pan_number"]
                                : null,
                            "passport_number" => isset(
                                $input["passport_number"]
                            )
                                ? $input["passport_number"]
                                : null,
                            "emergencycontact" => $input["emergencycontact"],
                            "emergency_prefix_code" =>
                                $input["emergency_prefix_code"],
                            "emergencycontact_relation" =>
                                $input["emergencycontact_relation"],
                            "referrel" => $input["referrel"],
                            "relation_id" => isset($input["relation_id"])
                                ? $input["relation_id"]
                                : null,
                            "relation" => isset($input["relation"])
                                ? $input["relation"]
                                : null,
                            "tenant_id" => $this->tenant_id,
                        ];

                        $patient = Patient::create($patient_data);

                        $ownerId = $patient->id;
                        $ownerType = Patient::class;

                        if (
                            !empty(
                                ($address = Address::prepareAddressArray(
                                    $input
                                ))
                            )
                        ) {
                            Address::create(
                                array_merge($address, [
                                    "owner_id" => $ownerId,
                                    "owner_type" => $ownerType,
                                    "state" => $input["state"],
                                    "country" => $input["country"],
                                    "tenant_id" => $this->tenant_id,
                                ])
                            );
                        }

                        $user->update([
                            "owner_id" => $ownerId,
                            "owner_type" => $ownerType,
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

                        $mail_data = [
                            "name" =>
                                $input["first_name"] .
                                " " .
                                $input["last_name"],
                            "email" => $user->email,
                            "password" => $password,
                        ];
                        if ($input["email"] != null) {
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
                            $phone_Number
                        );

                        $hospitalSettingValue = getSettingValue();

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
                            $phone_Number
                        );

                        // insert data
                    } else {
                        $existsemails[] = $input["email"];
                    }
                }
            }

            $this->cleanExcel($this->filename);
        }

        if (sizeof($existsemails) > 0) {
            \Log::channel("import")->error(
                "Yes dubplicte emails: " . implode(", ", $existsemails)
            );

            if ($this->hospitalemail) {
                Mail::to($this->hospitalemail)->send(
                    new ExceptionEmail(
                        "emails.exception-mail",
                        "Patient Import Exception Email",
                        $existsemails,
                        $this->is_superadmin
                    )
                );
            }
        }

        \Log::channel("import")->error(
            "Upload patients count: " . $this->count
        );
    }
    public function getcount()
    {
        return $this->count;
    }
    public function chunkSize(): int
    {
        return 1000;
    }
}
