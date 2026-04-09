<?php

namespace App\Domain\Content\Services;

use App\Domain\Content\Enums\MediaType;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class MediaUploadService
{
    private const IMAGE_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
    private const VIDEO_MIME_TYPES = ['video/mp4', 'video/webm'];
    private const IMAGE_MAX_BYTES = 5 * 1024 * 1024;  // 5 MB
    private const VIDEO_MAX_BYTES = 50 * 1024 * 1024; // 50 MB

    public function upload(UploadedFile $file): array
    {
        $mime = $file->getMimeType();
        $mediaType = $this->resolveMediaType($mime);
        $this->validateSize($file, $mediaType);

        $directory = $mediaType === MediaType::Image ? 'posts/images' : 'posts/videos';
        $path = Storage::disk('public')->put($directory, $file);

        return [
            'file_path' => $path,
            'type' => $mediaType,
        ];
    }

    private function resolveMediaType(string $mime): MediaType
    {
        if (in_array($mime, self::IMAGE_MIME_TYPES, true)) {
            return MediaType::Image;
        }

        if (in_array($mime, self::VIDEO_MIME_TYPES, true)) {
            return MediaType::Video;
        }

        throw new InvalidArgumentException(
            "Unsupported file type [{$mime}]. Allowed: jpg, png, webp, mp4, webm."
        );
    }

    private function validateSize(UploadedFile $file, MediaType $type): void
    {
        $maxBytes = $type === MediaType::Image ? self::IMAGE_MAX_BYTES : self::VIDEO_MAX_BYTES;

        if ($file->getSize() > $maxBytes) {
            $maxMb = $maxBytes / (1024 * 1024);
            throw new InvalidArgumentException(
                "File exceeds the maximum allowed size of {$maxMb} MB."
            );
        }
    }
}
