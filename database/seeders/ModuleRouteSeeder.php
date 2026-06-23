<?php

namespace Database\Seeders;

use App\Models\Module;
use App\Models\UserTenant;
use Illuminate\Database\Seeder;
use DB;

class ModuleRouteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */

   


    public function run()
    {

        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        $input = [
            [
                "name" => "Services Department",
                "is_active" => 1,
                "route" => "servicedepartment.index",
                "tenant_id" => null,
            ],
            [
                "name" => "Services Type",
                "is_active" => 1,
                "route" => "servicetype.index",
                "tenant_id" => null,
            ],

             [
                "name" => "Gallery List",
                "is_active" => 1,
                "route" => "galleries.index",
                "tenant_id" => null,
            ],
        ];
		
		
		 
		/* $input = [
            [
                "name" => "Gallery List",
                "is_active" => 1,
                "route" => "galleries.index",
                "tenant_id" => null,
            ],
        ];
        */
		
		 
		 

        // get All Previous tenatids;

        $usertenant = UserTenant::get();

        foreach ($usertenant as $tenant) {
            foreach ($input as $data) {
                $module = Module::whereName($data["name"])
                    ->whereTenantId($tenant->tenant_id)
                    ->first();
                if ($module) {
                    $module->update(["route" => $data["route"]]);
                } else {
                    Module::create([
                        "name" => $data["name"],
                        "is_active" => 1,
                        "route" => $data["route"],
                        "tenant_id" => $tenant->tenant_id,
                    ]);
                }
            }
        }

        foreach ($input as $data) {
            $module = Module::whereName($data["name"])->first();
            if ($module) {
                $module->update(["route" => $data["route"]]);
            } else {
                Module::create([
                    "name" => $data["name"],
                    "is_active" => 1,
                    "route" => $data["route"],
                    "tenant_id" => null,
                ]);
            }
        }

        
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    }

   
}
