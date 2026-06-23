<?php

namespace Database\Seeders;

use App\Models\BloodBank;
use App\Models\BloodBankSeederModel;
use Illuminate\Database\Seeder;

class BloodBankSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $userTenantId = session('tenant_id', null);
        $tenant_id = $userTenantId != null ? $userTenantId : null;
        $input = [
            ['blood_group' => 'A+', 'remained_bags' => 0,'tenant_id'=>$tenant_id ],
            ['blood_group' => 'A-', 'remained_bags' => 0,'tenant_id'=>$tenant_id],
            ['blood_group' => 'B+', 'remained_bags' => 0,'tenant_id'=>$tenant_id],
            ['blood_group' => 'B-', 'remained_bags' => 0,'tenant_id'=>$tenant_id],
            ['blood_group' => 'AB+', 'remained_bags' => 0,'tenant_id'=>$tenant_id],
            ['blood_group' => 'AB-', 'remained_bags' => 0,'tenant_id'=>$tenant_id],
            ['blood_group' => 'O+', 'remained_bags' => 0,'tenant_id'=>$tenant_id],
            ['blood_group' => 'O-', 'remained_bags' => 0,'tenant_id'=>$tenant_id],
        ];
        

        foreach ($input as $data) {
            BloodBankSeederModel::create($data);
        }
    }
}
