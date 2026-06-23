<?php

namespace App\Jobs;

use App\Imports\PatientImport;
use App\Mail\DoctorWelcomeMail;
use App\Mail\ExceptionEmail;
use App\Mail\PatientWelcomeMail;
use App\Models\Address;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\DoctorDepartment;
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

class DoctorImportJob implements ShouldQueue
{
    use Dispatchable,
        Batchable,
        InteractsWithQueue,
        Queueable,
        SerializesModels;
    use Fast2SmsTrait;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public $tenant_id;
    public $file;
    public $filename;
    public $hospitallogo;

    public $is_superadmin;
    public $data;
    public $header;
    public function __construct(
        $tenant_id = null,
        $filename = null,
        $hospitallogo = null,
        $is_superadmin,
        $data = null,
        $header = null
    ) {
        $this->tenant_id = $tenant_id;
        $this->file = storage_path("tmp/uploads/excel_files/" . $filename);
        $this->filename = $filename;
        $this->hospitallogo = $hospitallogo;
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
            "enter Doctor Import new" . Carbon::now()->toDateTimeString()
        );

        try {
            foreach ($this->data as $key => $value) {
                // check This Department Already Exists
                $input = array_combine($this->header, $value);
                $lowercaseSearchString = strtolower($input["department"]);
                $existsDepartment = DoctorDepartment::whereRaw(
                    "LOWER(title) = ?",
                    [$lowercaseSearchString]
                )
                    ->where("tenant_id", $this->tenant_id)
                    ->first();

                if ($input["email"] != null) {
                    $exists = User::where(
                        "department_id",
                        User::DOCTOR_DEPARTMENT
                    )
                        ->where("tenant_id", $this->tenant_id)
                        ->where("email", $input["email"])
                        ->first();
                } else {
                    $exists = false;
                }

                if (!$exists && $existsDepartment) {
                    $password = $input["password"];

                    $phone_Number = $input["phone"];
                    $input["phone"] = preparePhoneNumber($input, "phone");

                    $input["department_id"] = User::DOCTOR_DEPARTMENT;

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
                    // if ($input["email"] != null) {
                    //     $user->sendEmailVerificationNotification();
                    // }

                    // save as patient
                    // check department data

                    $doctor_data = [
                        "user_id" => $user->id,
                        "doctor_department_id" => $existsDepartment->id,
                        "tenant_id" => $this->tenant_id,
                        "specialist" => "N/A",
                    ];

                    $patient = Doctor::create($doctor_data);

                    $ownerId = $patient->id;
                    $ownerType = Doctor::class;

                    $user->update([
                        "owner_id" => $ownerId,
                        "owner_type" => $ownerType,
                        "email_verified_at" => Carbon::now(),
                    ]);
                    $user->assignRole($input["department_id"]);

                    $mail_data = [
                        "name" =>
                            $input["first_name"] . " " . $input["last_name"],
                        "email" => $user->email,
                        "password" => $password,
                    ];
                    if (
                        $input["email"] != null &&
                        CheckOptionsExists("email", $user->tenant_id)
                    ) {
                        Mail::to($user->email)->send(
                            new DoctorWelcomeMail(
                                "emails.doctor-welcome-mail-import",
                                "Welcome Mail",
                                $mail_data,
                                $user,
                                $this->is_superadmin,
                                $this->hospitallogo
                            )
                        );
                    }

                    // insert data
                }
            }
        } catch (\Exception $e) {
            \Log::channel("import")->error(
                "Error importing Doctor Excel data: " . $e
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
