<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\MediaAsset;
use App\Models\MediaFolder;
use App\Models\SystemSetting;
use App\Services\Social\MediaManager;
use App\Services\Social\R2StorageManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MediaLibraryController extends Controller
{
    public const ALLOWED_EXTENSIONS = 'jpg,jpeg,png,webp,gif,avif,mp4,mov,webm,m4v,ogg,ogv';

    protected MediaManager $mediaManager;

    public function __construct(MediaManager $mediaManager)
    {
        $this->mediaManager = $mediaManager;
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', MediaAsset::class);

        $folderId = $request->input('folder_id');
        $folders = MediaFolder::withCount('assets')->orderBy('name')->get();
        $currentFolder = $folderId ? MediaFolder::find($folderId) : null;

        $query = MediaAsset::with(['user', 'folder'])->whereNull('purged_at');

        if ($folderId) {
            $query->where('folder_id', $folderId);
        }

        if ($type = $request->input('type')) {
            if ($type === 'image') {
                $query->where('mime_type', 'like', 'image/%');
            } elseif ($type === 'video') {
                $query->where('mime_type', 'like', 'video/%');
            } elseif ($type === 'reel') {
                $query->where('mime_type', 'like', 'video/%')
                    ->where(function ($q) {
                        $q->whereColumn('height', '>', 'width')
                          ->orWhere('tags', 'like', '%reel%')
                          ->orWhere('tags', 'like', '%short%');
                    });
            }
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('original_name', 'like', "%{$search}%")
                  ->orWhere('alt_text', 'like', "%{$search}%")
                  ->orWhere('tags', 'like', "%{$search}%");
            });
        }

        $sort = $request->input('sort', 'latest');
        match ($sort) {
            'largest' => $query->orderByDesc('file_size'),
            'popular' => $query->orderByDesc('usage_count'),
            'name' => $query->orderBy('original_name'),
            default => $query->latest(),
        };

        $assets = $query->paginate(24)->withQueryString();
        $totalStorageBytes = MediaAsset::whereNull('purged_at')->sum('file_size');
        $totalAssetsCount = MediaAsset::whereNull('purged_at')->count();
        $imageCount = MediaAsset::whereNull('purged_at')->where('mime_type', 'like', 'image/%')->count();
        $videoCount = MediaAsset::whereNull('purged_at')->where('mime_type', 'like', 'video/%')->count();
        $reelCount = MediaAsset::whereNull('purged_at')->where('mime_type', 'like', 'video/%')
            ->where(function ($q) {
                $q->whereColumn('height', '>', 'width')
                  ->orWhere('tags', 'like', '%reel%')
                  ->orWhere('tags', 'like', '%short%');
            })->count();
        $maxUploadSizeMb = max(5, (int) SystemSetting::get('max_upload_size_mb', 100));
        $r2Manager = app(R2StorageManager::class);
        $activeStorageDisk = $r2Manager->getActiveDisk();
        $activeBucketName = $r2Manager->getConfig()['bucket'] ?? '';
        $r2Usage = $r2Manager->getRealtimeUsage(queryRemoteBucket: false);

        return view('media.index', compact(
            'assets',
            'folders',
            'currentFolder',
            'totalStorageBytes',
            'totalAssetsCount',
            'imageCount',
            'videoCount',
            'reelCount',
            'maxUploadSizeMb',
            'activeStorageDisk',
            'activeBucketName',
            'r2Usage'
        ));
    }

    public function upload(Request $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('create', MediaAsset::class);

        $maxMb = max(5, (int) SystemSetting::get('max_upload_size_mb', 100));
        $maxKb = $maxMb * 1024;

        $validated = $request->validate([
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['required', 'file', 'mimes:' . self::ALLOWED_EXTENSIONS, "max:{$maxKb}"],
            'folder_id' => ['nullable', 'exists:media_folders,id'],
            'asset_kind' => ['nullable', 'in:auto,image,video,reel'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'tags' => ['nullable', 'string', 'max:255'],
        ], [
            'files.*.mimes' => 'Supported formats: JPG, PNG, WebP, GIF, AVIF, and MP4, MOV, WebM videos/reels.',
            'files.*.max' => "Each media file may not exceed {$maxMb} MB.",
        ]);

        $folderId = $validated['folder_id'] ?? null;
        $rawTags = !empty($validated['tags'])
            ? array_filter(array_map('trim', preg_split('/[,#\s]+/', $validated['tags'])))
            : [];

        $options = [
            'asset_kind' => $validated['asset_kind'] ?? 'auto',
            'alt_text' => $validated['alt_text'] ?? null,
            'tags' => $rawTags,
        ];

        $storedAssets = [];

        try {
            foreach ($request->file('files') as $file) {
                $asset = $this->mediaManager->storeAsset($file, $folderId ? (int) $folderId : null, null, $options);
                $asset->refresh();
                $storedAssets[] = $asset;

                ActivityLog::create([
                    'user_id' => auth()->id(),
                    'event' => 'media_uploaded',
                    'description' => "Uploaded asset '{$asset->original_name}' ({$asset->formatted_size}).",
                    'subject_type' => MediaAsset::class,
                    'subject_id' => $asset->id,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            }
        } catch (\RuntimeException $e) {
            if ($request->wantsJson() || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->withErrors(['files' => $e->getMessage()]);
        }

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => count($storedAssets) . ' file(s) uploaded cleanly.',
                'assets' => $storedAssets,
            ]);
        }

        return back()->with('success', count($storedAssets) . ' asset(s) uploaded cleanly.');
    }

    /**
     * Receive and reassemble large media uploads cleanly in small HTTP chunks
     * so files larger than PHP's single-POST limit (e.g. 60MB–100MB+) succeed reliably.
     */
    public function uploadChunk(Request $request): JsonResponse
    {
        Gate::authorize('create', MediaAsset::class);

        $maxMb = max(5, (int) SystemSetting::get('max_upload_size_mb', 100));
        $maxBytes = $maxMb * 1024 * 1024;

        $validated = $request->validate([
            'upload_id' => ['required', 'string', 'regex:/^[a-zA-Z0-9_-]{8,64}$/'],
            'chunk_index' => ['required', 'integer', 'min:0', 'max:500'],
            'total_chunks' => ['required', 'integer', 'min:1', 'max:500'],
            'original_name' => ['required', 'string', 'max:255'],
            'mime_type' => ['nullable', 'string', 'max:120'],
            'total_size' => ['required', 'integer', 'min:1', "max:{$maxBytes}"],
            'chunk' => ['required', 'file', 'max:20480'],
            'folder_id' => ['nullable', 'exists:media_folders,id'],
            'asset_kind' => ['nullable', 'in:auto,image,video,reel'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'tags' => ['nullable', 'string', 'max:255'],
        ], [
            'total_size.max' => "File size exceeds the configured {$maxMb} MB studio limit.",
        ]);

        $chunkIndex = (int) $validated['chunk_index'];
        $totalChunks = (int) $validated['total_chunks'];
        if ($chunkIndex >= $totalChunks) {
            return response()->json(['message' => 'Invalid chunk sequence index.'], 422);
        }

        $safeName = basename(str_replace('\\', '/', $validated['original_name']));
        $extension = strtolower(pathinfo($safeName, PATHINFO_EXTENSION));
        $allowedExtensions = explode(',', self::ALLOWED_EXTENSIONS);
        if (!in_array($extension, $allowedExtensions, true)) {
            return response()->json([
                'message' => 'Supported formats: JPG, PNG, WebP, GIF, AVIF, and MP4, MOV, WebM videos/reels.',
            ], 422);
        }

        $sessionKey = auth()->id() . '_' . $validated['upload_id'];
        $chunkRoot = storage_path('app' . DIRECTORY_SEPARATOR . 'chunks');
        File::ensureDirectoryExists($chunkRoot);

        $partPrefix = $chunkRoot . DIRECTORY_SEPARATOR . $sessionKey . '_part_';
        $request->file('chunk')->move($chunkRoot, $sessionKey . '_part_' . $chunkIndex);

        if ($chunkIndex < $totalChunks - 1) {
            return response()->json([
                'success' => true,
                'completed' => false,
                'chunk_index' => $chunkIndex,
            ]);
        }

        $assembledPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sh_chunk_' . $sessionKey . '.' . $extension;
        try {
            $outHandle = fopen($assembledPath, 'wb');
            if (!$outHandle) {
                throw new \RuntimeException('Could not allocate temporary upload stream.');
            }

            try {
                for ($i = 0; $i < $totalChunks; $i++) {
                    $part = $partPrefix . $i;
                    if (!is_file($part)) {
                        return response()->json(['message' => "Missing upload chunk #{$i}."], 422);
                    }
                    $inHandle = fopen($part, 'rb');
                    if ($inHandle) {
                        stream_copy_to_stream($inHandle, $outHandle);
                        fclose($inHandle);
                    }
                    @unlink($part);
                }
            } finally {
                fclose($outHandle);
            }

            clearstatcache(true, $assembledPath);
            $actualSize = filesize($assembledPath) ?: 0;
            if ($actualSize < 1 || $actualSize > $maxBytes) {
                return response()->json([
                    'message' => "Assembled file size exceeds the {$maxMb} MB studio limit.",
                ], 422);
            }

            $detectedMime = @mime_content_type($assembledPath) ?: ($validated['mime_type'] ?? 'application/octet-stream');
            $blockedMimes = ['text/html', 'application/x-httpd-php', 'text/x-php', 'application/javascript', 'text/javascript', 'application/x-dosexec'];
            $headBytes = strtolower(ltrim((string) @file_get_contents($assembledPath, false, null, 0, 128)));
            if (
                in_array(strtolower($detectedMime), $blockedMimes, true) ||
                str_starts_with($headBytes, '<?php') ||
                str_starts_with($headBytes, '<!doctype') ||
                str_starts_with($headBytes, '<html') ||
                str_starts_with($headBytes, '<script')
            ) {
                return response()->json(['message' => 'Unsupported binary content detected.'], 422);
            }

            $uploadedFile = new UploadedFile(
                $assembledPath,
                $safeName,
                $validated['mime_type'] ?: $detectedMime,
                UPLOAD_ERR_OK,
                true
            );

            $folderId = $validated['folder_id'] ?? null;
            $rawTags = !empty($validated['tags'])
                ? array_filter(array_map('trim', preg_split('/[,#\s]+/', $validated['tags'])))
                : [];

            try {
                $asset = $this->mediaManager->storeAsset(
                    $uploadedFile,
                    $folderId ? (int) $folderId : null,
                    null,
                    [
                        'asset_kind' => $validated['asset_kind'] ?? 'auto',
                        'alt_text' => $validated['alt_text'] ?? null,
                        'tags' => $rawTags,
                    ]
                );
            } catch (\RuntimeException $e) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
            $asset->refresh();

            ActivityLog::create([
                'user_id' => auth()->id(),
                'event' => 'media_uploaded',
                'description' => "Uploaded asset '{$asset->original_name}' ({$asset->formatted_size}) via chunked stream.",
                'subject_type' => MediaAsset::class,
                'subject_id' => $asset->id,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return response()->json([
                'success' => true,
                'completed' => true,
                'message' => "Uploaded '{$asset->original_name}' cleanly.",
                'asset' => $asset,
                'assets' => [$asset],
            ]);
        } finally {
            unset($uploadedFile);
            @unlink($assembledPath);
            for ($i = 0; $i < $totalChunks; $i++) {
                @unlink($partPrefix . $i);
            }
        }
    }

    public function update(Request $request, MediaAsset $asset): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $asset);

        $validated = $request->validate([
            'original_name' => ['required', 'string', 'min:1', 'max:180'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'folder_id' => ['nullable', 'exists:media_folders,id'],
            'tags' => ['nullable', 'string', 'max:255'],
            'mark_as_reel' => ['nullable', 'boolean'],
        ]);

        $tags = !empty($validated['tags'])
            ? array_values(array_unique(array_filter(array_map(
                fn ($t) => Str::lower(trim($t)),
                preg_split('/[,#\s]+/', $validated['tags'])
            ))))
            : [];

        if ($request->boolean('mark_as_reel') && !in_array('reel', $tags, true)) {
            $tags[] = 'reel';
        } elseif (!$request->boolean('mark_as_reel')) {
            $tags = array_values(array_diff($tags, ['reel']));
        }

        $asset->update([
            'original_name' => trim($validated['original_name']),
            'alt_text' => isset($validated['alt_text']) ? trim($validated['alt_text']) : null,
            'folder_id' => $validated['folder_id'] ?? null,
            'tags' => !empty($tags) ? $tags : null,
        ]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'asset' => $asset->fresh()]);
        }

        return back()->with('success', "Updated metadata for '{$asset->original_name}'.");
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:move,delete'],
            'asset_ids' => ['required', 'array', 'min:1'],
            'asset_ids.*' => ['integer', 'exists:media_assets,id'],
            'target_folder_id' => ['nullable', 'exists:media_folders,id'],
        ]);

        $assets = MediaAsset::whereIn('id', $validated['asset_ids'])->get();
        $processed = 0;
        $skipped = 0;

        foreach ($assets as $asset) {
            if ($validated['action'] === 'move') {
                Gate::authorize('update', $asset);
                $asset->update(['folder_id' => $validated['target_folder_id'] ?? null]);
                $processed++;
            } else {
                Gate::authorize('delete', $asset);
                $result = $this->mediaManager->deleteAsset($asset);
                $result['success'] ? $processed++ : $skipped++;
            }
        }

        if ($validated['action'] === 'move') {
            return back()->with('success', "Moved {$processed} asset(s) cleanly.");
        }

        $msg = "Removed {$processed} asset(s).";
        if ($skipped > 0) {
            $msg .= " {$skipped} linked asset(s) were kept.";
        }

        return back()->with('success', $msg);
    }

    public function storeFolder(Request $request): RedirectResponse
    {
        Gate::authorize('create', MediaAsset::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:100'],
            'parent_id' => ['nullable', 'exists:media_folders,id'],
        ]);

        $folder = MediaFolder::create([
            'name' => trim($validated['name']),
            'slug' => Str::slug($validated['name']) . '-' . uniqid(),
            'parent_id' => $validated['parent_id'] ?? null,
            'created_by' => auth()->id(),
        ]);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'media_folder_created',
            'description' => "Created media folder '{$folder->name}'.",
            'subject_type' => MediaFolder::class,
            'subject_id' => $folder->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', "Folder '{$folder->name}' created.");
    }

    public function destroy(Request $request, MediaAsset $asset): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $asset);

        $result = $this->mediaManager->deleteAsset($asset);

        if (!$result['success']) {
            if ($request->expectsJson()) {
                return response()->json($result, 422);
            }
            return back()->with('error', $result['message']);
        }

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'media_deleted',
            'description' => "Deleted media asset '{$asset->original_name}'.",
            'subject_type' => MediaAsset::class,
            'subject_id' => $asset->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $result['message']]);
        }

        return back()->with('success', $result['message']);
    }

    public function storageUsage(Request $request, R2StorageManager $r2): JsonResponse
    {
        Gate::authorize('viewAny', MediaAsset::class);

        $live = $request->boolean('live', true);

        return response()->json([
            'success' => true,
            'usage' => $r2->getRealtimeUsage(queryRemoteBucket: $live),
        ]);
    }

    public function jsonList(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', MediaAsset::class);

        $query = MediaAsset::whereNull('purged_at')->latest();

        if ($type = $request->input('type')) {
            if ($type === 'image') {
                $query->where('mime_type', 'like', 'image/%');
            } elseif ($type === 'video') {
                $query->where('mime_type', 'like', 'video/%');
            } elseif ($type === 'reel') {
                $query->where('mime_type', 'like', 'video/%')
                    ->where(function ($q) {
                        $q->whereColumn('height', '>', 'width')
                          ->orWhere('tags', 'like', '%reel%')
                          ->orWhere('tags', 'like', '%short%');
                    });
            }
        }

        if ($folderId = $request->input('folder_id')) {
            $query->where('folder_id', $folderId);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('original_name', 'like', "%{$search}%")
                  ->orWhere('tags', 'like', "%{$search}%");
            });
        }

        return response()->json($query->take(48)->get());
    }
}
