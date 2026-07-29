<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use LogicException;

final class UploadSize
{
    public const IMAGE = 'image';

    public const DOCUMENT = 'document';

    public const VIDEO = 'video';

    private const TYPES = [
        self::IMAGE,
        self::DOCUMENT,
        self::VIDEO,
    ];

    public static function detectType(UploadedFile $file): string
    {
        $mimeType = strtolower((string) $file->getMimeType());

        return match (true) {
            str_starts_with($mimeType, 'image/') => self::IMAGE,
            str_starts_with($mimeType, 'video/') => self::VIDEO,
            default => self::DOCUMENT,
        };
    }

    public static function maxMegabytesFor(string $type): int
    {
        if (! in_array($type, self::TYPES, true)) {
            throw new InvalidArgumentException("Unknown upload type: {$type}");
        }

        $maxMegabytes = (int) config("uploads.max_size_mb.{$type}", 0);

        if ($maxMegabytes <= 0) {
            throw new LogicException("Upload size limit is not configured for type: {$type}");
        }

        return $maxMegabytes;
    }

    public static function maxBytesFor(string $type): int
    {
        return self::maxMegabytesFor($type) * 1024 * 1024;
    }
}
