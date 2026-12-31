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
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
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

        if ($search = $request->string('search')->trim()->value()) {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped) {
                $q->where('original_name', 'like', "%{$escaped}%")
                    ->orWhere('alt_text', 'like', "%{$escaped}%")
                    ->orWhere('tags', 'like', "%{$escaped}%");
            });
        }

        $sort = $request->string('sort', 'latest')->trim()->value();
        match ($sort) {
            'largest' => $query->orderByDesc('file_size'),
            'popular' => $query->orderByDesc('usage_count'),
            'name' => $query->orderBy('original_name'),
            default => $query->latest(),
        };

        $assets = $query->paginate(24)->withQueryString();
        $assets->each(fn ($a) => $a->user?->makeHidden(['email', 'phone', 'notification_preferences', 'email_verified_at', 'last_login_at']));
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
            'files.*' => ['required', 'file', 'extensions:'.self::ALLOWED_EXTENSIONS, "max:{$maxKb}"],
            'folder_id' => ['nullable', 'exists:media_folders,id'],
            'asset_kind' => ['nullable', 'in:auto,image,video,reel'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'tags' => ['nullable', 'string', 'max:255'],
        ], [
            'files.*.extensions' => 'Supported formats: JPG, PNG, WebP, GIF, AVIF, and MP4, MOV, WebM videos/reels.',
            'files.*.max' => "Each media file may not exceed {$maxMb} MB.",
        ]);

        $folderId = $validated['folder_id'] ?? null;
        $rawTags = ! empty($validated['tags'])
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
                'message' => count($storedAssets).' file(s) uploaded cleanly.',
                'assets' => $storedAssets,
            ]);
        }

        return back()->with('success', count($storedAssets).' asset(s) uploaded cleanly.');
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
            'upload_id' => ['required', 'string', 'regex:/^[a-zA-Z0-9_-]{8,64}\z/'],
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
        if (! in_array($extension, $allowedExtensions, true)) {
            return response()->json([
                'message' => 'Supported formats: JPG, PNG, WebP, GIF, AVIF, and MP4, MOV, WebM videos/reels.',
            ], 422);
        }

        $sessionKey = auth()->id().'_'.$validated['upload_id'];
        $chunkRoot = storage_path('app'.DIRECTORY_SEPARATOR.'chunks');
        $sessionDir = $chunkRoot.DIRECTORY_SEPARATOR.$sessionKey;
        File::ensureDirectoryExists($sessionDir);

        $chunkFile = $request->file('chunk');
        if (! $chunkFile || ! $chunkFile->isValid()) {
            return response()->json(['message' => 'Uploaded chunk payload is invalid or incomplete.'], 422);
        }

        $partPath = $sessionDir.DIRECTORY_SEPARATOR.'part_'.$chunkIndex;
        $srcHandle = @fopen($chunkFile->getRealPath(), 'rb');
        $dstHandle = @fopen($partPath, 'wb');
        if (! $srcHandle || ! $dstHandle) {
            if (is_resource($srcHandle)) {
                fclose($srcHandle);
            }
            if (is_resource($dstHandle)) {
                fclose($dstHandle);
            }
            throw new \RuntimeException("Unable to store upload chunk #{$chunkIndex}.");
        }
        stream_copy_to_stream($srcHandle, $dstHandle);
        fclose($srcHandle);
        fclose($dstHandle);

        if ($chunkIndex < $totalChunks - 1) {
            $accumulatedBytes = 0;
            foreach (glob($sessionDir.DIRECTORY_SEPARATOR.'part_*') ?: [] as $existingPart) {
                $accumulatedBytes += (int) (@filesize($existingPart) ?: 0);
            }
            if ($accumulatedBytes > $maxBytes) {
                $this->cleanupChunkDirectory($sessionDir);

                return response()->json(['message' => "Uploaded chunks exceed the {$maxMb} MB limit."], 422);
            }

            return response()->json([
                'success' => true,
                'completed' => false,
                'chunk_index' => $chunkIndex,
            ]);
        }

        return Cache::lock('chunk_assemble_'.$sessionKey, 30)->block(10, function () use ($sessionDir, $sessionKey, $totalChunks, $extension, $maxBytes, $maxMb, $validated, $safeName, $request) {
            $assembledPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'sh_chunk_'.$sessionKey.'.'.$extension;
            $shouldCleanupAll = false;

            try {
                $outHandle = @fopen($assembledPath, 'wb');
                if (! $outHandle) {
                    throw new \RuntimeException('Could not allocate temporary upload stream.');
                }

                try {
                    for ($i = 0; $i < $totalChunks; $i++) {
                        $part = $sessionDir.DIRECTORY_SEPARATOR.'part_'.$i;
                        if (! is_file($part)) {
                            return response()->json(['message' => "Missing upload chunk #{$i}."], 422);
                        }
                        $inHandle = @fopen($part, 'rb');
                        if (! $inHandle) {
                            throw new \RuntimeException("Unable to read upload chunk #{$i}.");
                        }
                        stream_copy_to_stream($inHandle, $outHandle);
                        fclose($inHandle);
                    }
                } finally {
                    fclose($outHandle);
                }

                $shouldCleanupAll = true;
                clearstatcache(true, $assembledPath);
                $actualSize = filesize($assembledPath) ?: 0;
                if ($actualSize < 1 || $actualSize > $maxBytes || $actualSize !== (int) $validated['total_size']) {
                    return response()->json([
                        'message' => "Assembled file size ({$actualSize} B) did not match declared upload size or exceeded the {$maxMb} MB studio limit.",
                    ], 422);
                }

                $detectedMime = strtolower((string) (@mime_content_type($assembledPath) ?: 'application/octet-stream'));
                $blockedMimes = [
                    'image/svg+xml', 'text/html', 'text/xml', 'application/xml', 'application/xhtml+xml',
                    'application/javascript', 'text/javascript', 'application/x-httpd-php', 'text/x-php',
                    'application/x-dosexec', 'application/x-executable', 'application/pdf', 'application/zip',
                ];
                $headBytes = strtolower(ltrim((string) @file_get_contents($assembledPath, false, null, 0, 512)));
                if (
                    in_array($detectedMime, $blockedMimes, true) ||
                    str_contains($headBytes, '<?php') ||
                    str_contains($headBytes, '<?=') ||
                    str_contains($headBytes, '<!doctype') ||
                    str_contains($headBytes, '<html') ||
                    str_contains($headBytes, '<script') ||
                    str_contains($headBytes, '<svg') ||
                    str_contains($headBytes, '<?xml')
                ) {
                    return response()->json(['message' => 'Unsupported binary content detected.'], 422);
                }

                $uploadedFile = new UploadedFile(
                    $assembledPath,
                    $safeName,
                    $detectedMime,
                    UPLOAD_ERR_OK,
                    true
                );

                $folderId = $validated['folder_id'] ?? null;
                $rawTags = ! empty($validated['tags'])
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
                if (function_exists('gc_collect_cycles')) {
                    gc_collect_cycles();
                }
                @unlink($assembledPath);
                if ($shouldCleanupAll) {
                    $this->cleanupChunkDirectory($sessionDir);
                }
            }
        });
    }

    /**
     * Remove a temporary chunk session directory cleanly without leaving
     * FilesystemIterator handles behind on Windows filesystems.
     */
    private function cleanupChunkDirectory(string $sessionDir): void
    {
        if (! is_dir($sessionDir)) {
            return;
        }

        $entries = @scandir($sessionDir);
        if (is_array($entries)) {
            foreach ($entries as $entry) {
                if ($entry === '.' || $entry === '..') {
                    continue;
                }
                $child = $sessionDir.DIRECTORY_SEPARATOR.$entry;
                if (is_dir($child) && ! is_link($child)) {
                    $this->cleanupChunkDirectory($child);
                } else {
                    @unlink($child);
                }
            }
        }

        for ($attempt = 0; $attempt < 3; $attempt++) {
            clearstatcache(true, $sessionDir);
            if (! is_dir($sessionDir) || @rmdir($sessionDir)) {
                return;
            }
            if (function_exists('gc_collect_cycles')) {
                gc_collect_cycles();
            }
            usleep(20000);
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

        $tags = ! empty($validated['tags'])
            ? array_values(array_unique(array_filter(array_map(
                fn ($t) => Str::lower(trim($t)),
                preg_split('/[,#\s]+/', $validated['tags'])
            ))))
            : [];

        if ($request->boolean('mark_as_reel') && ! in_array('reel', $tags, true)) {
            $tags[] = 'reel';
        } elseif (! $request->boolean('mark_as_reel')) {
            $tags = array_values(array_diff($tags, ['reel']));
        }

        $asset->update([
            'original_name' => trim($validated['original_name']),
            'alt_text' => isset($validated['alt_text']) ? trim($validated['alt_text']) : null,
            'folder_id' => $validated['folder_id'] ?? null,
            'tags' => ! empty($tags) ? $tags : null,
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
            'slug' => Str::slug($validated['name']).'-'.uniqid(),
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

        if (! $result['success']) {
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

        $live = $request->boolean('live', false) && auth()->user()->hasAnyRole(['Super Admin', 'Admin']);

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

    /**
     * Store an uploaded or frame-captured thumbnail image for an existing MediaAsset (e.g., Video Poster / YouTube Thumbnail).
     */
    public function updateThumbnail(Request $request, MediaAsset $asset): JsonResponse
    {
        Gate::authorize('create', MediaAsset::class);

        $validated = $request->validate([
            'thumbnail' => ['required', 'file', 'extensions:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $file = $validated['thumbnail'];
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        if ($ext === 'jpeg') {
            $ext = 'jpg';
        }

        $r2 = app(R2StorageManager::class);
        $diskName = $asset->disk ?: $r2->getActiveDisk();
        if ($diskName === 'r2') {
            $r2->applyRuntimeConfig();
        }

        $thumbName = 'thumb_'.Str::random(18).'.'.$ext;
        $subDir = trim(dirname((string) $asset->path), '.\\/').'/thumbs';
        $thumbPath = $file->storeAs($subDir, $thumbName, $diskName);
        if (! $thumbPath) {
            return response()->json(['message' => 'Unable to store thumbnail image.'], 500);
        }

        // Also register as a reusable MediaAsset so YouTubeService & Content thumbnail picker can attach it cleanly
        $thumbAsset = $this->mediaManager->storeAsset($file, $asset->folder_id, auth()->id(), [
            'asset_kind' => 'image',
            'tags' => ['video-thumbnail'],
            'disk' => $diskName,
        ]);

        if ($asset->thumbnail_path && $asset->thumbnail_path !== $thumbPath) {
            try {
                Storage::disk($diskName)->delete($asset->thumbnail_path);
            } catch (\Throwable $e) {
            }
        }

        $asset->thumbnail_path = $thumbPath;
        $asset->save();

        return response()->json([
            'success' => true,
            'asset' => $asset->fresh(),
            'thumbnail_asset' => $thumbAsset,
        ]);
    }
}
