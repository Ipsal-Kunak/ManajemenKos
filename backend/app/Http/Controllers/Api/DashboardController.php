<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\Invoice;
use App\Models\Room;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function admin()
    {
        return ['rooms' => Room::count(), 'occupied' => Room::where('status', 'occupied')->count(), 'overdue' => Invoice::whereIn('status', ['unpaid', 'rejected'])->whereDate('due_date', '<', today())->count(), 'pending_complaints' => Complaint::where('status', 'new')->count()];
    }

    public function tenant(Request $r)
    {
        return ['unpaid_invoices' => Invoice::where('tenant_id', $r->user()->tenant->id)->whereIn('status', ['unpaid', 'rejected'])->count(), 'pending_complaints' => $r->user()->complaints()->whereIn('status', ['new', 'in_progress'])->count()];
    }
}
