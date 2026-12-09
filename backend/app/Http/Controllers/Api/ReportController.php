<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Room;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function summary(Request $r)
    {
        $period = $r->input('period', now()->format('Y-m'));
        $invoices = Invoice::where('billing_period', $period);
        $total = Room::count();
        $occupied = Room::where('status', 'occupied')->count();

        return ['period' => $period, 'income' => (float) (clone $invoices)->where('status', 'paid')->sum('amount'), 'arrears' => (float) (clone $invoices)->whereIn('status', ['unpaid', 'rejected'])->sum('amount'), 'occupancy_rate' => $total ? round($occupied / $total * 100, 2) : 0];
    }
}
