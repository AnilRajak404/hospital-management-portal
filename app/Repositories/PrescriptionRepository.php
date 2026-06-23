<?php

namespace App\Repositories;

use App\Http\Controllers\PrescriptionController;
use App\Mail\PrescriptionMail;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Document;
use App\Models\Medicine;
use App\Models\Notification;
use App\Models\OpdPatientDepartment;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\PrescriptionDiagonosis;
use App\Models\PrescriptionInvestigation;
use App\Models\PrescriptionMedicineModal;
use App\Models\Setting;
use App\Models\User;
use App\Traits\Fast2SmsTrait;
use Auth;
use Exception;
use DB;
use PDF;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Mail;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Carbon\Carbon;
/**
 * Class PrescriptionRepository
 *
 * @version March 31, 2020, 12:22 pm UTC
 */
class PrescriptionRepository extends BaseRepository
{
    use Fast2SmsTrait;
    /**
     * @var array
     */
    protected $fieldSearchable = [
        "patient_id",
        "food_allergies",
        "tendency_bleed",
        "heart_disease",
        "high_blood_pressure",
        "diabetic",
        "surgery",
        "accident",
        "others",
        "medical_history",
        "current_medication",
        "female_pregnancy",
        "breast_feeding",
        "health_insurance",
        "low_income",
        "reference",
        "status",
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
        return Prescription::class;
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    public function getPatients()
    {
        $user = Auth::user();
        if ($user->hasRole("Doctor")) {
            $patients = getPatientsList($user->owner_id);
        } else {
            $patients = Patient::with("user")
                ->whereHas("user", function (Builder $query) {
                    $query->where("status", 1);
                })
                ->get()
                ->pluck("user.full_name", "id")
                ->sort();
        }

        return $patients;
    }

    /**
     * @param  array  $prescription
     * @param  array  $input
     * @return bool|Builder|Builder[]|Collection|Model
     */
    //    public function update($prescription, $input)
    //    {
    //        try {
    //            /** @var Prescription $prescription */
    //            $prescription->update($input);
    //
    //            return true;
    //        } catch (Exception $e) {
    //            throw new UnprocessableEntityHttpException($e->getMessage());
    //        }
    //    }

    /**
     * @param  array  $input
     */
    public function createNotification($input)
    {
        try {
            $patient = Patient::with("user")
                ->where("id", $input["patient_id"])
                ->first();

            addNotification([
                Notification::NOTIFICATION_TYPE["Prescription"],
                $patient->user_id,
                Notification::NOTIFICATION_FOR[Notification::PATIENT],
                $patient->user->full_name .
                " your prescription has been created.",
            ]);
        } catch (Exception $e) {
            throw new UnprocessableEntityHttpException($e->getMessage());
        }
    }

    public function PrescriptionCreate($input, $role = null)
    {
        // perform nurse document action

        try {
            DB::beginTransaction();
            $pdfPath = "uploads/webcam/pdf/";
            $documents = isset($input["documents"]) ? $input["documents"] : [];
            $documents_convert = isset($input["documents_convert"])
                ? $input["documents_convert"]
                : [];

            unset($input["token"]);
            unset($input["document_type"]);

            $input["form_status"] = Prescription::DOCTORROLE == $role ? 2 : 1;

            // update opdform status

            $opd = OpdPatientDepartment::find($input["opd_id"]);

            $doctor_info = Doctor::findOrFail($opd->doctor_id);

            $opd->update(["opd_status" => $input["form_status"]]);

            // save checkin process

            $input["next_visit_date"] = isset($input["next_visit_qty"])
                ? $this->GetNextVisitDate(
                    $input["next_visit_qty"],
                    $input["next_visit_time"]
                )
                : null;
            $prescription = Prescription::create($input);

            $patient_info = Patient::find($input["patient_id"]);

            // save investigation and diagonosis

            if (isset($input["service_id"])) {
                foreach ($input["service_id"] as $service_id) {
                    # code...
                    PrescriptionInvestigation::create([
                        "prescription_id" => $prescription->id,
                        "service_id" => $service_id,
                    ]);
                }
            }

            if (isset($input["diagonosis"])) {
                foreach ($input["diagonosis"] as $diagonosis) {
                    # code...
                    PrescriptionDiagonosis::create([
                        "prescription_id" => $prescription->id,
                        "diagonosis_name" => $diagonosis,
                    ]);
                }
            }

            if (isset($input["diagonosis_manual"])) {
                foreach ($input["diagonosis_manual"] as $manual) {
                    PrescriptionDiagonosis::create([
                        "prescription_id" => $prescription->id,
                        "diagonosis_name" => $manual,
                    ]);
                }
            }

            if (isset($input["medicine"])) {
                $dosageArray = json_decode($input["total_dosage"], true);

                foreach ($input["medicine"] as $key => $value) {
                    // check exists for this medicine

                    $exists = Medicine::where(
                        "id",
                        $input["medicine"][$key]
                    )->exists();
                    $PrescriptionItem = [
                        "prescription_id" => $prescription->id,
                        "medicine" => $exists ? $input["medicine"][$key] : null,
                        "medicine_name" => !$exists
                            ? $input["medicine"][$key]
                            : null,
                        "dosage" => $dosageArray[$key],
                        "day" => $input["day"][$key],
                        "time" => $input["time"][$key],
                        "comment" => $input["comment"][$key],
                    ];

                    //dd($PrescriptionItem);

                    PrescriptionMedicineModal::create($PrescriptionItem);
                }
            }

            if (sizeof($documents)) {
                // save documents
                foreach ($documents as $key => $file) {
                    # code...
                    if (
                        isset($input["documents_type_data"]) &&
                        isset($input["documents_type_data"][$key])
                    ) {
                        $doctype = $input["documents_type_data"][$key];
                    } else {
                        $doctype = 1;
                    }
                    StoreImageandDocument(
                        $prescription,
                        $file,
                        false,
                        "s3",
                        Prescription::MEDIACOLLECTION,
                        $doctype
                    );
                }
            }

            if (sizeof($documents_convert)) {
                foreach ($documents_convert as $key => $convertfile) {
                    if (
                        isset($input["documents_type_convert"]) &&
                        isset($input["documents_type_convert"][$key])
                    ) {
                        $doctype = $input["documents_type_convert"][$key];
                    } else {
                        $doctype = 1;
                    }
                    CopyAndStoreImageandDocument(
                        $prescription,
                        $convertfile,
                        false,
                        "s3",
                        Prescription::MEDIACOLLECTION,
                        $doctype,
                        $pdfPath
                    );
                }
            }

            // save recorded vedio and audio

            if (isset($input["audioFile"])) {
                $audiourl = StoreImageandDocument(
                    $prescription,
                    $input["audioFile"],
                    false,
                    "s3",
                    Prescription::PRESCRIPTIONAUDIO,
                    null,
                    true
                );

                Prescription::find($prescription->id)->update([
                    "audio_url" => $audiourl,
                ]);

                Document::create([
                    "title" => "Prescription Audio" . hexdec(uniqid()),
                    "patient_id" => $input["patient_id"],
                    "prescription_id" => $prescription->id,
                    "url_type" => "audio",
                    "uploaded_by" => getLoggedInUser()->id,
                ]);
            }

            if (isset($input["vedioFile"])) {
                $vedio_url = StoreImageandDocument(
                    $prescription,
                    $input["vedioFile"],
                    false,
                    "s3",
                    Prescription::PRESCRIPTIONVEDIO,
                    null,
                    true
                );
                Prescription::find($prescription->id)->update([
                    "vedio_url" => $vedio_url,
                ]);
                Document::create([
                    "title" => "Prescription Vedio" . hexdec(uniqid()),
                    "patient_id" => $input["patient_id"],
                    "prescription_id" => $prescription->id,
                    "url_type" => "vedio",
                    "uploaded_by" => getLoggedInUser()->id,
                ]);
            }

            if (Prescription::DOCTORROLE == $role) {
                // if this opd come from apointment change appointment status to completed

                if ($opd->appointment_id) {
                    Appointment::find($opd->appointment_id)->update([
                        "is_completed" => 1,
                    ]);
                }
                $this->SendPrescriptionMail(
                    $patient_info,
                    $prescription,
                    $doctor_info
                );
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollback();
            throw new UnprocessableEntityHttpException($e);
        }
        return true;
    }

    public function GetNextVisitDate($next_visit_qty, $next_visit_time)
    {
        $currentDate = Carbon::now();
        if ($next_visit_time == 0) {
            // days
            $Later = $currentDate->addDays($next_visit_qty);
        } elseif ($next_visit_time == 1) {
            // month
            $Later = $currentDate->addMonths($next_visit_qty);
        } elseif ($next_visit_time == 2) {
            $Later = $currentDate->addYears($next_visit_qty);
            // year
        } elseif ($next_visit_time == 3) {
            // week
            $Later = $currentDate->addWeeks($next_visit_qty);
        }

        $formattedDate = $Later->toDateString();
        return $formattedDate;
    }

    public function SendPrescriptionMail(
        $patient_info,
        $prescriptionData,
        $doctor_info
    ) {
        $prescriptionRepo = app()->make(PrescriptionRepository::class);
        $id = $prescriptionData->id;
        $data = $this->getSettingList();

        $prescription = $this->getData($id);

        $medicines = $this->getMedicineData($id);

        $investigations = $this->getInvestications($id);

        $diagonosis = $this->getDigonosis($id);

        $hospitalSettingValue = getSettingValue();

        $logo = parse_url(getSuperAdminAppLogoUrl(), PHP_URL_PATH);

        $hospitallogo = parse_url(getLogoUrl(), PHP_URL_PATH);

        $pdf = PDF::loadView(
            "prescriptions.prescription_pdf",
            compact(
                "prescription",
                "medicines",
                "data",
                "logo",
                "diagonosis",
                "investigations",
                "hospitalSettingValue",
                "hospitallogo"
            )
        );

        $fileName =
            "HMSPRESCRIPTION" . $patient_info->patient_unique_id . ".pdf";

        $url = storeS3Storage(
            $patient_info->patientUser,
            $pdf,
            true,
            "s3",
            User::COLLECTION_PATIENTPRESCRIPTION,
            $fileName
        );
        $hospitalSettingValue = getSettingValue();

        $phone_Number = str_replace(
            "+" . $patient_info->patientUser->prefix_code,
            "",
            $patient_info->patientUser->phone
        );
        $wp = $this->WhatsappMessagePrescription(
            [
                "name" =>
                    $patient_info->patientUser->first_name .
                    " " .
                    $patient_info->patientUser->last_name,

                "link" => $url,
                "doctor_name" =>
                    $doctor_info->doctorUser->first_name .
                    " " .
                    $doctor_info->doctorUser->last_name,

                "specialist" => $doctor_info->department
                    ? $doctor_info->department->title
                    : "N/A",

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

                "gst" => isset($hospitalSettingValue["hospital_gst"])
                    ? $hospitalSettingValue["hospital_gst"]["value"]
                    : "",
            ],
            $phone_Number
        );
        if ($patient_info->patientUser->email && CheckOptionsExists("email")) {
            Mail::to($patient_info->patientUser->email)->send(
                new PrescriptionMail(
                    "emails.patient-prescription-mail",
                    "Prescription " .
                        $patient_info->patientUser->first_name .
                        " " .
                        $patient_info->patientUser->last_name,

                    $patient_info->patientUser,

                    $pdf->output()
                )
            );
        }
    }
    public function PrescriptionUpdate($prescription, $input, $role = null)
    {
        // perform nurse document action update

        try {
            DB::beginTransaction();
            $documents = isset($input["documents"]) ? $input["documents"] : [];

            $documents_convert = isset($input["documents_convert"])
                ? $input["documents_convert"]
                : [];

            $pdfPath = "uploads/webcam/pdf/";
            unset($input["token"]);
            unset($input["document_type"]);

            $input["form_status"] = Prescription::DOCTORROLE == $role ? 2 : 1;

            $opd = OpdPatientDepartment::find($input["opd_id"]);
            $doctor_info = Doctor::findOrFail($opd->doctor_id);
            $opd->update(["opd_status" => $input["form_status"]]);

            $input["next_visit_date"] = isset($input["next_visit_qty"])
                ? $this->GetNextVisitDate(
                    $input["next_visit_qty"],
                    $input["next_visit_time"]
                )
                : null;

            // update checkin process
            $prescription->update($input);

            $patient_info = Patient::find($input["patient_id"]);

            if (isset($input["service_id"])) {
                foreach ($input["service_id"] as $service_id) {
                    # code...
                    PrescriptionInvestigation::create([
                        "prescription_id" => $prescription->id,
                        "service_id" => $service_id,
                    ]);
                }
            }

            if (isset($input["diagonosis"])) {
                foreach ($input["diagonosis"] as $diagonosis) {
                    # code...
                    PrescriptionDiagonosis::create([
                        "prescription_id" => $prescription->id,
                        "diagonosis_name" => $diagonosis,
                    ]);
                }
            }

            if (isset($input["diagonosis_manual"])) {
                foreach ($input["diagonosis_manual"] as $manual) {
                    PrescriptionDiagonosis::create([
                        "prescription_id" => $prescription->id,
                        "diagonosis_name" => $manual,
                    ]);
                }
            }
            if (isset($input["medicine"])) {
                $dosageArray = json_decode($input["total_dosage"], true);
                foreach ($input["medicine"] as $key => $value) {
                    // check exists for this medicine

                    $exists = Medicine::where(
                        "id",
                        $input["medicine"][$key]
                    )->exists();
                    $PrescriptionItem = [
                        "prescription_id" => $prescription->id,
                        "medicine" => $exists ? $input["medicine"][$key] : null,
                        "medicine_name" => !$exists
                            ? $input["medicine"][$key]
                            : null,
                        "dosage" => $dosageArray[$key],
                        "day" => $input["day"][$key],
                        "time" => $input["time"][$key],
                        "comment" => $input["comment"][$key],
                    ];
                    PrescriptionMedicineModal::create($PrescriptionItem);
                }
            }

            if (sizeof($documents)) {
                // save documents
                foreach ($documents as $key => $file) {
                    # code...
                    if (
                        isset($input["documents_type_data"]) &&
                        isset($input["documents_type_data"][$key])
                    ) {
                        $doctype = $input["documents_type_data"][$key];
                    } else {
                        $doctype = 1;
                    }
                    StoreImageandDocument(
                        $prescription,
                        $file,
                        false,
                        "s3",
                        Prescription::MEDIACOLLECTION,
                        $doctype
                    );
                }
            }

            if (sizeof($documents_convert)) {
                foreach ($documents_convert as $key => $convertfile) {
                    if (
                        isset($input["documents_type_convert"]) &&
                        isset($input["documents_type_convert"][$key])
                    ) {
                        $doctype = $input["documents_type_convert"][$key];
                    } else {
                        $doctype = 1;
                    }
                    CopyAndStoreImageandDocument(
                        $prescription,
                        $convertfile,
                        false,
                        "s3",
                        Prescription::MEDIACOLLECTION,
                        $doctype,
                        $pdfPath
                    );
                }
            }

            if (isset($input["audioFile"])) {
                $audiourl = StoreImageandDocument(
                    $prescription,
                    $input["audioFile"],
                    false,
                    "s3",
                    Prescription::PRESCRIPTIONAUDIO,
                    null,
                    true
                );

                Prescription::find($prescription->id)->update([
                    "audio_url" => $audiourl,
                ]);

                Document::create([
                    "title" => "Prescription Audio" . hexdec(uniqid()),
                    "patient_id" => $input["patient_id"],
                    "prescription_id" => $prescription->id,
                    "url_type" => "audio",
                    "uploaded_by" => getLoggedInUser()->id,
                ]);
            }

            if (isset($input["vedioFile"])) {
                $vedio_url = StoreImageandDocument(
                    $prescription,
                    $input["vedioFile"],
                    false,
                    "s3",
                    Prescription::PRESCRIPTIONVEDIO,
                    null,
                    true
                );
                Prescription::find($prescription->id)->update([
                    "vedio_url" => $vedio_url,
                ]);

                Document::create([
                    "title" => "Prescription Vedio" . hexdec(uniqid()),
                    "patient_id" => $input["patient_id"],
                    "prescription_id" => $prescription->id,
                    "url_type" => "vedio",
                    "uploaded_by" => getLoggedInUser()->id,
                ]);
            }

            if (Prescription::DOCTORROLE == $role) {
                if ($opd->appointment_id) {
                    Appointment::find($opd->appointment_id)->update([
                        "is_completed" => 1,
                    ]);
                }
                $this->SendPrescriptionMail(
                    $patient_info,
                    $prescription,
                    $doctor_info
                );
            }
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw new UnprocessableEntityHttpException($e->getMessage());
        }
        return true;
    }

    /**
     * @return array
     */
    public function getMedicines(): array
    {
        $data["medicines"] = Medicine::all()
            ->pluck("name", "id")
            ->toArray();

        return $data;
    }

    /**
     * @param  array  $input
     * @param  Model  $prescription
     */
    public function createPrescription(array $input, Model $prescription)
    {
        try {
            if (isset($input["medicine"])) {
                foreach ($input["medicine"] as $key => $value) {
                    $PrescriptionItem = [
                        "prescription_id" => $prescription->id,
                        "medicine" => $input["medicine"][$key],
                        "dosage" => $input["dosage"][$key],
                        "day" => $input["day"][$key],
                        "time" => $input["time"][$key],
                        "comment" => $input["comment"][$key],
                    ];
                    PrescriptionMedicineModal::create($PrescriptionItem);
                }
            }
        } catch (Exception $e) {
            throw new UnprocessableEntityHttpException($e->getMessage());
        }
    }

    /**
     * @param $prescription
     * @param $input
     * @return mixed
     */
    public function prescriptionUpdateDemo($prescription, $input)
    {
        try {
            $prescriptionMedicineArr = \Arr::only(
                $input,
                $this->model->getFillable()
            );
            $prescription->update($prescriptionMedicineArr);
            $prescription->getMedicine()->delete();

            if (!empty($input["medicine"])) {
                foreach ($input["medicine"] as $key => $value) {
                    $PrescriptionItem = [
                        "prescription_id" => $prescription->id,
                        "medicine" => $input["medicine"][$key],
                        "dosage" => $input["dosage"][$key],
                        "day" => $input["day"][$key],
                        "time" => $input["time"][$key],
                        "comment" => $input["comment"][$key],
                    ];
                    PrescriptionMedicineModal::create($PrescriptionItem);
                }
            }
        } catch (Exception $e) {
            throw new UnprocessableEntityHttpException($e->getMessage());
        }

        return $prescription;
    }

    /**
     * @param $id
     * @return array
     */
    public function getData($id)
    {
        $data["prescription"] = Prescription::with(
            "patient",
            "doctor",
            "getMedicine.medicineinfo",
            "getOpd:id,weight,opd_number"
        )->findOrFail($id);
        //        foreach($data['prescription']->getMedicine as $medicine) {
        //            $data['medicine'] = Medicine::where('id', $medicine->medicine)->get();
        //            dump($data['medicine']);
        //        }

        //        $data['prescription_medicine'] = PrescriptionMedicineModal::with('medicines')->where('prescription_id', $id)->get();

        return $data;
    }

    public function getInvestications($id)
    {
        $data = PrescriptionInvestigation::with("services")
            ->where("prescription_id", $id)
            ->get();
        return $data;
    }

    public function getDigonosis($id)
    {
        $data = PrescriptionDiagonosis::where("prescription_id", $id)->get();
        return $data;
    }

    /**
     * @param $id
     * @return array
     */
    public function getMedicineData($id)
    {
        $data["prescription"] = Prescription::with(
            "patient",
            "doctor",
            "getMedicine"
        )->findOrFail($id);

        $medicines = [];
        foreach ($data["prescription"]->getMedicine as $medicine) {
            $data["medicine"] = Medicine::where(
                "id",
                $medicine->medicine
            )->get();
            array_push($medicines, $data["medicine"]);
        }

        return $medicines;
    }

    /**
     * @return array
     */
    public function getSettingList()
    {
        $settings = Setting::pluck("value", "key")->toArray();

        return $settings;
    }
}
