<?php

namespace App\Services\Social;

use App\Models\MediaAsset;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

class MediaProcessor
{
    protected ?string $cachedBinary = null;

    protected bool $binaryChecked = false;

    /**
     * Resolve an installed FFmpeg binary on disk or PATH.
     */
    public function binaryPath(): ?string
    {
        if (! config('services.ffmpeg.enabled', true)) {
            return null;
        }

        if ($this->binaryChecked) {
            return $this->cachedBinary;
        }

        $this->binaryChecked = true;
        $configured = trim((string) config('services.ffmpeg.bin', 'ffmpeg'));
        if ($configured === '') {
            return null;
        }

        if (str_contains($configured, DIRECTORY_SEPARATOR) || str_contains($configured, '/')) {
            $this->cachedBinary = (@is_file($configured) && (PHP_OS_FAMILY === 'Windows' || @is_executable($configured)))
                ? $configured
                : null;

            return $this->cachedBinary;
        }

        $pathEnv = (string) (getenv('PATH') ?: ($_SERVER['PATH'] ?? ''));
        $isWindows = PHP_OS_FAMILY === 'Windows';
        $candidates = [$configured];
        if ($isWindows && ! str_ends_with(strtolower($configured), '.exe')) {
            $candidates[] = $configured.'.exe';
        }

        foreach (array_filter(explode(PATH_SEPARATOR, $pathEnv)) as $dir) {
            $trimmedDir = rtrim(trim($dir, " \t\n\r\0\x0B\"'"), '\\/');
            if ($trimmedDir === '') {
                continue;
            }
            foreach ($candidates as $file) {
                $full = $trimmedDir.DIRECTORY_SEPARATOR.$file;
                if (@is_file($full) && ($isWindows || @is_executable($full))) {
                    $this->cachedBinary = $full;

                    return $this->cachedBinary;
                }
            }
        }

        return null;
    }

    public function hasFfmpeg(): bool
    {
        return $this->binaryPath() !== null;
    }

    /**
     * Physically trim a video asset between [$startSeconds, $endSeconds] using FFmpeg.
     */
    public function trimVideo(MediaAsset $asset, float $startSeconds, float $endSeconds): MediaAsset
    {
        $binary = $this->binaryPath();
        if (! $binary) {
            throw new \RuntimeException('FFmpeg binary is unavailable on this host.');
        }

        if (! $asset->is_video || $asset->is_purged || ! $asset->path) {
            throw new \RuntimeException('Target media asset is not an active video.');
        }

        $start = max(0.0, round($startSeconds, 2));
        $end = round($endSeconds, 2);
        if ($end <= $start) {
            throw new \InvalidArgumentException('Trim end time must be strictly greater than start time.');
        }

        $disk = Storage::disk($asset->disk ?: 'public');
        if (! $disk->exists($asset->path)) {
            throw new \RuntimeException('Source video file does not exist on configured disk.');
        }

        $ext = strtolower(pathinfo($asset->path, PATHINFO_EXTENSION) ?: 'mp4');
        $tmpDir = sys_get_temp_dir();
        $inTmp = $tmpDir.DIRECTORY_SEPARATOR.'fm_trim_in_'.Str::random(12).'.'.$ext;
        $outTmp = $tmpDir.DIRECTORY_SEPARATOR.'fm_trim_out_'.Str::random(12).'.'.$ext;

        try {
            $readStream = $disk->readStream($asset->path);
            if (! $readStream) {
                throw new \RuntimeException('Unable to read source video stream.');
            }

            $outHandle = fopen($inTmp, 'wb');
            stream_copy_to_stream($readStream, $outHandle);
            fclose($outHandle);
            if (is_resource($readStream)) {
                fclose($readStream);
            }

            $timeout = max(15, (int) config('services.ffmpeg.timeout', 120));
            $process = new Process([
                $binary,
                '-y',
                '-ss', (string) $start,
                '-to', (string) $end,
                '-i', $inTmp,
                '-c', 'copy',
                '-movflags', '+faststart',
                $outTmp,
            ]);
            $process->setTimeout($timeout);
            $process->run();

            if (! $process->isSuccessful() || ! is_file($outTmp) || filesize($outTmp) === 0) {
                Log::warning('FFmpeg trim command failed', [
                    'asset_id' => $asset->id,
                    'exit_code' => $process->getExitCode(),
                    'error' => Str::limit($process->getErrorOutput(), 400),
                ]);
                throw new \RuntimeException('FFmpeg video trim failed: '.Str::limit($process->getErrorOutput(), 160));
            }

            $dir = trim(dirname($asset->path), '.\\/');
            $newFilename = Str::random(24).'.'.$ext;
            $newPath = ($dir !== '' ? $dir.'/' : '').$newFilename;

            $writeStream = fopen($outTmp, 'rb');
            $stored = $disk->put($newPath, $writeStream);
            if (is_resource($writeStream)) {
                fclose($writeStream);
            }

            if (! $stored) {
                throw new \RuntimeException('Failed writing trimmed clip to storage disk.');
            }

            $oldPath = $asset->path;
            $trimmedBytes = (int) filesize($outTmp);
            $asset->update([
                'filename' => $newFilename,
                'path' => $newPath,
                'file_size' => $trimmedBytes,
                'duration_seconds' => max(1, (int) round($end - $start)),
            ]);

            if ($oldPath !== $newPath) {
                $disk->delete($oldPath);
            }

            return $asset->fresh();
        } finally {
            @unlink($inTmp);
            @unlink($outTmp);
        }
    }
}
