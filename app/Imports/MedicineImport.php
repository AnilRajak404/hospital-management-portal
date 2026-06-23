<?php

namespace App\Imports;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Medicine;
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
class MedicineImport implements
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

    public function __construct($filename, $tenant_id)
    {
        $this->filename = $filename;
        $this->tenant_id = $tenant_id;
    }

    public function collection(Collection $rows)
    {
        ini_set("max_execution_time", 600);

        try {
            if ($rows->count()) {
                foreach ($rows as $key => $value) {
                    ++$this->count;
                    // check This Department Already Exists
                    $lowercasecategoryname = strtolower($value["category"]);
                    $lowercasebrandname = strtolower($value["brand"]);

                    $lowercaseSearchString = strtolower($value["name"]);

                    // check department and service type exists in this hospital

                    $exist_category = Category::whereRaw("LOWER(name) = ?", [
                        $lowercasecategoryname,
                    ])
                        ->where("tenant_id", $this->tenant_id)
                        ->first();

                    $exists_brand = Brand::whereRaw("LOWER(name) = ?", [
                        $lowercasebrandname,
                    ])
                        ->where("tenant_id", $this->tenant_id)
                        ->first();

                    if ($exist_category && $exists_brand) {
                        //check already exists this service

                        $exists = Medicine::whereRaw("LOWER(name) = ?", [
                            $lowercaseSearchString,
                        ])
                            ->where("category_id", $exist_category->id)
                            ->where("brand_id", $exists_brand->id)
                            ->where("tenant_id", $this->tenant_id)
                            ->first();

                        if (!$exists) {
                            $medicine = new Medicine();
                            $medicine->name = str_replace(
                                '"',
                                "",
                                $value["name"]
                            );
                            $medicine->description = $value["description"];
                            $medicine->category_id = $exist_category->id;
                            $medicine->brand_id = $exists_brand->id;
                            $medicine->tenant_id = $this->tenant_id;
                            $medicine->selling_price =
                                $value["selling_price"] ?? 0;
                            $medicine->buying_price =
                                $value["buying_price"] ?? 0;
                            $medicine->salt_composition =
                                $value["salt_composition"] ?? 0;
                            $medicine->side_effects = $value["side_effects"];

                            $medicine->save();
                        }
                        // do the import process
                    }
                }

                $this->cleanExcel($this->filename);
                
            }
        } catch (\Exception $e) {
            \Log::channel("import")->error("error import" . $e->getMessage());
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
