<?php

namespace App\Imports;

use App\Models\ServiceDepartment;
use App\Models\ServiceType;
use App\Traits\ExcelUploadTrait;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Imports\HeadingRowFormatter;
HeadingRowFormatter::default("none");

class ServiceTypeImport implements ToCollection, WithHeadingRow
{
    /**
     * @param Collection $collection
     */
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
                $lowercaseSearchString = strtolower(
                    $value["service_type_name"]
                );
                $exists = ServiceType::whereRaw(
                    "LOWER(service_type_name) = ?",
                    [$lowercaseSearchString]
                )
                    ->where("tenant_id", $this->tenant_id)
                    ->first();

                if (!$exists) {
                    $obj = new ServiceType();
                    $obj->service_type_name = $value["service_type_name"];
                    $obj->description = $value["description"];
                    $obj->tenant_id = $this->tenant_id;
                    $obj->save();
                    // do import that Row
                } else {
                    $exists->service_type_name = $value["service_type_name"];
                    $exists->description = $value["description"];
                    $exists->tenant_id = $this->tenant_id;
                    $exists->update();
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
