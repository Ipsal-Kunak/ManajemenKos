<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Occupancy;
use Carbon\Carbon;

class InvoiceService
{
    public function generate(string $period): int
    {
        $dueDate = Carbon::createFromFormat('Y-m', $period)->day(10);

        return Occupancy::query()->with('room')->where('status', 'active')->get()->sum(function (Occupancy $occupancy) use ($period, $dueDate): int {
            Invoice::firstOrCreate(['occupancy_id' => $occupancy->id, 'billing_period' => $period], ['tenant_id' => $occupancy->tenant_id, 'invoice_number' => 'INV-'.$period.'-'.$occupancy->id, 'amount' => $occupancy->room->monthly_price, 'due_date' => $dueDate, 'status' => 'unpaid']);

            return 1;
        });
    }
}
