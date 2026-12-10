<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MediaFile;
use App\Services\MediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MediaController extends Controller
{
    public function __construct(
        protected MediaService $mediaService
    ) {}

    /**
     * Display a listing of the media library files.
     */
    public function index(Request $request): View
    {
        $query = MediaFile::with('user')->latest();

        // Search by name or filename or alt_text
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('file_name', 'like', "%{$search}%")
                    ->orWhere('alt_text', 'like', "%{$search}%");
            });
        }

        // Filter by disk (r2 / public)
        if ($disk = $request->input('disk')) {
            $query->where('disk', $disk);
        }

        // Filter by date
        if ($dateFilter = $request->input('date')) {
            if ($dateFilter === 'this_month') {
                $query->whereMonth('created_at', now()->month)
                    ->whereYear('created_at', now()->year);
            } elseif ($dateFilter === 'last_month') {
                $query->whereMonth('created_at', now()->subMonth()->month)
                    ->whereYear('created_at', now()->subMonth()->year);
            } elseif ($dateFilter === 'this_year') {
                $query->whereYear('created_at', now()->year);
            }
        }

        // Filter by type (image / video / document)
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

        $viewMode = $request->input('view', 'grid');
        $perPage = $viewMode === 'grid' ? 24 : 15;
        $mediaFiles = $query->paginate($perPage)->withQueryString();

        // Total stats and category breakdown
        $totalCount = MediaFile::count();
        $totalBytes = MediaFile::sum('size');
        $totalSizeFormatted = $this->formatBytes($totalBytes);

        $imageCount = MediaFile::where('mime_type', 'like', 'image/%')->count();
        $videoCount = MediaFile::where('mime_type', 'like', 'video/%')->count();
        $documentCount = MediaFile::where('mime_type', 'not like', 'image/%')
            ->where('mime_type', 'not like', 'video/%')
            ->count();

        $activeType = $request->input('type');
        $storageInfo = $this->mediaService->getStorageInfo();

        return view('admin.media.index', compact(
            'mediaFiles',
            'viewMode',
            'totalCount',
            'totalSizeFormatted',
            'storageInfo',
            'imageCount',
            'videoCount',
            'documentCount',
            'activeType'
        ));
    }

    /**
     * API endpoint to list media files for modal pickers (AJAX).
     */
    public function apiList(Request $request): JsonResponse
    {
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

        $mediaFiles = $query->paginate(18);

        return response()->json([
            'data' => $mediaFiles->items(),
            'current_page' => $mediaFiles->currentPage(),
            'last_page' => $mediaFiles->lastPage(),
            'total' => $mediaFiles->total(),
            'has_more' => $mediaFiles->hasMorePages(),
        ]);
    }

    /**
     * Store a newly uploaded media file (single or batch).
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        if (! $user->hasRole('super-admin') && ! $user->can('media-create')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengunggah berkas media.');
        }

        $uploadedFiles = [];
        if ($request->hasFile('file')) {
            $uploadedFiles[] = $request->file('file');
        } elseif ($request->hasFile('files')) {
            $uploadedFiles = $request->file('files');
        }

        if (empty($uploadedFiles)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Tidak ada berkas yang diunggah.'], 422);
            }

            return back()->with('error', 'Tidak ada berkas yang diunggah.');
        }

        // Validate each file against specific category limits:
        // Gambar: 10MB | Video: 100MB | Dokumen: 10MB
        $errors = [];
        foreach ($uploadedFiles as $file) {
            $category = $this->mediaService->detectCategory($file);
            $fileName = $file->getClientOriginalName();

            if (! $category) {
                $errors[] = "Berkas '{$fileName}' memiliki format yang tidak didukung. Format yang diizinkan: Gambar (maks 10MB), Video (maks 100MB), atau Dokumen (maks 10MB).";

                continue;
            }

            $sizeInBytes = $file->getSize();
            $maxBytes = $this->mediaService->getMaxBytesForCategory($category);

            if ($sizeInBytes > $maxBytes) {
                $limitLabel = $category === 'video' ? '100MB' : '10MB';
                $categoryLabel = match ($category) {
                    'image' => 'gambar',
                    'video' => 'video',
                    default => 'dokumen',
                };
                $errors[] = "Ukuran berkas {$categoryLabel} '{$fileName}' melebihi batas maksimal {$limitLabel}.";
            }
        }

        if (! empty($errors)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => implode(' ', $errors),
                    'errors' => ['files' => $errors, 'file' => $errors],
                ], 422);
            }

            return back()->with('error', implode(' ', $errors))->withErrors(['files' => $errors, 'file' => $errors]);
        }

        $createdMedia = [];
        $userId = auth()->id();

        foreach ($uploadedFiles as $file) {
            try {
                $media = $this->mediaService->processAndStore($file, $userId);
                $createdMedia[] = $media;
            } catch (\Throwable $e) {
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => 'Gagal mengunggah: '.$e->getMessage()], 500);
                }

                return back()->with('error', 'Gagal memproses berkas: '.$e->getMessage());
            }
        }

        $count = count($createdMedia);
        $successMessage = "{$count} berkas berhasil diunggah ke Media Library.";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $successMessage,
                'media' => $count === 1 ? $createdMedia[0] : $createdMedia,
            ]);
        }

        return redirect()->route('admin.media.index')->with('success', $successMessage);
    }

    /**
     * Display the specified media details (JSON).
     */
    public function show(MediaFile $medium): JsonResponse
    {
        $medium->load('user');

        return response()->json($medium);
    }

    /**
     * Update media metadata (title and alt text).
     */
    public function update(Request $request, MediaFile $medium): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'alt_text' => 'nullable|string|max:255',
        ]);

        $medium->update($validated);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Data gambar berhasil diperbarui.',
                'media' => $medium,
            ]);
        }

        return back()->with('success', 'Data media berhasil diperbarui.');
    }

    /**
     * Remove the specified media from storage.
     */
    public function destroy(Request $request, MediaFile $medium): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        if (! $user->hasRole('super-admin') && ! $user->can('media-delete')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus berkas media.');
        }

        $this->mediaService->delete($medium);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Gambar berhasil dihapus dari perpustakaan media.',
            ]);
        }

        return redirect()->route('admin.media.index')
            ->with('success', 'Gambar berhasil dihapus dari perpustakaan media.');
    }

    /**
     * Remove multiple media items.
     */
    public function bulkDestroy(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        if (! $user->hasRole('super-admin') && ! $user->can('media-delete')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus berkas media.');
        }

        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:media_files,id',
        ]);

        $count = 0;
        foreach ($request->input('ids') as $id) {
            $media = MediaFile::find($id);
            if ($media) {
                $this->mediaService->delete($media);
                $count++;
            }
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "{$count} gambar berhasil dihapus.",
            ]);
        }

        return redirect()->route('admin.media.index')
            ->with('success', "{$count} gambar berhasil dihapus.");
    }

    /**
     * Helper to format bytes into readable string.
     */
    protected function formatBytes(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2).' GB';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    }
}
