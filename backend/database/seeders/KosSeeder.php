<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Complaint;
use App\Models\Invoice;
use App\Models\Occupancy;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

class KosSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(['email' => 'admin@kos.test'], [
            'name' => 'Pemilik Kos', 'password' => 'password', 'role' => 'admin',
        ]);

        $tenantUsers = collect([
            ['name' => 'Bima Santoso', 'email' => 'bima@kos.test', 'identity_number' => '3273010101010001', 'phone' => '081234567890'],
            ['name' => 'Nadia Pratama', 'email' => 'nadia@kos.test', 'identity_number' => '3273010202020002', 'phone' => '081298765432'],
        ])->map(function (array $data): Tenant {
            $user = User::updateOrCreate(['email' => $data['email']], [
                'name' => $data['name'], 'password' => 'password', 'role' => 'tenant',
            ]);

            return Tenant::updateOrCreate(['user_id' => $user->id], [
                'identity_number' => $data['identity_number'], 'phone' => $data['phone'], 'address' => 'Kota Bandung',
            ]);
        });

        $rooms = collect([
            ['number' => 'A-01', 'type' => 'Standard', 'monthly_price' => 1200000, 'facilities' => 'Kasur, lemari, Wi-Fi', 'status' => 'occupied'],
            ['number' => 'A-02', 'type' => 'Standard', 'monthly_price' => 1200000, 'facilities' => 'Kasur, lemari, Wi-Fi', 'status' => 'occupied'],
            ['number' => 'A-03', 'type' => 'Deluxe', 'monthly_price' => 1700000, 'facilities' => 'Kasur, lemari, Wi-Fi, kamar mandi dalam', 'status' => 'available'],
        ])->map(fn (array $data) => Room::updateOrCreate(['number' => $data['number']], $data));

        $occupancies = collect([$rooms[0], $rooms[1]])->zip($tenantUsers)->map(function ($pair) {
            return Occupancy::updateOrCreate(
                ['room_id' => $pair[0]->id, 'tenant_id' => $pair[1]->id, 'status' => 'active'],
                ['check_in_date' => now()->subMonths(2)->startOfMonth()]
            );
        });

        foreach ($occupancies as $occupancy) {
            Invoice::updateOrCreate(['invoice_number' => 'INV-'.$occupancy->id.'-'.now()->format('Ym')], [
                'tenant_id' => $occupancy->tenant_id, 'occupancy_id' => $occupancy->id,
                'billing_period' => now()->format('Y-m'), 'amount' => $occupancy->room->monthly_price,
                'due_date' => now()->startOfMonth()->addDays(9), 'status' => 'unpaid',
            ]);
        }

        Complaint::firstOrCreate(['user_id' => $tenantUsers[0]->user_id, 'title' => 'Lampu kamar redup'], [
            'description' => 'Lampu utama kamar perlu diganti.', 'status' => 'new',
        ]);
        Booking::firstOrCreate(['room_id' => $rooms[2]->id, 'applicant_email' => 'calon@contoh.test'], [
            'applicant_name' => 'Raka Wijaya', 'applicant_phone' => '081200001111',
            'planned_check_in' => now()->addWeek(), 'status' => 'pending',
        ]);
    }
}
