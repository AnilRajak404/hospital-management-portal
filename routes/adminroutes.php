<?php

use App\Http\Controllers\DoctorController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CCavenuPaymentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Landing\LandingScreenController;
use App\Http\Controllers\MedicineController;
use App\Http\Controllers\NurseController;
use App\Http\Controllers\OpdPatientDepartmentController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PrescriptionController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\ServiceDepartmentController;
use App\Http\Controllers\ServiceTypeController;
use Illuminate\Support\Facades\Auth;
Route::middleware("role:Admin|Accountant|Receptionist")->group(function () {
    //service master service department
    Route::get("logs", [
        \Rap2hpoutre\LaravelLogViewer\LogViewerController::class,
        "index",
    ]);
    Route::resource(
        "servicedepartment",
        ServiceDepartmentController::class
    )->parameters([
        "servicedepartments" => "servicesdepartment",
    ]);
    Route::get("servicedepartment", [
        ServiceDepartmentController::class,
        "index",
    ])
        ->name("servicedepartment.index")
        ->middleware("modules");
    Route::post("servicedepartment/{service_department_id}/active-deactive", [
        ServiceDepartmentController::class,
        "activeDeActiveService",
    ]);

    Route::get("export-services-department", [
        ServiceDepartmentController::class,
        "serviceDepartmentExport",
    ])->name("servicesdepartment.excel");

    Route::any("import-services-department", [
        ServiceDepartmentController::class,
        "serviceDepartmentImport",
    ])->name("servicesdepartment.import");

    Route::any("import-medicine-category", [
        CategoryController::class,
        "medicineCategoryImport",
    ])->name("medicinecategory.import");

    Route::any("import-medicine-brand", [
        BrandController::class,
        "medicineBrandImport",
    ])->name("medicinebrand.import");

    Route::any("import-medicine-medicine", [
        MedicineController::class,
        "medicineImport",
    ])->name("Medicine.import");

    //service master service Type

    Route::resource("servicetype", ServiceTypeController::class)->parameters([
        "servicetypes" => "servicestype",
    ]);
    Route::get("servicetype", [ServiceTypeController::class, "index"])
        ->name("servicetype.index")
        ->middleware("modules");
    Route::post("servicetype/{service_type_id}/active-deactive", [
        ServiceTypeController::class,
        "activeDeActiveService",
    ]);

    Route::get("export-services-type", [
        ServiceTypeController::class,
        "serviceTypeExport",
    ])->name("servicestype.excel");

    Route::any("import-services-type", [
        ServiceTypeController::class,
        "serviceTypeImport",
    ])->name("servicestype.import");

    Route::any("import-patients", [
        PatientController::class,
        "patientImport",
    ])->name("patient.import");

    Route::any("import-doctors", [
        DoctorController::class,
        "doctorImport",
    ])->name("doctor.import");

    // service_master

    Route::any("import-services-master", [
        ServiceController::class,
        "serviceMasterImport",
    ])->name("servicesmaster.import");
});

Route::middleware("role:Admin|Doctor|Nurse|Receptionist|Patient")->group(
    function () {
        Route::any("diagonosis-token", [
            PrescriptionController::class,
            "diagonistoken",
        ])->name("diagonis.token");

        Route::any("convert-pdf", [
            PrescriptionController::class,
            "convertToPDFCaptureImage",
        ])->name("convertToPDFCaptureImage");

        Route::any("preview-form", [
            PrescriptionController::class,
            "previewPrescriptionForm",
        ])->name("previewPrescriptionForm");

        Route::post("showprescriptionsdocument", [
            PrescriptionController::class,
            "ShowprescriptionDocument",
        ])->name("ShowprescriptionDocument");
    }
);

Route::get("prescription-download-pdf/{id}", [
    PrescriptionController::class,
    "convertToPDF",
])
    ->name("prescriptions-patient.pdf")
    ->middleware("role:Patient");

Route::middleware(
    "role:Admin|Accountant|Receptionist|Patient|Nurse|Doctor|Super Admin"
)->group(function () {
    Route::get("bill-payment-print/{id}", [
        BillController::class,
        "PrintPaymentBill",
    ])->name("PrintPaymentBill");

    Route::post("menu-favourite", [
        HomeController::class,
        "MenuFavourite",
    ])->name("MenuFavourite");
});

Route::middleware("role:Admin|Accountant|Receptionist|Nurse")->group(
    function () {
        Route::get("patient-opd-details", [
            BillController::class,
            "getPatientOpdDetails",
        ])->name("patient.opd.details");

        Route::post("fetch-bill-services", [
            BillController::class,
            "fetchBillServices",
        ])->name("fetchBillServices");

        Route::get("fetchservices", [
            BillController::class,
            "FetchService",
        ])->name("FetchService");

        Route::get("bill-print/{id}/{type?}", [
            BillController::class,
            "PrintBill",
        ])->name("PrintBill");

        Route::get("opd-ticket/{id}", [
            OpdPatientDepartmentController::class,
            "OpdTicket",
        ])->name("OpdTicket");

        Route::get("bill-cancelation/{id?}", [
            BillController::class,
            "ServiceBillCancel",
        ])->name("ServiceBillCancel");

        Route::get("bill-cancelation-services", [
            BillController::class,
            "FetchServiceForCancel",
        ])->name("FetchServiceForCancel");

        Route::post("bill-cancelation-update/{id}", [
            BillController::class,
            "UpdateServiceBill",
        ])->name("UpdateServiceBill");
    }
);

Route::middleware("role:Admin|Receptionist")->group(function () {
    Route::post("service-favourite", [
        ServiceController::class,
        "MakeFavourite",
    ])->name("servicefavourite");
});

//ccavenue

Route::middleware("role:Admin|Patient|Receptionist|Nurse")->group(function () {
    Route::any("/initiate-payment", [
        CCavenuPaymentController::class,
        "initiatePayment",
    ])->name("initiatePayment");

    Route::any("/initiate-payment-response", [
        CCavenuPaymentController::class,
        "responseHandler",
    ])->name("responseHandler");

    Route::any("/redirect-ccavenue", [
        CCavenuPaymentController::class,
        "redirectccavenue",
    ])->name("redirect-ccavenue");
});

Route::middleware("role:Admin|Doctor|Receptionist|Nurse|Patient")->group(
    function () {
        Route::get("get-doctor-opd-charge", [
            OpdPatientDepartmentController::class,
            "getDoctorOPDCharge",
        ])->name("getDoctor.OPDcharge");

        Route::get("get-medicine-search", [
            MedicineController::class,
            "MedicineSearch",
        ])->name("getmedicine_search");
    }
);

Route::middleware("role:Admin")->group(function () {
    Route::get("get-doctor-documents/{id}", [
        DoctorController::class,
        "getDoctorDocuments",
    ])->name("getDoctorDocuments");

    Route::post("verify-doctor-documents/{id?}", [
        DoctorController::class,
        "verifyDoctorDocuments",
    ]);
});

Route::middleware("role:Nurse")->group(function () {
    Route::get("getopd-token-display", [
        NurseController::class,
        "OpdTokenDisplay",
    ])->name("OpdTokenDisplay");
});

Route::post("get-landind-hospital", [
    LandingScreenController::class,
    "getHospitalList",
])->name("getHospitalList");
