<?php

namespace App\Repositories;

use App\Http\Controllers\PaymentRazerpayController;
use App\Mail\AppointmentReminderMail;
use App\Mail\NotifyMailHospitalAdminForBookingAppointment;
use App\Mail\PatientOpdMail;
use App\Models\Appointment;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\DoctorDepartment;
use App\Models\Notification;
use App\Models\OpdPatientDepartment;
use App\Models\Patient;
use App\Models\PaymentHistory;
use App\Models\Prescription;
use App\Models\Receptionist;
use App\Models\User;
use App\Traits\Fast2SmsTrait;
use Arr;
use Carbon\Carbon;
use DB;
use Exception;
use Hash;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Throwable;
use Twilio\Exceptions\ConfigurationException;
use Twilio\Rest\Client;

/**
 * Class appointmentRepository
 *
 * @version February 13, 2020, 5:52 am UTC
 */
class AppointmentRepository extends BaseRepository
{
    use Fast2SmsTrait;
    /**
     * @var array
     */
    protected $fieldSearchable = [
        "patient_id",
        "doctor_id",
        "department_id",
        "opd_date",
        "fee",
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
        return Appointment::class;
    }

    /**
     * @return Patient
     */
    public function getPatients()
    {
        /** @var Patient $patients */
        $patients = Patient::with("patientUser")
            ->select([
                "patients.id as id",
                DB::raw(
                    "CONCAT(
                patients.patient_unique_id, 
                COALESCE(CONCAT('-', users.email), ''),
                '-', 
                users.phone, 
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

        return $patients;
    }

    /**
     * @param int $id
     * @return Doctor
     */
    public function getDoctors($id)
    {
        //get doctors list based on department
        /** @var Doctor $doctors */
        $doctors = Doctor::with("doctorUser")
            ->where("doctor_department_id", "=", $id)
            ->get()
            ->where("doctorUser.status", "=", 1)
            ->pluck("doctorUser.full_name", "id")
            ->sort();

        return $doctors;
    }

    /**
     * @return DoctorDepartment
     */
    public function getDoctorDepartments()
    {
        /** @var DoctorDepartment $departments */
        $departments = DoctorDepartment::all()
            ->pluck("title", "id")
            ->sort();

        return $departments;
    }

    public function getDoctorDepartment($id)
    {
        /** @var DoctorDepartment $departments */
        $departments = Doctor::whereId($id)
            ->with("department")
            ->get();

        return $departments;
    }

    /**
     * @throws ConfigurationException
     */
    public function sendAppointmentReminder()
    {
        /** @var Appointment[] $appointments */
        $appointments = Appointment::with(
            "patient.patientUser",
            "doctor.doctorUser"
        )
            ->whereDate("opd_date", "=", Carbon::tomorrow()->toDateString())
            ->get();

        $opds = Prescription::with("patient.patientUser", "doctor.doctorUser")
            ->where("next_visit_date", "=", Carbon::tomorrow()->toDateString())
            ->get();

        // $sid = config('twilio.sid');
        // $token = config('twilio.token');
        // $client = new Client($sid, $token);

        foreach ($appointments as $appointment) {
            try {
                $input["email"] = $appointment->patient->user->email;
                $input["patient_name"] = $appointment->patient->user->full_name;
                $input["patient_phone"] = $appointment->patient->user->phone;
                $input["appointment_date"] = $appointment->opd_date;
                $input["problem"] = $appointment->problem;
                $input["doctor_name"] = $appointment->doctor->user->full_name;

                $smsMessage =
                    "You have an appointment tomorrow with " .
                    $appointment->doctor->user->full_name .
                    "\n\n Appointment Time : " .
                    Carbon::parse($appointment->opd_date)->format(
                        "jS M, Y g:i A"
                    ) .
                    "\n\n Thanks";
                if ($appointment->patient->user->email) {
                    Mail::to($input["email"])->send(
                        new AppointmentReminderMail(
                            "emails.appointment_reminder",
                            "Doctor Appointments",
                            $input
                        )
                    );
                }

                $phoneNumber = str_replace(
                    "+" . $appointment->patient->patientUser->prefix_code,
                    "",
                    $appointment->patient->patientUser->phone
                );

                $this->SendRemainderOPD(
                    [
                        "doctor_name" => $input["doctor_name"],
                        "date" => $input["appointment_date"],
                    ],
                    $phoneNumber
                );

                // $client->messages->create(
                //     $input['patient_phone'],
                //     [
                //         'from' => config('twilio.from_number'),
                //         'body' => $smsMessage,
                //     ]
                // );
            } catch (Exception $e) {
                \Log::error($e);
                //throw new UnprocessableEntityHttpException($e->getMessage());
            }
        }

        foreach ($opds as $opd) {
            try {
                $input["email"] = $opd->patient->user->email;
                $input["patient_name"] = $opd->patient->user->full_name;
                $input["patient_phone"] = $opd->patient->user->phone;
                $input["next_visit_date"] = $opd->next_visit_date;
                $input["appointment_date"] = $opd->next_visit_date;

                $input["doctor_name"] = $opd->doctor->user->full_name;

                $smsMessage =
                    "You have an Next Visit tomorrow with " .
                    $opd->doctor->user->full_name .
                    "\n\n Visit Date : " .
                    Carbon::parse($opd->next_visit_date)->format("jS M, Y ") .
                    "\n\n Thanks";

                Mail::to($input["email"])->send(
                    new AppointmentReminderMail(
                        "emails.opd-remainder",
                        "OPD Remainder Next Visit",
                        $input
                    )
                );

                $phoneNumber = str_replace(
                    "+" . $opd->patient->patientUser->prefix_code,
                    "",
                    $opd->patient->patientUser->phone
                );

                $this->SendRemainderOPD(
                    [
                        "doctor_name" => $input["doctor_name"],
                        "date" => $input["appointment_date"],
                    ],
                    $phoneNumber
                );

                // $client->messages->create(
                //     $input['patient_phone'],
                //     [
                //         'from' => config('twilio.from_number'),
                //         'body' => $smsMessage,
                //     ]
                // );
            } catch (Exception $e) {
                \Log::error($e);
                //throw new UnprocessableEntityHttpException($e->getMessage());
            }
        }
    }

    /**
     * @param $inputs
     * @return mixed
     */
    public function getBookingSlot($inputs)
    {
        $data["bookingSlotArr"] = [];
        $bookingSlots = Appointment::whereDoctorId($inputs["doctor_id"])
            ->whereDate("opd_date", $inputs["editSelectedDate"])
            ->where("is_completed", "!=", 3)
            ->get();
        foreach ($bookingSlots as $bookingSlot) {
            $slotTime = Carbon::parse($bookingSlot->opd_date)->toTimeString();
            $onlyTime = \Str::substr($slotTime, 0, 5);
            $data["bookingSlotArr"][] = $onlyTime;
        }
        if (isset($inputs["editId"])) {
            $editTime = Appointment::whereId($inputs["editId"])->get();
            $editSlotTime = Carbon::parse(
                $editTime[0]->opd_date
            )->toTimeString();
            $data["onlyTime"] = \Str::substr($editSlotTime, 0, 5);
        }

        return $data;
    }

    /**
     * @return bool
     */
    public function sendAppointmentEmailBeforeOneHour()
    {
        $startTime = Carbon::now()
            ->addHour()
            ->toDateTimeString();
        $endTime = Carbon::now()
            ->addHours(2)
            ->toDateTimeString();
        /** @var Appointment $appointments */
        $appointments = Appointment::with("patient.user", "doctor.user")
            ->where("opd_date", ">=", $startTime)
            ->where("opd_date", "<=", $endTime)
            ->get();

        foreach ($appointments as $appointment) {
            try {
                $input["patient_email"] = $appointment->patient->user->email;
                $input["patient_name"] = $appointment->patient->user->full_name;
                $input["appointment_date"] = $appointment->opd_date;
                $input["problem"] = $appointment->problem;
                $input["doctor_name"] = $appointment->doctor->user->full_name;
                $input["doctor_email"] = $appointment->doctor->user->email;

                Mail::to($input["patient_email"])->send(
                    new AppointmentReminderMail(
                        "emails.appointment_reminder_patient",
                        "You have an appointment with Dr." .
                            $input["doctor_name"],
                        $input
                    )
                );
                Mail::to($input["doctor_email"])->send(
                    new AppointmentReminderMail(
                        "emails.appointment_reminder_doctor",
                        "You have an appointment with " .
                            $input["patient_name"],
                        $input
                    )
                );
            } catch (Exception $e) {
                throw new UnprocessableEntityHttpException($e->getMessage());
            }
        }

        return true;
    }

    /**
     * @param array $input
     */
    public function createNotification($input)
    {
        try {
            $patient = Patient::with("patientUser")
                ->where("id", $input["patient_id"])
                ->first();
            $doctor = Doctor::with("doctorUser")
                ->where("id", $input["doctor_id"])
                ->pluck("user_id", "id")
                ->first();
            $receptionists = Receptionist::pluck("user_id", "id")->toArray();
            $userIds = [
                $doctor => Notification::NOTIFICATION_FOR[Notification::DOCTOR],
                $patient->user_id =>
                    Notification::NOTIFICATION_FOR[Notification::PATIENT],
            ];
            foreach ($receptionists as $key => $userId) {
                $userIds[$userId] =
                    Notification::NOTIFICATION_FOR[Notification::RECEPTIONIST];
            }

            $adminUser = User::role("Admin")->first();
            $allUsers = $userIds + [
                $adminUser->id =>
                    Notification::NOTIFICATION_FOR[Notification::ADMIN],
            ];
            $users = getAllNotificationUser($allUsers);

            foreach ($users as $key => $notification) {
                if (
                    $notification ==
                    Notification::NOTIFICATION_FOR[Notification::PATIENT]
                ) {
                    $title =
                        $patient->patientUser->full_name .
                        " your appointment has been booked.";
                } else {
                    $title =
                        $patient->patientUser->full_name .
                        " appointment has been booked.";
                }
                addNotification([
                    Notification::NOTIFICATION_TYPE["Appointment"],
                    $key,
                    $notification,
                    $title,
                ]);
            }
        } catch (Exception $e) {
            throw new UnprocessableEntityHttpException($e->getMessage());
        }
    }

    /**
     * @param $input
     * @throws Throwable
     * @return bool
     *
     */
    public function createNewAppointment($input): bool
    {
        try {
            DB::beginTransaction();

            $appointmentDepartmentId = $input["department_id"];

            $input["department_id"] = Department::whereName(
                "Patient"
            )->first()->id;
            $input["dob"] =
                !empty($input["dob"]) || isset($input["dob"])
                    ? $input["dob"]
                    : null;
            $input["phone"] =
                !empty($input["phone"]) || isset($input["phone"])
                    ? $input["phone"]
                    : null;
            $input["password"] = Hash::make($input["password"]);
            $input["tenant_id"] = User::where(
                "username",
                $input["hospital_username"]
            )->first()->tenant_id;
            $userData = Arr::only($input, [
                "first_name",
                "last_name",
                "gender",
                "password",
                "email",
                "department_id",
                "status",
                "tenant_id",
            ]);

            $emailExists = User::where(
                "department_id",
                User::PATIENT_DEPARTMENT
            )
                ->where("tenant_id", $input["tenant_id"])
                ->whereEmail($input["email"])
                ->exists();

            $user = User::create($userData);

            if ($emailExists) {
                $user->update(["email_verified_at" => Carbon::now()]);
            }
            if (isset($input["email"]) && !$emailExists) {
                $user->sendEmailVerificationNotification();
            }

            $patient = new Patient();
            $patient->user_id = $user->id;
            $patient->pre_book = 1;
            $patient->tenant_id = $user->tenant_id;
            $patient->save();

            $ownerId = $patient->id;
            $ownerType = Patient::class;
            $user->update(["owner_id" => $ownerId, "owner_type" => $ownerType]);
            $user->assignRole($input["department_id"]);

            $appointment = Appointment::create([
                "patient_id" => $patient->id,
                "doctor_id" => $input["doctor_id"],
                "department_id" => $appointmentDepartmentId,
                "opd_date" => $input["opd_date"],
                "problem" => $input["problem"],
                "tenant_id" => $input["tenant_id"],
            ]);

            $hospitalDefaultAdmin = User::where(
                "username",
                $input["hospital_username"]
            )->first();
            if (!empty($hospitalDefaultAdmin)) {
                $hospitalDefaultAdminEmail = $hospitalDefaultAdmin->email;
                $doctor = Doctor::whereId($input["doctor_id"])->first();

                $mailData = [
                    "booking_date" =>
                        Carbon::parse($input["opd_date"])->translatedFormat(
                            "g:i A"
                        ) .
                        " " .
                        Carbon::parse($input["opd_date"])->translatedFormat(
                            "jS M, Y"
                        ),
                    "patient_name" => $user->full_name,
                    "patient_email" => $user->email,
                    "doctor_name" => $doctor->user->full_name,
                    "doctor_department" => $doctor->department->title,
                    "doctor_email" => $doctor->user->email,
                ];

                $mailData["patient_type"] = "New";

                Mail::to($hospitalDefaultAdminEmail)->send(
                    new NotifyMailHospitalAdminForBookingAppointment(
                        "emails.booking_appointment_mail",
                        "Notify Mail For Patient booked appointment",
                        $mailData
                    )
                );
                Mail::to($doctor->user->email)->send(
                    new NotifyMailHospitalAdminForBookingAppointment(
                        "emails.booking_appointment_mail",
                        "Notify Mail For Patient booked appointment",
                        $mailData
                    )
                );
            }

            DB::commit();

            return true;
        } catch (Exception $e) {
            DB::rollBack();
            throw new UnprocessableEntityHttpException($e->getMessage());
        }
    }

    /**
     * @return Doctor
     */
    public function getDoctorLists()
    {
        /** @var Doctor $doctors */
        $doctors = Doctor::with("user")
            ->get()
            ->where("user.status", "=", 1)
            ->pluck("user.full_name", "id");

        return $doctors;
    }

    public function getDoctorList($id)
    {
        /** @var Doctor $doctors */
        $doctors = Doctor::whereId($id)
            ->with("user")
            ->get()
            ->where("user.status", "=", 1)
            ->pluck("user.full_name", "id");

        return $doctors;
    }

    public function MakeopdAppoitment($input, $appointment, $date)
    {
        try {
            $input["opd_status"] = 1;
            $input["opd_date"] = $date;
            $input["appointment_date"] = $appointment->opd_date;
            $input["appointment_id"] = $appointment->id;
            //$input["payment_mode"] = 1;
            $input[
                "opd_number"
            ] = OpdPatientDepartment::generateUniqueOpdNumber();

            $patientOpd = OpdPatientDepartment::create($input);

            $patient_info = Patient::find($input["patient_id"]);

            $doctor = Doctor::find($input["doctor_id"]);

            $ownerId = $patientOpd->id;
            $ownerType = OpdPatientDepartment::class;

            if (
                isset($input["standard_charge"]) &&
                $input["standard_charge"] > 0 &&
                $input["standard_charge"] != 0
            ) {
                $invoice_number = PaymentHistory::generateUniqueInvoiceNumber();
                $payment_data = [
                    "owner_id" => $ownerId,
                    "invoice_number" => $invoice_number,
                    "owner_type" => $ownerType,
                    "payment_type" => PaymentHistory::PAYMENT_TYPE[4],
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
                    "payment_status" => "paid",
                    "payment_date" => date("Y-m-d"),
                    "patient_id" => $input["patient_id"],
                ];

                $paymenthistory = PaymentHistory::create($payment_data);

                if (config("app.env") != "local") {
                    if (
                        session()->has("razerpay_history") &&
                        $input["payment_mode"] == 2
                    ) {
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
            }

            // send emails
            $mail_data = [
                "name" =>
                    $patient_info->patientUser->first_name .
                    " " .
                    $patient_info->patientUser->last_name,
                "email" => $patient_info->patientUser->email,
                "appointment" => $input["appointment_date"],
                "doctor" =>
                    $doctor->doctorUser->first_name .
                    " " .
                    $doctor->doctorUser->last_name,
                "opdnumber" => $patientOpd->opd_number,
                "token_number" => $patientOpd->token_number,
            ];

            $sendInvoice =
                isset($input["standard_charge"]) &&
                $input["standard_charge"] > 0
                    ? true
                    : false;

            if (
                $patient_info->patientUser->email &&
                CheckOptionsExists("email")
            ) {
                Mail::to($patient_info->patientUser->email)->send(
                    new PatientOpdMail(
                        "emails.patient-appointment-mail",
                        "Appointment Confirmation",
                        $mail_data,
                        $patient_info->patientUser,
                        $sendInvoice,
                        $patientOpd,
                        true
                    )
                );
            }

            $hospitalSettingValue = getSettingValue();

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
            throw new \Exception($e->getMessage());
        }
    }
}
