<?php

namespace App\Repositories;

use App\Http\Controllers\PaymentRazerpayController;
use App\Mail\PatientOpdMail;
use App\Models\Appointment;
use App\Models\Bill;
use App\Models\Doctor;
use App\Models\Notification;
use App\Models\OpdPatientDepartment;
use App\Models\Patient;
use App\Models\PatientCase;
use App\Models\PaymentHistory;
use App\Models\Schedule;
use App\Models\ScheduleDay;
use App\Models\Setting;
use App\Traits\Fast2SmsTrait;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use DB;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Mail;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Class OpdPatientDepartmentRepository
 *
 * @version September 8, 2020, 6:42 am UTC
 */
class OpdPatientDepartmentRepository extends BaseRepository
{
    use Fast2SmsTrait;
    /**
     * @var array
     */
    protected $fieldSearchable = [
        "patient_id",
        "ipd_number",
        "height",
        "weight",
        "bp",
        "symptoms",
        "notes",
        "admission_date",
        "case_id",
        "is_old_patient",
        "doctor_id",
        "standard_charge",
        "payment_mode",
    ];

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
        return OpdPatientDepartment::class;
    }

    /**
     * @return mixed
     */
    public function getAssociatedData()
    {
        $data["patients"] = Patient::with("patientUser")
            ->get()
            ->where("patientUser.status", "=", 1)
            ->pluck("patientUser.full_name", "id")
            ->sort();
        // schedule added doctor lists
        [
            $date,
            $time,
            $currentMonth,
            $currentYear,
            $currentDay,
        ] = getcurrentDateTime();
        $doctor_ids = Schedule::pluck("doctor_id")->toArray();

        //dd($time);

        $today_available_doctors = ScheduleDay::whereIn(
            "doctor_id",
            $doctor_ids
        )
            ->where("available_on", $currentDay)
            ->where("type", 2)
            ->where("is_available", 1)
            ->where("token_handle", "!=", 0)
            ->where("available_to", ">=", $time)
            ->where("available_from", "<=", $time)
            ->pluck("doctor_id")
            ->toArray();

        $data["doctors"] = Doctor::with("doctorUser")
            ->whereIn("id", $today_available_doctors)
            ->get()
            ->where("doctorUser.status", "=", 1)
            ->pluck("doctorUser.full_name", "id")
            ->sort();

        $data["opdNumber"] = $this->model->generateUniqueOpdNumber();
        //$data["paymentMode"] = $this->model::PAYMENT_MODES;

        return $data;
    }

    public function getPatientSyncData()
    {
        $patient = Patient::with("patientUser")
            ->select([
                "patients.id as id",
                DB::raw(
                    "CONCAT(
                patients.patient_unique_id, 
                COALESCE(CONCAT('-', users.email), ''),
                '-', 
                 COALESCE(CONCAT('-', users.phone), ''), 
                '-', 
                users.first_name, 
                '', 
                users.last_name
            ) as text"
                ),
            ])
            ->join("users", "users.id", "=", "patients.user_id")
            ->where("users.status", 1)
            ->where("patients.pre_book", 0)
            ->pluck("text", "id")
            ->sort();

        return $patient;
    }

    /**
     * @param  int  $patientId
     * @return Collection
     */
    public function getPatientCases($patientId)
    {
        return PatientCase::where("patient_id", $patientId)
            ->where("status", 1)
            ->pluck("case_id", "id");
    }

    /**
     * @return Collection
     */
    public function getDoctorsData()
    {
        return Doctor::with("doctorUser")
            ->get()
            ->where("doctorUser.status", "=", 1)
            ->pluck("doctorUser.full_name", "id");
    }

    /**
     * @return array
     */
    public function getDoctorsList()
    {
        $result = Doctor::with("user")
            ->get()
            ->where("user.status", "=", 1)
            ->pluck("user.full_name", "id")
            ->toArray();

        $doctors = [];
        foreach ($result as $key => $item) {
            $doctors[] = [
                "key" => $key,
                "value" => $item,
            ];
        }

        return $doctors;
    }

    /**
     * @param  array  $input
     * @return bool
     */
    public function store($input)
    {
        try {
            DB::beginTransaction();
            $input["is_old_patient"] = isset($input["is_old_patient"])
                ? true
                : false;

            // token generation
            [
                $date,
                $time,
                $currentMonth,
                $currentYear,
                $currentDay,
            ] = getcurrentDateTime();
            if (isset($input["appointment_id"])) {
                $carbonDate = Carbon::parse($input["appointment_date"]);
                $input["opd_date"] = $carbonDate->format("Y-m-d");
            } else {
                $input["opd_date"] = $date;
            }

            //dd($input);

            $schedule = Schedule::where(
                "doctor_id",
                $input["doctor_id"]
            )->first();

            $schedule_current_day = $schedule->scheduleDays
                ->where("available_on", $currentDay)
                ->where("schedule_id", $schedule->id)
                ->where("type", 2)
                ->first();

            $last_record = OpdPatientDepartment::where(
                "opd_date",
                $input["opd_date"]
            )
                ->where("doctor_id", $input["doctor_id"])

                ->latest() // Order by the created_at column in descending order
                ->first();

            //dd($last_record);

            // dd($schedule_current_day);

            if ($schedule_current_day->token_handle == 0) {
                return [
                    false,
                    "This Doctor Available Today But Not Handle Any Tokens",
                    0,
                ];
            }

            if ($last_record) {
                // dd($last_record);
                if (
                    $last_record->token_number ==
                    $schedule_current_day->token_handle
                ) {
                    return [false, "No Tokens Available", 0];
                }
                $input["token_number"] = $last_record->token_number + 1;
            } else {
                $input["token_number"] = 1;
            }

            //dd($schedule_current_day);

            $input["opd_status"] = 1;

            $input["payment_status"] = $input["payment_mode"] == 1 ? 1 : 0;

            $patientOpd = OpdPatientDepartment::create($input);

            $patient_info = Patient::find($input["patient_id"]);

            $doctor = Doctor::find($input["doctor_id"]);

            $ownerId = $patientOpd->id;
            $ownerType = OpdPatientDepartment::class;
            $invoice_number = PaymentHistory::generateUniqueInvoiceNumber();
            if (isset($input["standard_charge"])) {
                $payment_data = [
                    "owner_id" => $ownerId,
                    "invoice_number" => $invoice_number,
                    "owner_type" => $ownerType,
                    "payment_type" => PaymentHistory::PAYMENT_TYPE[2],
                    "payment_method" =>
                        PaymentHistory::PAYMENT_METHOD[
                            (int) $input["payment_mode"]
                        ],

                    "pay_amount" => $input["standard_charge"],
                    "razorpay_order_id" => session()->has("razerpay_history")
                        ? session()->get("razerpay_history")[
                            "razorpay_order_id"
                        ]
                        : null,
                    "razorpay_payment_id" => session()->has("razerpay_history")
                        ? session()->get("razerpay_history")[
                            "razorpay_payment_id"
                        ]
                        : null,
                    "currency" => "INR",
                    "payment_status" => $input["payment_status"]
                        ? "paid"
                        : "pending",
                    "payment_date" => date("Y-m-d"),
                    "patient_id" => $input["patient_id"],
                    "payment_status" => "paid",
                ];

                $paymenthistory = PaymentHistory::create($payment_data);

                // if payment made razerpay split the payment
                if (config("app.env") != "local") {
                    if (
                        session()->has("razerpay_history") &&
                        $input["payment_mode"] == 2
                    ) {
                        $patientOpd->update(["payment_status" => 1]);
                        $razerpayrepo = new PaymentRazerpayController();

                        $razerpayPaymentid = session()->has("razerpay_history")
                            ? session()->get("razerpay_history")[
                                "razorpay_payment_id"
                            ]
                            : null;

                        $razerpayAccountid = getHospitalRazerpayId();
                        $Percentage = getHospitalPercentage();

                        $input["pay_amount"] = $input["standard_charge"];

                        if ($razerpayPaymentid) {
                            $routepay = $razerpayrepo->RoutePayment(
                                $input,
                                $razerpayPaymentid,
                                $razerpayAccountid,
                                $Percentage,
                                $paymenthistory
                            );
                        } else {
                            DB::rollBack();
                            throw new \Exception(
                                "Whoops !! Somethign Went Wrong Gateway Information"
                            );
                        }

                        // for razerpay method
                    }
                }

                $invoicepdf = Pdf::loadView(
                    "patients.includes.patientopdinvoice",
                    [
                        "logo" => parse_url(getLogoUrl(), PHP_URL_PATH),
                        "hoslogo" => parse_url(
                            getSuperAdminAppLogoUrl(),
                            PHP_URL_PATH
                        ),
                        "user" => $patient_info->patientUser,
                        "patientOpd" => $patientOpd,
                        "image" => parse_url(
                            $patient_info->patientUser->image_pdf_url,
                            PHP_URL_PATH
                        ),
                    ]
                );
                $fileName = "HMS" . $invoice_number . ".pdf";
                $billRepo = app(BillRepository::class);
                $billRepo->sendBillWhatsapp(
                    $patient_info->patientUser,
                    $fileName,
                    $invoicepdf,
                    $paymenthistory,
                    "Patient OPD Registration"
                );
            }

            if (true) {
                // send confirmation onl cash payment
                $sendInvoice = isset($input["standard_charge"]) ? true : false;
                $this->SendOpdConfirmation(
                    $patient_info,
                    $doctor,
                    $sendInvoice,
                    $patientOpd,
                    $input["appointment_date"],
                    $invoice_number
                );
            }

            if (isset($input["appointment_id"])) {
                // make this appointment comfirmed

                Appointment::where("id", $input["appointment_id"])->update([
                    "payment_status" => 1,
                    "is_completed" => 4,
                ]);
            }

            DB::commit();
            session()->forget("razerpay_history");
        } catch (Exception $e) {
            //dd($e);
            throw new Exception($e->getMessage());
        } finally {
            session()->forget("razerpay_history");
        }

        return [true, "ok", $ownerId];
    }

    public function SendOpdConfirmation(
        $patient_info,
        $doctor,
        $sendInvoice,
        $patientOpd,
        $appointment,
        $invoice_number
    ) {
        try {
            $mail_data = [
                "name" =>
                    $patient_info->patientUser->first_name .
                    " " .
                    $patient_info->patientUser->last_name,
                "email" => $patient_info->patientUser->email,
                "appointment" => $appointment,
                "doctor" =>
                    $doctor->doctorUser->first_name .
                    " " .
                    $doctor->doctorUser->last_name,
                "opdnumber" => $patientOpd->opd_number,
                "tokennumber" => $patientOpd->token_number,
            ];

            if (
                $patient_info->patientUser->email &&
                CheckOptionsExists("email")
            ) {
                Mail::to($patient_info->patientUser->email)->send(
                    new PatientOpdMail(
                        "emails.patient-opd-mail",
                        "OPD Confirmation",
                        $mail_data,
                        $patient_info->patientUser,
                        $sendInvoice,
                        $patientOpd
                    )
                );
            }

            //send sms fast2
            $hospitalSettingValue = getSettingValue();
            if ($sendInvoice) {
                $send = $this->SendSms(
                    [
                        "invoice" => $invoice_number,
                        "hospitalname" => isset(
                            $hospitalSettingValue["company_name"]["value"]
                        )
                            ? $hospitalSettingValue["company_name"]["value"]
                            : "Hms",
                    ],
                    str_replace(
                        "+" . $patient_info->patientUser->prefix_code,
                        "",
                        $patient_info->patientUser->phone
                    ),
                    "opd"
                );
            }

            $wp = $this->WhatsappMessageOPD(
                [
                    "name" =>
                        $patient_info->patientUser->first_name .
                        " " .
                        $patient_info->patientUser->last_name,
                    "patientid" => $patient_info->patient_unique_id,
                    "email" => $patient_info->patientUser->email,
                    "doctor" =>
                        $doctor->doctorUser->first_name .
                        " " .
                        $doctor->doctorUser->last_name,

                    "login_link" => route("login"),
                    "patientOpd" => $patientOpd,
                    "time" => \Carbon\Carbon::parse(
                        $patientOpd->appointment_date
                    )->format("h:i A"),
                    "date" => \Carbon\Carbon::parse(
                        $patientOpd->appointment_date
                    )->translatedFormat("jS M, Y"),
                    "hospital_name" => isset(
                        $hospitalSettingValue["company_name"]["value"]
                    )
                        ? $hospitalSettingValue["company_name"]["value"]
                        : "",
                    "address" => isset(
                        $hospitalSettingValue["hospital_address"]["value"]
                    )
                        ? $hospitalSettingValue["hospital_address"]["value"]
                        : "",
                    "hospital_phone" => isset(
                        $hospitalSettingValue["hospital_phone"]["value"]
                    )
                        ? $hospitalSettingValue["hospital_phone"]["value"]
                        : "",
                    "hospital_email" => isset(
                        $hospitalSettingValue["hospital_email"]["value"]
                    )
                        ? $hospitalSettingValue["hospital_email"]["value"]
                        : "",
                ],
                str_replace(
                    "+" . $patient_info->patientUser->prefix_code,
                    "",
                    $patient_info->patientUser->phone
                )
            );

            return true;
        } catch (\Exception $e) {
            throw new Exception($e->getMessage());
        }
    }

    /**
     * @param  array  $input
     * @param  OpdPatientDepartment  $opdPatientDepartment
     * @return bool
     */
    public function updateOpdPatientDepartment($input, $opdPatientDepartment)
    {
        try {
            $input["is_old_patient"] = isset($input["is_old_patient"])
                ? true
                : false;
            $opdPatientDepartment->update($input);
        } catch (Exception $e) {
            throw new UnprocessableEntityHttpException($e->getMessage());
        }

        return true;
    }

    /**
     * @param  array  $input
     */
    public function createNotification($input)
    {
        try {
            $patient = Patient::with("patientUser")
                ->where("id", $input["patient_id"])
                ->first();
            $doctor = Doctor::with("doctorUser")
                ->where("id", $input["doctor_id"])
                ->first()->user->fullname;

            if (isset($input["revisit"])) {
                $title =
                    $patient->patientUser->full_name .
                    " you are visited doctor " .
                    $doctor .
                    ".";
            } else {
                $title =
                    $patient->patientUser->full_name .
                    " your OPD record has been created.";
            }
            addNotification([
                Notification::NOTIFICATION_TYPE["OPD Patient"],
                $patient->user_id,
                Notification::NOTIFICATION_FOR[Notification::PATIENT],
                $title,
            ]);
        } catch (Exception $e) {
            throw new UnprocessableEntityHttpException($e->getMessage());
        }
    }
}
