<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\MediaFile;
use App\Services\MediaService;
use App\Services\QuotaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MediaController extends Controller
{
    public function __construct(
        protected MediaService $mediaService,
    ) {}

    /**
     * Daftar media milik tenant aktif untuk komponen <x-media-picker>.
     */
    public function apiList(Request $request): JsonResponse
    {
        abort_unless($request->user()?->canAny(['event-access', 'invitation-update', 'media-access']), 403);

        $query = MediaFile::latest();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('file_name', 'like', "%{$search}%");
            });
        }

        if ($type = $request->input('type')) {
            if ($type === 'image') {
                $query->where('mime_type', 'like', 'image/%');
            } elseif ($type === 'video') {
                $query->where('mime_type', 'like', 'video/%');
            } elseif ($type === 'document') {
                $query->where(function ($q) {
                    $q->where('mime_type', 'not like', 'image/%')
                        ->where('mime_type', 'not like', 'video/%');
                });
            }
        }

        return response()->json($query->paginate(24));
    }

    /**
     * Unggah media baru untuk tenant aktif melalui <x-media-picker>.
     */
    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()?->canAny(['event-access', 'invitation-update', 'media-access']), 403);

        $request->validate([
            'file' => [
                'required',
                'file',
                'max:20480',
                'mimes:jpeg,jpg,png,gif,webp,svg,avif,mp3,wav,m4a,aac,ogg,mp4,webm,pdf',
            ],
            'usage' => ['nullable', 'string', 'max:50'],
        ]);

        try {
            app(QuotaService::class)->ensureCanUploadMedia((int) $request->file('file')->getSize());

            $media = $this->mediaService->processAndStore(
                $request->file('file'),
                $request->user()?->id,
                null,
                $request->input('usage', 'general')
            );

            return response()->json([
                'success' => true,
                'media' => $media,
            ], 201);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
