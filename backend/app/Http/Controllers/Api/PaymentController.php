<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function index()
    {
        return PaymentResource::collection(Payment::with('invoice')->latest()->paginate(15));
    }

    public function store(Request $request, Invoice $invoice)
    {
        $data = $request->validate(['amount' => ['required', 'numeric', 'min:1'], 'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048']]);
        abort_unless($request->user()->tenant?->id === $invoice->tenant_id, 403);
        $payment = DB::transaction(function () use ($request, $invoice, $data) {
            $payment = $invoice->payments()->create(['user_id' => $request->user()->id, 'amount' => $data['amount'], 'proof_path' => $data['proof']->store('payments', 'public'), 'status' => 'pending']);
            $invoice->update(['status' => 'pending']);

            return $payment;
        });

        return new PaymentResource($payment);
    }

    public function review(Request $request, Payment $payment)
    {
        $data = $request->validate(['status' => ['required', 'in:approved,rejected'], 'rejection_reason' => ['nullable', 'string']]);
        DB::transaction(function () use ($request, $payment, $data) {
            $payment->update([...$data, 'reviewed_at' => now(), 'reviewed_by' => $request->user()->id]);
            $payment->invoice->update(['status' => $data['status'] === 'approved' ? 'paid' : 'rejected']);
        });

        return new PaymentResource($payment->fresh());
    }
}
