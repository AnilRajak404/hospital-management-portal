<?php

namespace App\Imports;

use App\Models\Brand;
use App\Models\Category;
use App\Models\ServiceDepartment;
use App\Traits\ExcelUploadTrait;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Imports\HeadingRowFormatter;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Illuminate\Contracts\Queue\ShouldQueue;
HeadingRowFormatter::default("none");
class MedicineCategoryBrandImport implements
    ToCollection,
    WithHeadingRow,
    WithChunkReading,
    ShouldQueue
{
    use ExcelUploadTrait;
    public $tries = null;
    /**
     * @param Collection $collection
     */
    public $count;
    public $filename;
    public $tenant_id;
    public $type;
    public function __construct($filename, $tenant_id, $type)
    {
        $this->filename = $filename;
        $this->tenant_id = $tenant_id;
        $this->type = $type;
    }

    public function collection(Collection $rows)
    {
        if ($rows->count()) {
            if ($this->type == "category") {
                foreach ($rows as $key => $value) {
                    ++$this->count;
                    // check This Department Already Exists
                    $lowercaseSearchString = strtolower($value["name"]);
                    $exists = Category::whereRaw("LOWER(name) = ?", [
                        $lowercaseSearchString,
                    ])
                        ->where("tenant_id", $this->tenant_id)
                        ->first();

                    if (!$exists) {
                        $obj = new Category();
                        $obj->name = $value["name"];
                        $obj->tenant_id = $this->tenant_id;
                        $obj->is_active = 1;
                        $obj->save();
                        // do import that Row
                    }
                }
            }

            if ($this->type == "brand") {
                foreach ($rows as $key => $value) {
                    ++$this->count;
                    // check This Department Already Exists
                    $lowercaseSearchString = strtolower($value["name"]);
                    $exists = Brand::whereRaw("LOWER(name) = ?", [
                        $lowercaseSearchString,
                    ])
                        ->where("tenant_id", $this->tenant_id)
                        ->first();

                    if (!$exists) {
                        $obj = new Brand();
                        $obj->name = str_replace('"', "", $value["name"]);
                        $obj->phone = preparePhoneNumber($value, "phone");
                        $obj->tenant_id = $this->tenant_id;

                        $obj->save();
                        // do import that Row
                    }
                }
            }

            $this->cleanExcel($this->filename);
        }
    }
    public function chunkSize(): int
    {
        return 1000;
    }

    public function getcount()
    {
        return $this->count;
    }
}
