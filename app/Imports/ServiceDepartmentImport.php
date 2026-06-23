<?php

namespace App\Imports;

use App\Models\ServiceDepartment;
use App\Traits\ExcelUploadTrait;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Imports\HeadingRowFormatter;
HeadingRowFormatter::default("none");
class ServiceDepartmentImport implements ToCollection, WithHeadingRow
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
                $lowercaseSearchString = strtolower($value["department_name"]);
                $exists = ServiceDepartment::whereRaw(
                    "LOWER(department_name) = ?",
                    [$lowercaseSearchString]
                )
                    ->where("tenant_id", $this->tenant_id)
                    ->first();

                if (!$exists) {
                    $obj = new ServiceDepartment();
                    $obj->department_name = $value["department_name"];
                    $obj->description = $value["description"];
                    $obj->tenant_id = $this->tenant_id;
                    $obj->save();
                    // do import that Row
                } else {
                    $exists->department_name = $value["department_name"];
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
