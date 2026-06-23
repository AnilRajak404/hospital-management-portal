<?php

namespace App\Repositories;

use App\Http\Controllers\PaymentRazerpayController;
use App\Mail\PatientWelcomeMail;
use App\Models\Address;
use App\Models\Bill;
use App\Models\Department;
use App\Models\Notification;
use App\Models\Patient;
use App\Models\PaymentHistory;
use App\Models\Receptionist;
use App\Models\Subscription;
use App\Models\User;
use App\Traits\Fast2SmsTrait;
use Auth;
use Carbon\Carbon;
use Exception;
use File;
use Hash;
use Mail;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Filesystem\Filesystem;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * Class PatientRepository
 *
 * @version February 14, 2020, 5:53 am UTC
 */
class PatientRepository extends BaseRepository
{
    use Fast2SmsTrait;
    /**
     * @var array
     */
    protected $fieldSearchable = ["user_id"];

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
        return Patient::class;
    }

    /**
     * @param  array  $input
     * @param  bool  $mail
     * @return bool
     */

    public function CheckEmailChanged($request, $patient)
    {
        if (!$request->email) {
            return [false, false];
        }
        if ($request->relation_id) {
            $relation_patient = Patient::with("patientUser")->find(
                $request->relation_id
            );
            if ($relation_patient) {
                if ($relation_patient->patientUser->email != $request->email) {
                    $exists = User::where(
                        "tenant_id",
                        getLoggedInUser()->tenant_id
                    )
                        ->where("email", $request->email)
                        ->when($patient, function ($query) use ($patient) {
                            return $query->where(
                                "id",
                                "!=",
                                $patient->user->id
                            );
                        })
                        ->exists();

                    if ($exists) {
                        return [true, false];
                    } else {
                        return [false, true];
                    }
                } else {
                    return [false, false];
                }
            }
        } else {
            return [false, true];
        }
    }
    public function store($input, $mail = true)
    {
        try {
            DB::beginTransaction();
            $password = $input["password"];
            $phone_Number = $input["phone"];
            $input["phone"] = preparePhoneNumber($input, "phone");
            $input["emergencycontact"] = preparePhoneNumber(
                $input,
                "emergencycontact"
            );
            $input["department_id"] = Department::whereName(
                "Patient"
            )->first()->id;
            $input["password"] = Hash::make($input["password"]);
            $input["dob"] = !empty($input["dob"]) ? $input["dob"] : null;
            $user = User::create($input);
            if ($mail) {
                $user->sendEmailVerificationNotification();
            } else {
                $user->update(["email_verified_at" => Carbon::now()]);
            }

            if (isset($input["imagefile"]) && !empty($input["imagefile"])) {
                $mediaId = storeProfileImage($user, $input["imagefile"]);
            }

            if (
                isset($input["captured_image"]) &&
                !empty($input["captured_image"])
            ) {
                $dataURI = $input["captured_image"];
                list($type, $data) = explode(";", $dataURI);
                list(, $data) = explode(",", $data);
                $data = base64_decode($data);

                // Create a unique file name
                $fileName = uniqid() . ".jpg";

                // Specify the path where you want to save the image
                $path = public_path("uploads/webcam" . $fileName);

                // Save the image to the specified path
                File::put($path, $data);
                $mediaId = storeProfileImage($user, $path);
            }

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
                "passport_number" => isset($input["passport_number"])
                    ? $input["passport_number"]
                    : null,
                "emergencycontact" => $input["emergencycontact"],
                "emergency_prefix_code" => $input["emergency_prefix_code"],
                "emergencycontact_relation" =>
                    $input["emergencycontact_relation"],
                "referrel" => $input["referrel"],
                "relation_id" => isset($input["relation_id"])
                    ? $input["relation_id"]
                    : null,
                "relation" => isset($input["relation"])
                    ? $input["relation"]
                    : null,

                "obesity" => isset($input["obesity"])
                    ? $input["obesity"]
                    : null,
                "diabetes" => isset($input["diabetes"])
                    ? $input["diabetes"]
                    : null,
                "high_blood_pressure" => isset($input["high_blood_pressure"])
                    ? $input["high_blood_pressure"]
                    : null,
                "heart_disease" => isset($input["heart_disease"])
                    ? $input["heart_disease"]
                    : null,
                "high_blood_lipid_levels" => isset(
                    $input["high_blood_lipid_levels"]
                )
                    ? $input["high_blood_lipid_levels"]
                    : null,
                "arthritis" => isset($input["arthritis"])
                    ? $input["arthritis"]
                    : null,
                "asthma" => isset($input["asthma"]) ? $input["asthma"] : null,
                "sleep_apnea" => isset($input["sleep_apnea"])
                    ? $input["sleep_apnea"]
                    : null,
                "respiratory_disease" => isset($input["respiratory_disease"])
                    ? $input["respiratory_disease"]
                    : null,
                "mental_health_issues" => isset($input["mental_health_issues"])
                    ? $input["mental_health_issues"]
                    : null,
                "cerebrovascular_disease" => isset(
                    $input["cerebrovascular_disease"]
                )
                    ? $input["cerebrovascular_disease"]
                    : null,
                "joint_disease" => isset($input["joint_disease"])
                    ? $input["joint_disease"]
                    : null,
                "sensory_impairment" => isset($input["sensory_impairment"])
                    ? $input["sensory_impairment"]
                    : null,
            ];

            $patient = Patient::create($patient_data);

            $ownerId = $patient->id;
            $ownerType = Patient::class;

            // payment module

            if (isset($input["pay_amount"]) && $input["pay_amount"] > 0) {
                $invoice_number = PaymentHistory::generateUniqueInvoiceNumber();
                $payment_data = [
                    "owner_id" => $ownerId,
                    "invoice_number" => $invoice_number,
                    "owner_type" => $ownerType,
                    "payment_type" => PaymentHistory::PAYMENT_TYPE[1],
                    "payment_method" =>
                        PaymentHistory::PAYMENT_METHOD[
                            (int) $input["payment_type"]
                        ],
                    "pay_amount" => $input["pay_amount"],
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
                    "patient_id" => $ownerId,
                ];

                $paymenthistory = PaymentHistory::create($payment_data);

                // if payment made razerpay split the payment
                if (config("app.env") != "local") {
                    if (
                        session()->has("razerpay_history") &&
                        $input["payment_type"] == 2
                    ) {
                        $razerpayrepo = new PaymentRazerpayController();

                        $razerpayPaymentid = session()->has("razerpay_history")
                            ? session()->get("razerpay_history")[
                                "razorpay_payment_id"
                            ]
                            : null;

                        $razerpayAccountid = getHospitalRazerpayId();
                        $Percentage = getHospitalPercentage();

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

                // $bill_input = [
                //     "bill_id" => $invoice_number,
                //     "patient_id" => $ownerId,
                //     "bill_date" => Carbon::now(),
                //     "payment_history_id" => $paymenthistory->id,
                //     "is_custom" => 2,
                //     "amount" => $input["pay_amount"],
                // ];

                // Bill::create($bill_input);
            }

            /*
            $subscription = [
                'user_id'    => $user->id,
                'start_date' => Carbon::now(),
                'end_date'   => Carbon::now()->addDays(6),
                'status'     => 1,
            ];
            Subscription::create($subscription);
            */

            if (!empty(($address = Address::prepareAddressArray($input)))) {
                Address::create(
                    array_merge($address, [
                        "owner_id" => $ownerId,
                        "owner_type" => $ownerType,
                        "state" => $input["state"],
                        "country" => $input["country"],
                    ])
                );
            }

            $user->update(["owner_id" => $ownerId, "owner_type" => $ownerType]);
            $user->assignRole($input["department_id"]);

            // todo send medial card email

            $mail_data = [
                "name" => $input["first_name"] . " " . $input["last_name"],
                "email" => $user->email,
                "password" => $password,
            ];

            $sendInvoice =
                isset($input["pay_amount"]) && $input["pay_amount"] > 0
                    ? true
                    : false;

            $pdf = Pdf::loadView("patients.includes.idcard", [
                "logo" => parse_url(getLogoUrl(), PHP_URL_PATH),
                "hoslogo" => parse_url(getSuperAdminAppLogoUrl(), PHP_URL_PATH),
                "user" => $user,
                "image" => parse_url($user->image_pdf_url, PHP_URL_PATH),
            ]);

            $fileName = "HMS" . $user->patient->patient_unique_id . ".pdf";

            $this->SendConfirmationPatient(
                $user,
                $pdf,
                $fileName,
                $mail_data,
                $sendInvoice,
                $phone_Number
            );

            DB::commit();
            session()->forget("razerpay_history");
        } catch (Exception $e) {
            DB::rollBack();
            //dd($e);
            throw new UnprocessableEntityHttpException($e);
        } finally {
            session()->forget("razerpay_history");
        }

        //dd("done");

        return true;
    }

    public function SendConfirmationPatient(
        $user,
        $pdf,
        $fileName,
        $mail_data,
        $sendInvoice,
        $phone_Number
    ) {
        try {
            $url = storeS3Storage(
                $user,
                $pdf,
                true,
                "s3",
                User::COLLECTION_PATIENTID,
                $fileName
            );
            $hospitalSettingValue = getSettingValue();
            $hospitalname = isset(
                $hospitalSettingValue["company_name"]["value"]
            )
                ? $hospitalSettingValue["company_name"]["value"]
                : "HMS";

            if ($user->email && CheckOptionsExists("email")) {
                Mail::to($user->email)->send(
                    new PatientWelcomeMail(
                        "emails.patient-welcome-mail",
                        "Welcome To " . $hospitalname,
                        $mail_data,
                        $user,
                        $sendInvoice,
                        $url
                    )
                );
            }

            $send = $this->SendSms(
                [
                    "name" => $user->first_name . " " . $user->last_name,
                    "patientid" => $user->patient->patient_unique_id,
                ],
                $phone_Number
            );

            $hospitalSettingValue = getSettingValue();

            $wp = $this->WhatsappMessage(
                [
                    "name" => $user->first_name . " " . $user->last_name,
                    "patientid" => $user->patient->patient_unique_id,
                    "email" => $user->email ? $user->email : "n/a",
                    "link" => $url,
                    "login_link" => route("login"),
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
                ],
                $phone_Number
            );
            return true;
        } catch (\Exception $e) {
            throw new Exception($e);
        }
    }

    /**
     * @param  array  $input
     * @param  Patient  $patient
     * @return bool
     */
    public function update($input, $patient)
    {
        try {
            DB::beginTransaction();
            unset($input["password"]);

            $user = User::find($patient->user->id);
            if (isset($input["imagefile"]) && !empty($input["imagefile"])) {
                $mediaId = updateProfileImage($user, $input["imagefile"]);
            }
            if (
                isset($input["avatar_remove"]) &&
                $input["avatar_remove"] == 1 &&
                !empty($input["avatar_remove"])
            ) {
                removeFile($user, User::COLLECTION_PROFILE_PICTURES);
            }

            /** @var Patient $patient */
            $phone_Number = $input["phone"];
            $input["phone"] = preparePhoneNumber($input, "phone");
            $input["emergencycontact"] = preparePhoneNumber(
                $input,
                "emergencycontact"
            );
            $input["dob"] = !empty($input["dob"]) ? $input["dob"] : null;
            $patient->user->update($input);

            $user = $patient->user;

            $patient_data = [
                "father_name" => $input["father_name"],
                "registration_type" => $input["registration_type"],
                "aadhar_number" => isset($input["aadhar_number"])
                    ? $input["aadhar_number"]
                    : null,
                "pan_number" => isset($input["pan_number"])
                    ? $input["pan_number"]
                    : null,
                "passport_number" => isset($input["passport_number"])
                    ? $input["passport_number"]
                    : null,
                "emergencycontact" => $input["emergencycontact"],
                "emergency_prefix_code" => $input["emergency_prefix_code"],
                "emergencycontact_relation" =>
                    $input["emergencycontact_relation"],
                "referrel" => $input["referrel"],
                "relation_id" => isset($input["relation_id"])
                    ? $input["relation_id"]
                    : null,
                "relation" => isset($input["relation"])
                    ? $input["relation"]
                    : null,
                "pre_book" => 0,

                "obesity" => isset($input["obesity"])
                    ? $input["obesity"]
                    : null,
                "diabetes" => isset($input["diabetes"])
                    ? $input["diabetes"]
                    : null,
                "high_blood_pressure" => isset($input["high_blood_pressure"])
                    ? $input["high_blood_pressure"]
                    : null,
                "heart_disease" => isset($input["heart_disease"])
                    ? $input["heart_disease"]
                    : null,
                "high_blood_lipid_levels" => isset(
                    $input["high_blood_lipid_levels"]
                )
                    ? $input["high_blood_lipid_levels"]
                    : null,
                "arthritis" => isset($input["arthritis"])
                    ? $input["arthritis"]
                    : null,
                "asthma" => isset($input["asthma"]) ? $input["asthma"] : null,
                "sleep_apnea" => isset($input["sleep_apnea"])
                    ? $input["sleep_apnea"]
                    : null,
                "respiratory_disease" => isset($input["respiratory_disease"])
                    ? $input["respiratory_disease"]
                    : null,
                "mental_health_issues" => isset($input["mental_health_issues"])
                    ? $input["mental_health_issues"]
                    : null,
                "cerebrovascular_disease" => isset(
                    $input["cerebrovascular_disease"]
                )
                    ? $input["cerebrovascular_disease"]
                    : null,
                "joint_disease" => isset($input["joint_disease"])
                    ? $input["joint_disease"]
                    : null,
                "sensory_impairment" => isset($input["sensory_impairment"])
                    ? $input["sensory_impairment"]
                    : null,
            ];

            if (isset($input["pre_book"]) && $input["pre_book"]) {
                $patient_data[
                    "patient_unique_id"
                ] = Patient::generateUniquePatientNumber();
            }
            $patient->update($patient_data);

            if (!empty($patient->address)) {
                if (empty(($address = Address::prepareAddressArray($input)))) {
                    $patient->address->delete();
                }
                $patient->address->update($input);
            } else {
                if (
                    !empty(($address = Address::prepareAddressArray($input))) &&
                    empty($patient->address)
                ) {
                    $ownerId = $patient->id;
                    $ownerType = Patient::class;
                    Address::create(
                        array_merge($address, [
                            "owner_id" => $ownerId,
                            "owner_type" => $ownerType,
                            "state" => $input["state"],
                            "country" => $input["country"],
                        ])
                    );
                }
            }
            if (isset($input["pre_book"]) && $input["pre_book"]) {
                // do the paymen information
                $ownerId = $patient->id;
                $ownerType = Patient::class;
                if (isset($input["pay_amount"]) && $input["pay_amount"] > 0) {
                    $invoice_number = PaymentHistory::generateUniqueInvoiceNumber();
                    $payment_data = [
                        "owner_id" => $ownerId,
                        "invoice_number" => $invoice_number,
                        "owner_type" => $ownerType,
                        "payment_type" => PaymentHistory::PAYMENT_TYPE[1],
                        "payment_method" =>
                            PaymentHistory::PAYMENT_METHOD[
                                (int) $input["payment_type"]
                            ],
                        "pay_amount" => $input["pay_amount"],
                        "razorpay_order_id" => session()->has(
                            "razerpay_history"
                        )
                            ? session()->get("razerpay_history")[
                                "razorpay_order_id"
                            ]
                            : null,
                        "razorpay_payment_id" => session()->has(
                            "razerpay_history"
                        )
                            ? session()->get("razerpay_history")[
                                "razorpay_payment_id"
                            ]
                            : null,
                        "currency" => "INR",
                        "payment_status" => "paid",
                        "payment_date" => date("Y-m-d"),
                        "patient_id" => $ownerId,
                    ];

                    $paymenthistory = PaymentHistory::create($payment_data);
                }

                $mail_data = [
                    "name" => $user->first_name . " " . $user->last_name,
                    "pre_book" => true,
                ];

                $sendInvoice =
                    isset($input["pay_amount"]) && $input["pay_amount"] > 0
                        ? true
                        : false;

                $pdf = Pdf::loadView("patients.includes.idcard", [
                    "logo" => parse_url(getLogoUrl(), PHP_URL_PATH),
                    "hoslogo" => parse_url(
                        getSuperAdminAppLogoUrl(),
                        PHP_URL_PATH
                    ),
                    "user" => $user,
                    "image" => parse_url($user->image_pdf_url, PHP_URL_PATH),
                ]);

                $fileName = "HMS" . $user->patient->patient_unique_id . ".pdf";

                $this->SendConfirmationPatient(
                    $user,
                    $pdf,
                    $fileName,
                    $mail_data,
                    $sendInvoice,
                    $phone_Number
                );
            }
            DB::commit();
            session()->forget("razerpay_history");
        } catch (Exception $e) {
            DB::rollBack();
            throw new UnprocessableEntityHttpException($e->getMessage());
        } finally {
            session()->forget("razerpay_history");
        }

        return true;
    }

    /**
     * @return Patient
     */
    public function getPatients()
    {
        $user = Auth::user();
        if ($user->hasRole("Doctor")) {
            $patients = getPatientsList($user->owner_id);
        } else {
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
        }

        return $patients;
    }

    /**
     * @param  int  $patientId
     * @return mixed
     */
    public function getPatientAssociatedData($patientId)
    {
        $patientData = Patient::with([
            "bills",
            "invoices",
            "appointments.doctor.doctorUser",
            "appointments.doctor.department",
            "admissions.doctor.doctorUser",
            "cases.doctor.doctorUser",
            "advancedpayments",
            "documents.media",
            "documents.documentType",
            "patientUser",
            "vaccinations.vaccination",
            "address",
        ])->findOrFail($patientId);

        return $patientData;
    }

    /**
     * @param  array  $input
     */
    public function createNotification($input)
    {
        try {
            $receptionists = Receptionist::pluck("user_id", "id")->toArray();

            $userIds = [];
            foreach ($receptionists as $key => $userId) {
                $userIds[$userId] =
                    Notification::NOTIFICATION_FOR[Notification::RECEPTIONIST];
            }
            $users = getAllNotificationUser($userIds);

            foreach ($users as $key => $notification) {
                if (isset($key)) {
                    addNotification([
                        Notification::NOTIFICATION_TYPE["Patient"],
                        $key,
                        $notification,
                        $input["first_name"] .
                        " " .
                        $input["last_name"] .
                        " added as a patient.",
                    ]);
                }
            }
        } catch (Exception $e) {
            throw new UnprocessableEntityHttpException($e->getMessage());
        }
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

        return $patient;
    }
}
