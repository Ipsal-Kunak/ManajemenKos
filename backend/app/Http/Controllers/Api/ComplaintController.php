<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ComplaintResource;
use App\Models\Complaint;
use Illuminate\Http\Request;

class ComplaintController extends Controller
{
    public function index()
    {
        return ComplaintResource::collection(Complaint::latest()->paginate(15));
    }

    public function mine(Request $r)
    {
        return ComplaintResource::collection($r->user()->complaints()->latest()->paginate(15));
    }

    public function store(Request $r)
    {
        $d = $r->validate(['title' => ['required', 'string', 'max:255'], 'description' => ['required', 'string']]);

        return new ComplaintResource($r->user()->complaints()->create($d));
    }

    public function update(Request $r, Complaint $complaint)
    {
        $d = $r->validate(['status' => ['required', 'in:new,in_progress,completed'], 'admin_response' => ['nullable', 'string']]);
        if ($d['status'] === 'completed') {
            $d['resolved_at'] = now();
        } $complaint->update($d);

        return new ComplaintResource($complaint);
    }
}
