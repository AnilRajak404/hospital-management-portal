<?php

namespace App\Jobs;

use App\Imports\ServiceDepartmentImport;
use App\Imports\ServiceMasterimport;
use App\Imports\ServiceTypeImport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;

class ServiceImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public $tenant_id;
    public $file;
    public $filename;
    public $type;

    public function __construct(
        $tenant_id = null,
        $filename = null,
        $type = "servicemaster"
    ) {
        $this->tenant_id = $tenant_id;
        $this->file = storage_path("tmp/uploads/excel_files/" . $filename);
        $this->filename = $filename;
        $this->type = $type;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        \Log::channel("import")->info(
            "enter Import" . Carbon::now()->toDateTimeString()
        );

        \Log::channel("import")->info($this->type);

        try {
            if ($this->type === "department") {
                // service department import

                $data = Excel::import(
                    new ServiceDepartmentImport(
                        $this->filename,
                        $this->tenant_id
                    ),
                    $this->file
                );
            } elseif ($this->type === "type") {
                // service type import

                $data = Excel::import(
                    new ServiceTypeImport($this->filename, $this->tenant_id),
                    $this->file
                );
            } else {
                // service import

                $data = Excel::import(
                    new ServiceMasterimport($this->filename, $this->tenant_id),
                    $this->file
                );
            }
        } catch (\Exception $e) {
            \Log::channel("import")->error("Error importing Excel data: " . $e);
        }
    }
}
