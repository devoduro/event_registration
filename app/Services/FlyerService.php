<?php

namespace App\Services;

use App\Models\Event;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Saves event flyers (adapted from drezwel_app's ProductImageService). Every upload is decoded and
 * re-encoded as a JPEG no larger than 1600px on its longest side, which strips metadata and any
 * non-image payload and keeps the registration page quick to load on phones.
 */
class FlyerService
{
    private const MAX_EDGE = 1600;

    public function replace(Event $event, UploadedFile $file): void
    {
        $old = $event->flyer_path;
        $event->forceFill(['flyer_path' => $this->store($file)])->save();
        $this->deleteFile($old);
    }

    public function remove(Event $event): void
    {
        $this->deleteFile($event->flyer_path);
        $event->forceFill(['flyer_path' => null])->save();
    }

    public function store(UploadedFile $file): string
    {
        $img = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $img) {
            throw ValidationException::withMessages(['flyer' => "\"{$file->getClientOriginalName()}\" is not a readable image."]);
        }

        [$w, $h] = [imagesx($img), imagesy($img)];
        $scale = min(1, self::MAX_EDGE / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));

        $canvas = imagecreatetruecolor($nw, $nh);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255)); // transparent PNGs get a white background
        imagecopyresampled($canvas, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);

        ob_start();
        imagejpeg($canvas, null, 86);
        $bytes = ob_get_clean();
        imagedestroy($img);
        imagedestroy($canvas);

        $path = 'flyers/' . Str::random(24) . '.jpg';
        Storage::disk('uploads')->put($path, $bytes);

        return $path;
    }

    public function deleteFile(?string $path): void
    {
        if ($path) {
            Storage::disk('uploads')->delete($path);
        }
    }
}
