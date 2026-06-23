<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Doctor\DoctorController;
use App\Http\Controllers\Api\Abdm\AbdmController;

use App\Http\Controllers\Api\Patient\AppointmentController;
use App\Http\Controllers\Api\Patient\DashboardController;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware("auth:api")->get("/user", function (Request $request) {
    return $request->user();
});

//patient
Route::middleware("auth:sanctum")->group(function () {
    Route::get("/user", [AuthController::class, "Getuser"]);
    Route::post("/profileupdate", [AuthController::class, "ProfileUpdate"]);
    Route::post("/fetchhospital", [
        DashboardController::class,
        "fetchNearbyHospital",
    ]);

    // patient appointment for opd
    Route::post("/bookappointment", [
        AppointmentController::class,
        "BookAppointment",
    ]);

    Route::post("/getappointmentslot", [
        AppointmentController::class,
        "GetAppointemntSlot",
    ]);
    Route::post("/checkuserexists", [
        AppointmentController::class,
        "CheckAppointmentuserExists",
    ]);

    Route::post("/makeappointment", [
        AppointmentController::class,
        "MakeAppointment",
    ]);

    // patient add members

    Route::post("/addmember", [DashboardController::class, "Addmembers"])->name(
        "Addmembers"
    );

    Route::get("/fetchmembers", [
        DashboardController::class,
        "FetchMembers",
    ])->name("FetchMembers");

    Route::post("/getappointments", [
        AppointmentController::class,
        "getAppointments",
    ]);

    // get prescription patient records
    Route::post("/getprescriptionhospital", [
        AppointmentController::class,
        "GetPrescriptionHospital",
    ]);

    Route::post("/getprescription", [
        AppointmentController::class,
        "FetchPrescription",
    ]);

    Route::post("/getsingleprescription", [
        AppointmentController::class,
        "FetchSinglePrescription",
    ]);

    Route::get("/getbloodgroups", [
        DashboardController::class,
        "GetBloodgroups",
    ])->name("getbloodgroups");

    Route::get("/getdocumenttype/{tenant_id?}", [
        AppointmentController::class,
        "Getdocumenttype",
    ])->name("getdocumenttype");

    Route::get("/documentlist/{tenant_id?}/{patient_user_id?}", [
        AppointmentController::class,
        "GetdocumentList",
    ])->name("GetdocumentList");

    Route::post("/uploaddocument", [
        AppointmentController::class,
        "PostDocument",
    ])->name("PostDocument");
});

//doctor

Route::middleware("auth:sanctum")->group(function () {
    Route::post("/configureavailability", [
        DoctorController::class,
        "ConfigureAvailability",
    ]);

    Route::get("/getschedule/{type?}", [
        DoctorController::class,
        "getSchedule",
    ]);

    Route::post("/configureaconsultation", [
        DoctorController::class,
        "ConfigureConsultation",
    ]);

    Route::get("/consultationfee", [
        DoctorController::class,
        "ConfigureConsultation",
    ]);

    Route::get("/doctorappointments", [
        DoctorController::class,
        "DoctorAppointments",
    ]);
});
Route::middleware("check_tenant_exists")->group(function () {
    Route::post("/registrationotp", [AuthController::class, "RegistrationOtp"]);
    Route::post("/otpverification", [AuthController::class, "OtpVerification"]);
    Route::post("/confirmregistration", [
        AuthController::class,
        "Confirmregistration",
    ]);
    Route::get("/getdoctordepartment", [
        AuthController::class,
        "GetDoctorDepartment",
    ]);
    Route::post("/confirmregistration/doctor", [
        AuthController::class,
        "ConfirmregistrationDoctor",
    ]);
    Route::post("/login", [AuthController::class, "Loginuser"]);
    Route::post("/logout", [AuthController::class, "logout"]);
});



Route::post('v0.5/sessions',[AbdmController::class,'getToken']);
Route::get('get-m1-v3',[AbdmController::class,'index']);

//ABHA ADDRESS CREATION BY AADHAAR
Route::post('v3/enrollment/request/otp',[AbdmController::class,'generateOtp']); 
Route::post('v3/enrollment/enrol/byAadhaar',[AbdmController::class,'verifyOtp']);
Route::post('v3/enrollment/auth/byAbdm',[AbdmController::class,'verifyMobileOtp']);
Route::get('v3/enrollment/enrol/suggestion',[AbdmController::class,'getSuggestion']);
Route::post('v3/enrollment/enrol/abha-address',[AbdmController::class,'createAbhaAddress']);
Route::post('v3/profile/login/request/otp',[AbdmController::class,'generateOtpByProfile']);
Route::post('v3/profile/login/verify', [AbdmController::class, 'verifyOtpByProfile']);
Route::post('v3/profile/login/search',[AbdmController::class,'searchAbhaNumber']);
Route::post('v1.0/patients/profile/share',[AbdmController::class,'shareProfile']);
Route::post('v2/search/searchByHealthId',[AbdmController::class,'searchByHealthId']);
Route::post('v1/search/searchByHealthId',[AbdmController::class,'searchByHealthIdV1']);
Route::post('v1/auth/init',[AbdmController::class,'generateMobileOtpV1']);
Route::post('v1/auth/confirmWithMobileOTP',[AbdmController::class,'confirmOtp']);
Route::post('v1/auth/confirmWithAadhaarOtp',[AbdmController::class,'confirmAadhaarOtp']);
Route::get('v1/account/profile',[AbdmController::class,'getProfileDetails']);
Route::get('v3/profile/account',[AbdmController::class,'getAccountProfileV3']);
Route::get('v3/profile/account/abha-card',[AbdmController::class,'v3ProfileAbhaCard']);
Route::get('v1/account/getPngCard',[AbdmController::class,'getAbhaCardImage']);
Route::post('v3/profile/login/verify/user',[AbdmController::class,'verifyUser']);
  