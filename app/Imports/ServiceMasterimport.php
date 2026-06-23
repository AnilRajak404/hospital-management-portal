<?php

namespace App\Imports;

use App\Models\Service;
use App\Models\ServiceDepartment;
use App\Models\ServiceType;
use App\Traits\ExcelUploadTrait;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Imports\HeadingRowFormatter;

HeadingRowFormatter::default("none");
class ServiceMasterimport implements ToCollection, WithHeadingRow
{
    use ExcelUploadTrait;
    /**
     * @param Collection $collection
     */
    public $count;
    public $filename;
    public $tenant_id;
    public function __construct($filename, $tenant_id)
    {
        $this->filename = $filename;
        $this->tenant_id = $tenant_id;
    }

    public function collection(Collection $rows)
    {
        if ($rows->count()) {
            foreach ($rows as $key => $value) {
                ++$this->count;
                // check This Department Already Exists
                $lowercaseDepartmentname = strtolower(
                    $value["service_department"]
                );
                $lowercaseServicetypename = strtolower($value["service_type"]);

                $lowercaseSearchString = strtolower($value["name"]);

                // check department and service type exists in this hospital

                $exist_department = ServiceDepartment::whereRaw(
                    "LOWER(department_name) = ?",
                    [$lowercaseDepartmentname]
                )
                    ->where("tenant_id", $this->tenant_id)
                    ->first();

                $exists_service_type = ServiceType::whereRaw(
                    "LOWER(service_type_name) = ?",
                    [$lowercaseServicetypename]
                )
                    ->where("tenant_id", $this->tenant_id)
                    ->first();

                if ($exist_department && $exists_service_type) {
                    //check already exists this service

                    $exists = Service::whereRaw("LOWER(name) = ?", [
                        $lowercaseSearchString,
                    ])
                        ->where("service_department_id", $exist_department->id)
                        ->where("service_type_id", $exists_service_type->id)
                        ->where("tenant_id", $this->tenant_id)
                        ->first();

                    if (!$exists) {
                        $service = new Service();
                        $service->name = $value["name"];
                        $service->description = $value["description"];
                        $service->service_department_id = $exist_department->id;
                        $service->service_type_id = $exists_service_type->id;
                        $service->tenant_id = $this->tenant_id;
                        $service->status = 1;
                        $service->gst = $value["gst"];
                        $service->rate = $value["rate"];
                        $service->save();
                    } else {
                        $exists->name = $value["name"];
                        $exists->description = $value["description"];
                        $exists->service_department_id = $exist_department->id;
                        $exists->service_type_id = $exists_service_type->id;
                        $exists->tenant_id = $this->tenant_id;
                        $exists->gst = $value["gst"];
                        $exists->status = 1;
                        $exists->rate = $value["rate"];
                        $exists->update();
                    }
                    // do the import process
                }
            }

            $this->cleanExcel($this->filename);
        }
    }

    public function getcount()
    {
        return $this->count;
    }
}
