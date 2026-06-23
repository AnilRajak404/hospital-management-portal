<?php

namespace App\Jobs;

use App\Imports\MedicineCategoryBrandImport;
use App\Imports\MedicineImport;
use App\Imports\ServiceDepartmentImport;
use App\Imports\ServiceMasterimport;
use App\Imports\ServiceTypeImport;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Medicine;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Carbon\Carbon;
use Illuminate\Bus\Batchable;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;
class MedicineImportJob implements ShouldQueue
{
    use Dispatchable,
        Batchable,
        InteractsWithQueue,
        Queueable,
        SerializesModels;
    public $tries = null;
    /**
     * Create a new job instance.
     *
     * @return void
     */
    public $tenant_id;
    public $file;
    public $filename;
    public $type;
    public $data;
    public $header;

    public function __construct(
        $tenant_id = null,
        $filename = null,
        $type = "medicine",
        $data = null,
        $header = null
    ) {
        $this->tenant_id = $tenant_id;
        $this->file = storage_path("tmp/uploads/excel_files/" . $filename);
        $this->filename = $filename;
        $this->type = $type;
        $this->data = $data;
        $this->header = $header;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        \Log::channel("import")->info(
            "enter Import medicine" . Carbon::now()->toDateTimeString()
        );

        \Log::channel("import")->info($this->type);

        try {
            if ($this->type === "category") {
                // service department import
                $this->importCategory(
                    $this->data,
                    $this->header,
                    $this->tenant_id
                );
                // $data = Excel::import(
                //     new MedicineCategoryBrandImport(
                //         $this->filename,
                //         $this->tenant_id,
                //         $this->type
                //     ),
                //     $this->file
                // );
            } elseif ($this->type === "brand") {
                // service type import

                $this->importBrand(
                    $this->data,
                    $this->header,
                    $this->tenant_id
                );

                // $data = Excel::import(
                //     new MedicineCategoryBrandImport(
                //         $this->filename,
                //         $this->tenant_id,
                //         $this->type
                //     ),
                //     $this->file
                // );
            } else {
                // service import

                $this->importMedicine(
                    $this->data,
                    $this->header,
                    $this->tenant_id
                );

                // $data = Excel::import(
                //     new MedicineImport($this->filename, $this->tenant_id),
                //     $this->file
                // );
            }
        } catch (\Exception $e) {
            \Log::channel("import")->error("Error importing Excel data: " . $e);
        }
    }

    public function importBrand($data, $header, $tenant_id)
    {
        try {
            foreach ($data as $key => $value) {
                // check This Department Already Exists
                $BrandData = array_combine($header, $value);
                $lowercaseSearchString = strtolower($BrandData["name"]);
                $exists = Brand::whereRaw("LOWER(name) = ?", [
                    $lowercaseSearchString,
                ])
                    ->where("tenant_id", $tenant_id)
                    ->first();

                if (!$exists) {
                    $obj = new Brand();
                    $obj->name = str_replace('"', "", $BrandData["name"]);
                    $obj->phone = preparePhoneNumber($BrandData, "phone");
                    $obj->tenant_id = $tenant_id;

                    $obj->save();
                    // do import that Row
                }
            }
        } catch (\Exception $e) {
            throw new Exception($e->getMessage());
        }
    }

    public function importCategory($data, $header, $tenant_id)
    {
        try {
            foreach ($data as $key => $value) {
                // check This Department Already Exists
                $CategoryData = array_combine($header, $value);
                $lowercaseSearchString = strtolower($CategoryData["name"]);
                $exists = Category::whereRaw("LOWER(name) = ?", [
                    $lowercaseSearchString,
                ])
                    ->where("tenant_id", $tenant_id)
                    ->first();

                if (!$exists) {
                    $obj = new Category();
                    $obj->name = str_replace('"', "", $CategoryData["name"]);
                    $obj->tenant_id = $tenant_id;
                    $obj->is_active = 1;
                    $obj->save();
                    // do import that Row
                }
            }
        } catch (\Exception $e) {
            throw new Exception($e->getMessage());
        }
    }

    public function importMedicine($data, $header, $tenant_id)
    {
        try {
            foreach ($data as $key => $value) {
                // check This Department Already Exists
                $medicineData = array_combine($header, $value);

                $lowercasecategoryname = strtolower($medicineData["category"]);
                $lowercasebrandname = strtolower($medicineData["brand"]);

                $lowercaseSearchString = strtolower($medicineData["name"]);

                // check department and service type exists in this hospital

                $exist_category = Category::whereRaw("LOWER(name) = ?", [
                    $lowercasecategoryname,
                ])
                    ->where("tenant_id", $tenant_id)
                    ->first();

                $exists_brand = Brand::whereRaw("LOWER(name) = ?", [
                    $lowercasebrandname,
                ])
                    ->where("tenant_id", $tenant_id)
                    ->first();

                if ($exist_category && $exists_brand) {
                    //check already exists this service

                    $exists = Medicine::whereRaw("LOWER(name) = ?", [
                        $lowercaseSearchString,
                    ])
                        ->where("category_id", $exist_category->id)
                        ->where("brand_id", $exists_brand->id)
                        ->where("tenant_id", $tenant_id)
                        ->first();

                    if (!$exists) {
                        $medicine = new Medicine();
                        $medicine->name = str_replace(
                            '"',
                            "",
                            $medicineData["name"]
                        );
                        $medicine->description = $medicineData["description"];
                        $medicine->category_id = $exist_category->id;
                        $medicine->brand_id = $exists_brand->id;
                        $medicine->tenant_id = $tenant_id;
                        $medicine->selling_price =
                            $medicineData["selling_price"] ?? 0;
                        $medicine->buying_price =
                            $medicineData["buying_price"] ?? 0;
                        $medicine->salt_composition =
                            $medicineData["salt_composition"] ?? 0;
                        $medicine->side_effects = $medicineData["side_effects"];

                        $medicine->save();
                    }
                    // do the import process
                }
            }
        } catch (\Exception $e) {
            throw new Exception($e->getMessage());
        }
    }

    public function failed(Throwable $exception)
    {
        // Send user notification of failure, etc...
        $errorMessage = $exception->getMessage();

        // Log or handle the error message as needed

        \Log::channel("import")->error("Job failed: " . $errorMessage);
    }
}
