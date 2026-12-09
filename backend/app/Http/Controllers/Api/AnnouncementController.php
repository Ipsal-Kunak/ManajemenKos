<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function index(): JsonResponse
    {
        $announcements = Announcement::with('user:id,name')
            ->orderByDesc('is_pinned')
            ->latest()
            ->get();

        return response()->json(['data' => $announcements]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'category' => ['required', 'in:info,warning,event'],
            'is_pinned' => ['boolean'],
        ]);

        $announcement = $request->user()->announcements()->create($data);

        return response()->json([
            'message' => 'Pengumuman berhasil diterbitkan.',
            'data' => $announcement->load('user:id,name'),
        ], 201);
    }

    public function update(Request $request, Announcement $announcement): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'content' => ['sometimes', 'string'],
            'category' => ['sometimes', 'in:info,warning,event'],
            'is_pinned' => ['sometimes', 'boolean'],
        ]);

        $announcement->update($data);

        return response()->json([
            'message' => 'Pengumuman berhasil diperbarui.',
            'data' => $announcement->fresh('user:id,name'),
        ]);
    }

    public function destroy(Announcement $announcement): JsonResponse
    {
        $announcement->delete();

        return response()->json(['message' => 'Pengumuman berhasil dihapus.']);
    }
}
