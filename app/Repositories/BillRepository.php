<?php

namespace App\Repositories;

use App\Http\Controllers\PaymentRazerpayController;
use App\Mail\ServiceBillMail;
use App\Models\Accountant;
use App\Models\Bill;
use App\Models\BillItems;
use App\Models\Doctor;
use App\Models\Medicine;
use App\Models\Notification;
use App\Models\OpdPatientDepartment;
use App\Models\Package;
use App\Models\Patient;
use App\Models\PatientAdmission;
use App\Models\PaymentHistory;
use App\Models\Prescription;
use App\Models\PrescriptionInvestigation;
use App\Models\Receptionist;
use App\Models\Service;
use App\Models\ServiceBilling;
use App\Models\ServiceBillingItems;
use App\Models\ServiceFavourite;
use App\Models\ServiceType;
use App\Models\Setting;
use App\Models\User;
use App\Traits\Fast2SmsTrait;
use Arr;
use Auth;
use Carbon\Carbon;
use DB;
use Exception;
use Mail;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Validator;
use Barryvdh\DomPDF\Facade\Pdf;
/**
 * Class BillRepository
 *
 * @version February 13, 2020, 9:47 am UTC
 */
class BillRepository extends BaseRepository
{
    use Fast2SmsTrait;
    /**
     * @var array
     */
    protected $fieldSearchable = ["patient_id", "bill_date", "amount"];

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
        return Bill::class;
    }

    /**
     * @param $isEditScreen
     * @return mixed
     */
    public function getSyncList($isEditScreen)
    {
        $data["associateMedicines"] = $this->getAssociateMedicinesList();
        $data["patientAdmissionIds"] = $this->getPatientAdmissionIdList(
            $isEditScreen
        );
        $data["opdids"] = $this->getPatientOPDids();

        $data["frequent"] = $this->getFrequentService();

        $data["service_types"] = $this->getServiceType();
        $hospitalSettingValue = getSettingValue();

        $data["patients"] = Patient::with("patientUser")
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

        $data["service_discount"] = isset(
            $hospitalSettingValue["hospital_service_discount"]["value"]
        )
            ? (int) $hospitalSettingValue["hospital_service_discount"]["value"]
            : 0;
        ksort($data["patientAdmissionIds"]);

        return $data;
    }

    public function getServiceType()
    {
        $data = ServiceType::where("status", 1)
            ->pluck("service_type_name", "id")
            ->toArray();
        return $data;
    }

    public function getFrequentService()
    {
        $service_ids = ServiceFavourite::where("user_id", getLoggedInUser()->id)
            ->pluck("service_id")
            ->toArray();

        $data = Service::whereIn("id", $service_ids)
            ->pluck("name", "id")
            ->toArray();

        return $data;
    }

    public function getPatientOPDids()
    {
        $billed_opd = ServiceBilling::where(
            "tenant_id",
            Auth::user()->tenant_id
        )
            ->whereNotNull("patient_opd_id")
            ->pluck("patient_opd_id")
            ->toArray();
        // $data = Patient::select([
        //     "patients.id as id",
        //     DB::raw(
        //         "CONCAT_WS('-', opd_patient_departments.opd_number, patients.patient_unique_id, users.phone, users.first_name, users.last_name) as text"
        //     ),
        // ])
        //     ->leftJoin("opd_patient_departments", function ($join) {
        //         $join->on(
        //             "opd_patient_departments.patient_id",
        //             "=",
        //             "patients.id"
        //         );
        //     })
        //     ->join("users", "users.id", "=", "patients.user_id")
        //     ->where(function ($query) use ($billed_opd) {
        //         $query
        //             ->whereNotIn("opd_patient_departments.id", $billed_opd)
        //             ->orWhereNull("opd_patient_departments.id");
        //     })
        //     ->where("users.status", 1)
        //     ->pluck("text", "id")
        //     ->sort();
        $data = OpdPatientDepartment::where("opd_status", 2)
            ->select([
                "opd_patient_departments.id as id",
                DB::raw(
                    "CONCAT(opd_patient_departments.opd_number, '-', patients.patient_unique_id,'-', users.phone,'-', users.first_name,'', users.last_name) as text"
                ),
            ])
            ->join(
                "patients",
                "patients.id",
                "=",
                "opd_patient_departments.patient_id"
            )
            ->join("users", "users.id", "=", "patients.user_id")
            ->whereNotIn("opd_patient_departments.id", $billed_opd)
            ->where("users.status", 1)
            ->pluck("text", "id")
            ->sort();
        return $data;
    }

    /**
     * @return Patient
     */
    public function getPatientList()
    {
        /** @var Patient $patients */
        $patients = Patient::with("patientUser")
            ->get()
            ->where("patientUser.status", "=", 1)
            ->pluck("patientUser.full_name", "id")
            ->sort();

        return $patients;
    }

    /**
     * @return array
     */
    public function getAssociateMedicinesList()
    {
        $result = Medicine::orderBy("name", "asc")
            ->get()
            ->pluck("name", "id")
            ->toArray();
        $medicines = [];
        foreach ($result as $key => $item) {
            $medicines[] = [
                "key" => $key,
                "value" => $item,
            ];
        }

        return $medicines;
    }

    /**
     * @return array
     */
    public function getMedicinesList()
    {
        $medicine = Medicine::orderBy("name", "asc")
            ->get()
            ->pluck("name", "id")
            ->toArray();
        $selectOption = ["0" => "Select Medicine"];
        $medicine = $selectOption + $medicine;

        return $medicine;
    }

    /**
     * @param $isEditScreen
     * @return array
     */
    public function getPatientAdmissionIdList($isEditScreen = false)
    {
        /** @var PatientAdmission $patientAdmissions */
        $patientAdmissions = PatientAdmission::with(
            "patient.patientUser"
        )->where("status", "=", 1);
        $existingPatientAdmissionIds = Bill::pluck(
            "patient_admission_id"
        )->toArray();

        if ($isEditScreen) {
            $patientAdmissionsResults = $patientAdmissions
                ->whereIn("patient_admission_id", $existingPatientAdmissionIds)
                ->get();
        } else {
            $patientAdmissionsResults = $patientAdmissions
                ->whereNotIn(
                    "patient_admission_id",
                    $existingPatientAdmissionIds
                )
                ->get();
        }

        $result = [];
        foreach ($patientAdmissionsResults as $patientAdmissionsResult) {
            $result[$patientAdmissionsResult->patient_admission_id] =
                $patientAdmissionsResult->patient_admission_id .
                " " .
                $patientAdmissionsResult->patient->patientUser->full_name;
        }

        return $result;
    }

    /**
     * @param  array  $input
     * @return Bill
     */
    public function saveBill($input)
    {
        $billItemInputArray = Arr::only($input, ["item_name", "qty", "price"]);
        $input["bill_id"] = Bill::generateUniqueBillId();
        /** @var Bill $bill */
        $bill = $this->create($input);
        $totalAmount = 0;

        $billItemInput = $this->prepareInputForBillItem($billItemInputArray);
        foreach ($billItemInput as $key => $data) {
            $validator = Validator::make($data, BillItems::$rules);

            if ($validator->fails()) {
                throw new UnprocessableEntityHttpException(
                    $validator->errors()->first()
                );
            }

            $data["amount"] = $data["price"] * $data["qty"];
            $totalAmount += $data["amount"];

            /** @var BillItems $billItem */
            $billItem = new BillItems($data);
            $bill->billItems()->save($billItem);
        }
        $bill->amount = $totalAmount;
        $bill->save();

        return $bill;
    }

    public function SaveServiceBill($input)
    {
        DB::statement("SET FOREIGN_KEY_CHECKS=0;");
        $billItemInputArray = Arr::only($input, [
            "service_name",
            "service_id",
            "gst",
            "price",
            "amount",
            "discount",
        ]);
        $input["bill_id"] = ServiceBilling::generateUniqueBillId();
        /** @var Bill $bill */
        $input["amount"] = $input["total_service_amount"];
        $bill = ServiceBilling::create($input);

        $billItemInput = $this->prepareInputForBillItem($billItemInputArray);

        // dd($billItemInput);

        foreach ($billItemInput as $key => $data) {
            $validator = Validator::make($data, ServiceBillingItems::$rules);

            if ($validator->fails()) {
                throw new UnprocessableEntityHttpException(
                    $validator->errors()->first()
                );
            }

            // $data["amount"] = $data["price"] * $data["qty"];

            /** @var ServiceBillingItems $billItem */
            $billItem = new ServiceBillingItems($data);
            $bill->billItems()->save($billItem);
        }

        // save paymenthistory

        $ownerId = $bill->id;
        $ownerType = ServiceBilling::class;

        if ($input["total_service_amount"] > 0) {
            $invoice_number = PaymentHistory::generateUniqueInvoiceNumber();
            $payment_data = [
                "owner_id" => $ownerId,
                "invoice_number" => $invoice_number,
                "owner_type" => $ownerType,
                "payment_type" => PaymentHistory::PAYMENT_TYPE[3],
                "payment_method" =>
                    PaymentHistory::PAYMENT_METHOD[
                        (int) $input["payment_mode"]
                    ],
                "pay_amount" => $input["total_service_amount"],
                "razorpay_order_id" => session()->has("razerpay_history")
                    ? session()->get("razerpay_history")["razorpay_order_id"]
                    : null,
                "razorpay_payment_id" => session()->has("razerpay_history")
                    ? session()->get("razerpay_history")["razorpay_payment_id"]
                    : null,
                "currency" => "INR",
                "payment_status" => "paid",
                "payment_date" => date("Y-m-d"),
                "patient_id" => $input["patient_id"],
            ];

            $paymenthistory = PaymentHistory::create($payment_data);

            //split payment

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

                    $input["pay_amount"] = $input["total_service_amount"];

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

            $patient_info = Patient::findOrFail($input["patient_id"]);

            $mail_data = [
                "name" =>
                    $patient_info->patientUser->first_name .
                    " " .
                    $patient_info->patientUser->last_name,
                "email" => $patient_info->patientUser->email,
                "amount" => $input["total_service_amount"],
            ];

            if (
                $patient_info->patientUser->email &&
                CheckOptionsExists("email")
            ) {
                Mail::to($patient_info->patientUser->email)->send(
                    new ServiceBillMail(
                        "emails.patient-service-bill",
                        "Service Bill Invoice",
                        $mail_data,
                        $patient_info->patientUser,
                        true,
                        $paymenthistory
                    )
                );
            }

            // send whatsapp bill info

            $invoicepdf = Pdf::loadView(
                "patients.includes.patientservicebill",
                [
                    "logo" => parse_url(getLogoUrl(), PHP_URL_PATH),
                    "hoslogo" => parse_url(
                        getSuperAdminAppLogoUrl(),
                        PHP_URL_PATH
                    ),
                    "user" => $patient_info->patientUser,
                    "bill" => $bill,
                    "image" => parse_url(
                        $patient_info->patientUser->image_pdf_url,
                        PHP_URL_PATH
                    ),
                ]
            );
            $fileName = "HMS" . $invoice_number . ".pdf";

            $this->sendBillWhatsapp(
                $patient_info->patientUser,
                $fileName,
                $invoicepdf,
                $paymenthistory,
                "Service Billing"
            );
        }
        DB::statement("SET FOREIGN_KEY_CHECKS=1;");

        return $bill;
    }

    public function sendBillWhatsapp(
        $user,
        $fileName,
        $invoicepdf,
        $paymenthistory,
        $type
    ) {
        try {
            $phone_Number = str_replace(
                "+" . $user->prefix_code,
                "",
                $user->phone
            );
            $url = storeS3Storage(
                $user,
                $invoicepdf,
                true,
                "s3",
                User::BILL_COLLECTION,
                $fileName
            );

            $hospitalSettingValue = getSettingValue();

            $wp = $this->WhatsappMessageBilling(
                [
                    "name" => $user->first_name . " " . $user->last_name,
                    "patientid" => $user->patient->patient_unique_id,
                    "email" => $user->email ? $user->email : "n/a",
                    "link" => $url,
                    "type" => $type,
                    "invoice_number" => $paymenthistory->invoice_number,
                    "invoice_date" => date("Y-m-d"),
                    "due_date" => date("Y-m-d"),
                    "total_amount" => $paymenthistory->pay_amount . " INR",
                    "payment_type" => $paymenthistory->payment_method,
                    "login_link" => route("login"),
                    "hospital_name" => isset(
                        $hospitalSettingValue["company_name"]["value"]
                    )
                        ? $hospitalSettingValue["company_name"]["value"]
                        : "",
                    "address" => getHospitalFullAddress($hospitalSettingValue),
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
                $phone_Number
            );
        } catch (\Exception $e) {
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * @param  array  $input
     * @return array
     */
    public function prepareInputForBillItem($input)
    {
        $items = [];
        foreach ($input as $key => $data) {
            foreach ($data as $index => $value) {
                $items[$index][$key] = $value;
                if (!(isset($items[$index]["price"]) && $key == "price")) {
                    continue;
                }
                $items[$index]["price"] = removeCommaFromNumbers(
                    $items[$index]["price"]
                );
            }
        }

        return $items;
    }

    /**
     * @param  int  $billId
     * @param  array  $input
     * @return Bill
     *
     * @throws Exception
     */
    public function updateBill($billId, $input)
    {
        $billItemInputArr = Arr::only($input, [
            "item_name",
            "qty",
            "price",
            "id",
        ]);

        /** @var Bill $bill */
        $bill = $this->update($input, $billId);
        $totalAmount = 0;

        $billItem = BillItems::whereBillId($billId);
        $billItem->delete();

        $billItemInput = $this->prepareInputForBillItem($billItemInputArr);
        foreach ($billItemInput as $key => $data) {
            $validator = Validator::make($data, BillItems::$rules);

            if ($validator->fails()) {
                throw new UnprocessableEntityHttpException(
                    $validator->errors()->first()
                );
            }

            $data["amount"] = $data["price"] * $data["qty"];
            $billItemInput[$key] = $data;
            $totalAmount += $data["amount"];
        }
        /** @var BillItemsRepository $billItemRepo */
        $billItemRepo = app(BillItemsRepository::class);
        $billItemRepo->updateBillItem($billItemInput, $bill->id);

        $bill->amount = $totalAmount;
        $bill->save();

        return $bill;
    }

    /**
     * @param $inputs
     * @return mixed
     */
    public function patientAdmissionDetails($inputs)
    {
        $patientAdmissionId = $inputs["patient_admission_id"];
        $patientAdmission = PatientAdmission::wherePatientAdmissionId(
            $patientAdmissionId
        )->first();
        $data["patientDetails"] = $patientAdmission->patient->patientUser;
        $data["doctorName"] = $patientAdmission->doctor->doctorUser->full_name;
        $admissionDate = Carbon::parse($patientAdmission->admission_date);
        $dischargeDate = Carbon::parse($patientAdmission->discharge_date);
        $patientAdmission->totalDays =
            $admissionDate->diffInDays($dischargeDate) + 1;
        $patientAdmission->insuranceName = isset(
            $patientAdmission->insurance->name
        )
            ? $patientAdmission->insurance->name
            : "";

        if (isset($patientAdmission->package_id)) {
            $package = Package::with(
                "packageServicesItems.service"
            )->findOrFail($patientAdmission->package_id);
            $data["package"] = $package;
        } else {
            $data["package"] = "";
        }
        $data["admissionDetails"] = $patientAdmission;

        if (isset($inputs["editBillId"])) {
            $billGet = Bill::with("billItems")
                ->wherePatientAdmissionId($inputs["patient_admission_id"])
                ->get();
            if (count($billGet) > 0) {
                $data["billItems"] = BillItems::whereBillId(
                    $billGet[0]->id
                )->get();
            } else {
                $data["billItems"] = "";
            }
        }

        return $data;
    }

    public function patientOpdDetails($inputs)
    {
        $patientOpdId = $inputs["patient_opd_id"];
        $patientOpd = OpdPatientDepartment::where("id", $patientOpdId)->first();
        $data["patientDetails"] = $patientOpd->patient->patientUser;
        $data["doctorName"] = $patientOpd->doctor->doctorUser->full_name;

        $data["opd_date"] = $patientOpd->opd_date;

        // presctiption

        $presecription = Prescription::where("opd_id", $patientOpdId)->first();

        $services = Service::whereIn(
            "id",
            $presecription->investigations->pluck("service_id")
        )->get();

        $hospitalSettingValue = getSettingValue();

        $service_discount = isset(
            $hospitalSettingValue["hospital_service_discount"]["value"]
        )
            ? (int) $hospitalSettingValue["hospital_service_discount"]["value"]
            : 0;

        if (!empty($services)) {
            $view = view("servicebills.includes.serviceRow", [
                "servicesData" => $services,
                "loop" => true,
                "service_discount" => $service_discount,
            ])->render();

            $data["view"] = $view;
        }

        $data["services"] = $services;

        if (isset($inputs["editBillId"])) {
            $billGet = Bill::with("billItems")
                ->wherePatientAdmissionId($inputs["patient_admission_id"])
                ->get();
            if (count($billGet) > 0) {
                $data["billItems"] = BillItems::whereBillId(
                    $billGet[0]->id
                )->get();
            } else {
                $data["billItems"] = "";
            }
        }

        return $data;
    }

    /**
     * @return mixed
     */
    public function getSyncListForCreate()
    {
        $data["setting"] = Setting::all()
            ->pluck("value", "key")
            ->toArray();

        return $data;
    }

    /**
     * @param  array  $input
     */
    public function saveNotification($input)
    {
        $patient = Patient::with("patientUser")
            ->where("id", $input["patient_id"])
            ->first();
        $doctor = Doctor::with("doctorUser")
            ->get()
            ->where("doctorUser.full_name", $input["doctor_id"])
            ->first();
        $receptionists = Receptionist::pluck("user_id", "id")->toArray();
        $accountants = Accountant::pluck("user_id", "id")->toArray();
        $userIds = [
            $patient->user_id =>
                Notification::NOTIFICATION_FOR[Notification::PATIENT],
            $doctor->user_id =>
                Notification::NOTIFICATION_FOR[Notification::DOCTOR],
        ];

        foreach ($receptionists as $key => $userId) {
            $userIds[$userId] =
                Notification::NOTIFICATION_FOR[Notification::RECEPTIONIST];
        }

        foreach ($accountants as $key => $userId) {
            $userIds[$userId] =
                Notification::NOTIFICATION_FOR[Notification::ACCOUNTANT];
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
                    " your bills has been created.";
            } else {
                $title =
                    $patient->patientUser->full_name .
                    " bills has been created.";
            }

            addNotification([
                Notification::NOTIFICATION_TYPE["Bills"],
                $key,
                $notification,
                $title,
            ]);
        }
    }
}
