<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Services\InvoiceService;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function index()
    {
        return InvoiceResource::collection(Invoice::with(['tenant.user', 'tenant.activeOccupancy.room', 'payments'])->latest()->paginate(15));
    }

    public function mine(Request $request)
    {
        return InvoiceResource::collection(Invoice::with(['tenant.user', 'tenant.activeOccupancy.room', 'payments'])->where('tenant_id', $request->user()->tenant->id)->latest()->paginate(15));
    }

    public function generate(Request $request, InvoiceService $service)
    {
        $data = $request->validate(['period' => ['required', 'date_format:Y-m']]);

        return response()->json(['message' => 'Tagihan berhasil diproses.', 'processed' => $service->generate($data['period'])]);
    }
}
