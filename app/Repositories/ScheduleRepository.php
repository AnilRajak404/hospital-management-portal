<?php

namespace App\Repositories;

use App\Models\Doctor;
use App\Models\HospitalSchedule;
use App\Models\OpdPatientDepartment;
use App\Models\Schedule;
use App\Models\ScheduleDay;
use App\Models\User;
use Arr;
use Auth;
use Carbon\Carbon;
use DB;

/**
 * Class ScheduleRepository
 *
 * @version February 24, 2020, 5:55 am UTC
 */
class ScheduleRepository extends BaseRepository
{
    /**
     * @var array
     */
    protected $fieldSearchable = [
        "available_on",
        "available_from",
        "available_to",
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
        return Schedule::class;
    }

    /**
     * @return array
     */
    public function getData($schedule = null)
    {
        /** @var User $user */
        $user = Auth::user();
        $data = [];
        $query = null;
        /** @var Doctor $doctors */
        if (
            request()
                ->route()
                ->getName() != "schedules.edit"
        ) {
            $query = Doctor::with("doctorUser")
                ->withCount("schedules")
                ->having("schedules_count", "==", 0);
        } else {
            $query = Doctor::with("doctorUser");
        }

        if ($user->hasRole("Doctor")) {
            $query->where("user_id", $user->id);
        }

        if ($schedule) {
            $doctors = $query
                ->where("id", $schedule->doctor_id)
                ->get()
                ->where("doctorUser.status", "=", 1)
                ->pluck("doctorUser.full_name", "id")
                ->sort();
        } else {
            $doctors = $query
                ->get()
                ->where("doctorUser.status", "=", 1)
                ->pluck("doctorUser.full_name", "id")
                ->sort();
        }

        $data["doctors"] = $doctors;
        $data["hospitalSchedule"] = HospitalSchedule::get()->toArray();
        $data["availableOn"] = Schedule::days;

        return $data;
    }

    /**
     * @param  array  $input
     * @return array
     */
    public function prepareInputForScheduleDayItem($input)
    {
        $items = []; //online

        $offline_items = []; //offline

        foreach ($input as $key => $data) {
            if (isset($data["online"])) {
                foreach ($data["online"] as $index => $value) {
                    $items[$index][$key] = $value;
                    $items[$index]["type"] = 1;
                }
            }
            if (isset($data["offline"])) {
                foreach ($data["offline"] as $index => $value) {
                    $offline_items[$index][$key] = $value;
                    $offline_items[$index]["type"] = 2;
                }
            }
        }

        return [$items, $offline_items];
    }
    public function prepareInputForScheduleDayItemApi(
        $input,
        $requestInput = []
    ) {
        $items = []; //online

        $offline_items = []; //offline

        foreach ($input as $key => $data) {
            if ($requestInput["type"] == "online") {
                foreach ($data as $index => $value) {
                    $items[$index][$key] = $value;
                    $items[$index]["type"] = 1;
                }
            }
            if ($requestInput["type"] == "offline") {
                foreach ($data as $index => $value) {
                    $offline_items[$index][$key] = $value;
                    $offline_items[$index]["type"] = 2;
                }
            }
        }

        return [$items, $offline_items];
    }

    /**
     * @param  array  $input
     * @return bool
     */
    public function store($input)
    {
        $schedule = Schedule::create($input);

        $scheduleDayArray = Arr::only($input, [
            "available_on",
            "available_from",
            "available_to",
            "break_from",
            "break_to",
            "token_handle",
            "is_available",
        ]);

        [$online, $offline] = $this->prepareInputForScheduleDayItem(
            $scheduleDayArray
        );

        if (sizeof($online) > 0) {
            foreach ($online as $key => $data) {
                $data["doctor_id"] = $input["doctor_id"];
                $data["schedule_id"] = $schedule->id;
                $scheduleDay = ScheduleDay::create($data);
            }
        }
        if (sizeof($offline) > 0) {
            foreach ($offline as $key => $data) {
                $data["doctor_id"] = $input["doctor_id"];
                $data["schedule_id"] = $schedule->id;
                $scheduleDay = ScheduleDay::create($data);
            }
        }

        return true;
    }

