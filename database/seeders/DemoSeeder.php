<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Tenant;
use App\Models\Contact;
use App\Models\Deal;
use Illuminate\Support\Facades\Hash;


class DemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        // 20 companies (tenants)
        for ($i = 1; $i <= 20; $i++) {

            $tenant = Tenant::create([
                'name' => 'Company ' . $i,
                'email' => 'company' . $i . '@test.com',
                'plan' => 'free',
            ]);

            // 每个 tenant 1 user（共20 user）
            $user = User::create([
                'name' => 'User ' . $i,
                'email' => 'user' . $i . '@test.com',
                'password' => Hash::make('password'),
                'tenant_id' => $tenant->id,
            ]);

            // 每个 tenant 5 contacts（总100）
            for ($j = 1; $j <= 5; $j++) {

                $contact = Contact::create([
                    'tenant_id' => $tenant->id,
                    'name' => 'Contact ' . $i . '-' . $j,
                    'email' => 'contact' . $i . $j . '@test.com',
                    'phone' => '01234567' . rand(10, 99),
                ]);

                // 每个 contact 2 deals（总200）
                for ($k = 1; $k <= 2; $k++) {

                    $stages = ['new', 'progress', 'won', 'lost'];

                    Deal::create([
                        'tenant_id' => $tenant->id,
                        'contact_id' => $contact->id,
                        'title' => 'Deal ' . $i . '-' . $j . '-' . $k,
                        'amount' => rand(1000, 10000),
                        'stage' => $stages[array_rand($stages)],
                    ]);
                }
            }
        }
    }
}
