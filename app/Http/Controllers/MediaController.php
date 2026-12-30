<?php

namespace App\Http\Controllers;

use App\Models\MovieVideo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves uploaded videos with HTTP Range support so the browser can seek
 * without downloading the whole file (required for <video> scrubbing).
 */
class MediaController extends Controller
{
    public function stream(Request $request, MovieVideo $video): Response
    {
        $disk = Storage::disk('public');

        abort_unless($video->is_published || $request->user()?->canManageContent(), 404);
        abort_unless($disk->exists($video->path), 404);

        $path = $disk->path($video->path);
        $size = (int) filesize($path);
        $mime = $video->mime ?: 'video/mp4';
        $range = $request->header('Range');

        if (! $range || ! preg_match('/bytes=(\d*)-(\d*)/', $range, $m)) {
            return response()->file($path, [
                'Content-Type' => $mime,
                'Accept-Ranges' => 'bytes',
                'Cache-Control' => 'public, max-age=86400',
            ]);
        }

        $start = $m[1] === '' ? max(0, $size - (int) $m[2]) : (int) $m[1];
        $end = ($m[1] === '' || $m[2] === '') ? $size - 1 : min((int) $m[2], $size - 1);

        if ($start > $end || $start >= $size) {
            return response('', 416, [
                'Content-Range' => "bytes */{$size}",
                'Accept-Ranges' => 'bytes',
            ]);
        }

        $length = $end - $start + 1;

        return response()->stream(function () use ($path, $start, $length) {
            $handle = fopen($path, 'rb');
            fseek($handle, $start);
            $remaining = $length;

            while ($remaining > 0 && ! feof($handle)) {
                $chunk = fread($handle, min(262144, $remaining));
                if ($chunk === false) {
                    break;
                }
                echo $chunk;
                $remaining -= strlen($chunk);
                flush();
            }

            fclose($handle);
        }, 206, [
            'Content-Type' => $mime,
            'Content-Length' => (string) $length,
            'Content-Range' => "bytes {$start}-{$end}/{$size}",
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