    public function storeApi($input)
    {
        $schedule = new Schedule();
        $schedule->doctor_id = $input["doctor_id"];
        $schedule->per_patient_time = $input["per_patient_time"];
        $schedule->tenant_id = $input["tenant_id"];
        $schedule->saveQuietly();

        $scheduleDayArray = Arr::only($input, [
            "available_on",
            "available_from",
            "available_to",
            "break_from",
            "break_to",
            "token_handle",
        ]);

        [$online, $offline] = $this->prepareInputForScheduleDayItemApi(
            $scheduleDayArray,
            $input
        );

        if (sizeof($online) > 0) {
            foreach ($online as $key => $data) {
                $data["doctor_id"] = $input["doctor_id"];
                $data["schedule_id"] = $schedule->id;
                $scheduleDay = ScheduleDay::create($data);
            }
        }
        if (sizeof($offline) > 0) {
            foreach ($offline as $key => $data) {
                $data["doctor_id"] = $input["doctor_id"];
                $data["schedule_id"] = $schedule->id;
                $scheduleDay = ScheduleDay::create($data);
            }
        }

        return true;
    }

    /**
     * @param  array  $input
     * @param  int  $id
     * @return bool
     */
    public function update($input, $id)
    {
        $schedule = Schedule::findOrFail($id);

        $schedule->update($input);

        $schedule->touch();

        $scheduleDayArray = Arr::only($input, [
            "available_on",
            "available_from",
            "available_to",
            "break_from",
            "break_to",
            "token_handle",
            "is_available",
        ]);
        [$online, $offline] = $this->prepareInputForScheduleDayItem(
            $scheduleDayArray
        );

        if (sizeof($online) > 0) {
            foreach ($online as $key => $data) {
                $scheduleDay = ScheduleDay::whereScheduleId($id)
                    ->where("available_on", $data["available_on"])
                    ->where("type", 1);
                $data["doctor_id"] = $input["doctor_id"];
                $data["schedule_id"] = $schedule->id;
                $scheduleDay->update($data);
            }
        }
        if (sizeof($offline) > 0) {
            foreach ($offline as $key => $data) {
                $scheduleDay = ScheduleDay::whereScheduleId($id)
                    ->where("available_on", $data["available_on"])
                    ->where("type", 2);
                $data["doctor_id"] = $input["doctor_id"];
                $data["schedule_id"] = $schedule->id;
                $scheduleDay->update($data);
            }
        }

        return true;
    }

    /**
     * @param  array  $input
     * @return ScheduleDay
     */
    public function getDoctorSchedule($input)
    {
        /** @var ScheduleDay $scheduleDay */
        $data["scheduleDay"] = ScheduleDay::where(
            "doctor_id",
            $input["doctor_id"]
        )
            ->Where("available_on", $input["day_name"])
            ->where("type", 2)
            ->where("is_available", 1)
            ->get();

        $data["perPatientTime"] = Schedule::whereDoctorId(
            $input["doctor_id"]
        )->get();

        // check selected date doctor token available or not

        $carbonDate = Carbon::parse($input["opd_date"]);
        $dayOfWeek = $carbonDate->format("l");

        $schedule = Schedule::where("doctor_id", $input["doctor_id"])->first();

        if (!$schedule) {
            $data["errormessage"] = "Schedule Not Yet Added";
            $data["error"] = true;
            return $data;
        }

        $schedule_current_day = $schedule->scheduleDays
            ->where("available_on", $dayOfWeek)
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

        if ($schedule_current_day->token_handle == 0) {
            $data["errormessage"] =
                "Doctor Available Today But Not Handle Any Tokens";
            $data["error"] = true;
        }
        if ($last_record) {
            // dd($last_record);
            if (
                $last_record->token_number ==
                $schedule_current_day->token_handle
            ) {
                $data["errormessage"] = "No Tokens Available For This Day";
                $data["error"] = true;
            }
        } else {
            $data["errormessage"] = "";
            $data["error"] = false;
        }

        return $data;
    }
}
