<?php

namespace App\Services;

use App\Events\ClosedYearAttachmentOverridden;
use App\Models\Activity;
use App\Models\Attachment;
use App\Models\Award;
use App\Models\File;
use App\Models\OfficialOrder;
use App\Models\Project;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class FileUploadService
{
    private string $disk = 'local';

    public function uploadFile(
        UploadedFile $file,
        string $category,
        $attachable,
        ?string $title = null,
        bool $isPublic = false,
        bool $isCover = false,
        int $sortOrder = 0,
        ?string $reason = null
    ): Attachment {
        $this->validateCategory($category);
        $this->validateFile($file, $category);
        $this->validateAttachmentLimits($attachable, $category, $isCover);
        $this->checkClosedYearPermission($attachable, 'upload', $reason);

        $persist = function () use ($file, $category, $attachable, $title, $isPublic, $isCover, $sortOrder, $reason) {
            $fileModel = $this->storeFile($file, $category);

            if ($isCover) {
                $this->clearExistingCover($attachable);
            }

            $attachment = $this->createAttachment($fileModel, $attachable, $category, $title, $isPublic, $isCover, $sortOrder);

            $this->dispatchClosedYearEvent($attachable, 'upload', $attachment->id, $reason);

            return $attachment;
        };

        if (DB::transactionLevel() > 0) {
            return $persist();
        }

        return DB::transaction($persist);
    }

    private function validateCategory(string $category): void
    {
        $allowedCategories = array_keys(config('uploads.allowed_extensions'));

        if (! in_array($category, $allowedCategories, true)) {
            throw new InvalidArgumentException("Invalid category: {$category}");
        }
    }

    private function validateFile(UploadedFile $file, string $category): void
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $mimeType = $file->getMimeType();

        $allowedExtensions = config("uploads.allowed_extensions.{$category}", []);
        $allowedMimeTypes = config("uploads.allowed_mime_types.{$category}", []);

        if (! in_array($extension, $allowedExtensions, true)) {
            throw new InvalidArgumentException("File extension '{$extension}' is not allowed for category '{$category}'.");
        }

        if (! in_array($mimeType, $allowedMimeTypes, true)) {
            throw new InvalidArgumentException("MIME type '{$mimeType}' is not allowed for category '{$category}'.");
        }

        $this->validateFileSize($file, $category, $extension);
    }

    private function validateFileSize(UploadedFile $file, string $category, string $extension): void
    {
        $fileSizeMb = $file->getSize() / 1024 / 1024;

        $maxSize = match ($category) {
            'image' => config('uploads.max_size_mb.image'),
            'document' => match ($extension) {
                'jpg', 'jpeg', 'png', 'webp' => config('uploads.max_size_mb.document_image'),
                'pdf' => config('uploads.max_size_mb.pdf'),
                'doc', 'docx' => config('uploads.max_size_mb.word'),
                default => 0,
            },
            'certificate' => config('uploads.max_size_mb.certificate'),
            'video' => config('uploads.max_size_mb.video'),
            default => 0,
        };

        if ($fileSizeMb > $maxSize) {
            throw new InvalidArgumentException("File size exceeds the maximum allowed size of {$maxSize} MB.");
        }
    }

    private function validateAttachmentLimits($attachable, string $category, bool $isCover): void
    {
        if ($isCover && $category !== 'image') {
            throw new InvalidArgumentException('Only images can be set as cover.');
        }

        $existingCount = $attachable->attachments()->where('category', $category)->count();
        $maxCount = config("uploads.max_count.{$category}");

        if ($existingCount >= $maxCount) {
            throw new InvalidArgumentException("Maximum number of {$category} files ({$maxCount}) reached.");
        }
    }

    private function storeFile(UploadedFile $file, string $category): File
    {
        $uuid = Str::uuid()->toString();
        $extension = strtolower($file->getClientOriginalExtension());
        $filename = "{$uuid}.{$extension}";
        $directory = $this->getDirectoryForCategory($category);
        $storedPath = $file->storeAs($directory, $filename, $this->disk);

        if (! $storedPath) {
            throw new \RuntimeException('Failed to store file.');
        }

        $this->deleteOnRollback($storedPath);

        $fullPath = Storage::disk($this->disk)->path($storedPath);
        $checksum = hash_file('sha256', $fullPath);

        $thumbnailPath = null;
        if ($category === 'image' && $this->canGenerateThumbnail()) {
            $thumbnailPath = $this->generateThumbnail($fullPath, $directory, $uuid, $extension);

            if ($thumbnailPath) {
                $this->deleteOnRollback($thumbnailPath);
            }
        }

        return File::create([
            'uuid' => $uuid,
            'disk' => $this->disk,
            'path' => $storedPath,
            'thumbnail_path' => $thumbnailPath,
            'original_name' => $file->getClientOriginalName(),
            'extension' => $extension,
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
            'checksum_sha256' => $checksum,
            'uploaded_by' => auth()->id(),
        ]);
    }

    private function deleteOnRollback(string $path): void
    {
        $disk = $this->disk;

        DB::connection()->afterRollBack(
            fn () => Storage::disk($disk)->delete($path)
        );
    }

    private function getDirectoryForCategory(string $category): string
    {
        return match ($category) {
            'image' => 'uploads/images',
            'document' => 'uploads/documents',
            'certificate' => 'uploads/certificates',
            'video' => 'uploads/videos',
            default => 'uploads/other',
        };
    }

    private function canGenerateThumbnail(): bool
    {
        return extension_loaded('gd') || extension_loaded('imagick');
    }

    private function generateThumbnail(string $sourcePath, string $directory, string $uuid, string $extension): ?string
    {
        try {
            $maxWidth = config('uploads.thumbnail.max_width');
            $maxHeight = config('uploads.thumbnail.max_height');
            $quality = config('uploads.thumbnail.quality');

            $thumbnailFilename = "{$uuid}_thumb.{$extension}";
            $thumbnailPath = "{$directory}/{$thumbnailFilename}";
            $fullThumbnailPath = Storage::disk($this->disk)->path($thumbnailPath);

            if (extension_loaded('gd')) {
                $this->createThumbnailWithGD($sourcePath, $fullThumbnailPath, $maxWidth, $maxHeight, $quality);
            } elseif (extension_loaded('imagick')) {
                $this->createThumbnailWithImagick($sourcePath, $fullThumbnailPath, $maxWidth, $maxHeight, $quality);
            } else {
                return null;
            }

            return $thumbnailPath;
        } catch (\Exception $e) {
            if (isset($thumbnailPath)) {
                Storage::disk($this->disk)->delete($thumbnailPath);
            }

            return null;
        }
    }

    private function createThumbnailWithGD(string $source, string $destination, int $maxWidth, int $maxHeight, int $quality): void
    {
        [$width, $height, $type] = getimagesize($source);

        $sourceImage = match ($type) {
            IMAGETYPE_JPEG => imagecreatefromjpeg($source),
            IMAGETYPE_PNG => imagecreatefrompng($source),
            IMAGETYPE_WEBP => imagecreatefromwebp($source),
            default => throw new \RuntimeException('Unsupported image type'),
        };

        [$newWidth, $newHeight] = $this->calculateThumbnailDimensions($width, $height, $maxWidth, $maxHeight);

        $thumbnail = imagecreatetruecolor($newWidth, $newHeight);

        if ($type === IMAGETYPE_PNG) {
            imagealphablending($thumbnail, false);
            imagesavealpha($thumbnail, true);
        }

        imagecopyresampled($thumbnail, $sourceImage, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        match ($type) {
            IMAGETYPE_JPEG => imagejpeg($thumbnail, $destination, $quality),
            IMAGETYPE_PNG => imagepng($thumbnail, $destination, (int) (9 - ($quality / 10))),
            IMAGETYPE_WEBP => imagewebp($thumbnail, $destination, $quality),
        };

        imagedestroy($sourceImage);
        imagedestroy($thumbnail);
    }

    private function createThumbnailWithImagick(string $source, string $destination, int $maxWidth, int $maxHeight, int $quality): void
    {
        $imagick = new \Imagick($source);
        $imagick->setImageCompressionQuality($quality);
        $imagick->thumbnailImage($maxWidth, $maxHeight, true);
        $imagick->writeImage($destination);
        $imagick->destroy();
    }

    private function calculateThumbnailDimensions(int $width, int $height, int $maxWidth, int $maxHeight): array
    {
        $ratio = min($maxWidth / $width, $maxHeight / $height);

        if ($ratio >= 1) {
            return [$width, $height];
        }

        return [
            (int) round($width * $ratio),
            (int) round($height * $ratio),
        ];
    }

    private function clearExistingCover($attachable): void
    {
        $attachable->attachments()->where('is_cover', true)->update(['is_cover' => false]);
    }

    private function createAttachment(
        File $file,
        $attachable,
        string $category,
        ?string $title,
        bool $isPublic,
        bool $isCover,
        int $sortOrder
    ): Attachment {
        return Attachment::create([
            'file_id' => $file->id,
            'attachable_type' => get_class($attachable),
            'attachable_id' => $attachable->id,
            'category' => $category,
            'title' => $title,
            'is_public' => $isPublic,
            'is_cover' => $isCover,
            'sort_order' => $sortOrder,
        ]);
    }

    public function deleteAttachment(Attachment $attachment, ?string $reason = null): bool
    {
        $this->checkClosedYearPermission($attachment->attachable, 'delete', $reason);

        return DB::transaction(function () use ($attachment, $reason) {
            $attachable = $attachment->attachable;
            $attachmentId = $attachment->id;
            $file = $attachment->file;

            $attachment->delete();

            if ($file && ! $file->attachment()->exists()) {
                $file->delete();
            }

            $this->dispatchClosedYearEvent($attachable, 'delete', $attachmentId, $reason);

            return true;
        });
    }

    private function checkClosedYearPermission($attachable, string $action, ?string $reason): void
    {
        $academicYear = $this->getAcademicYear($attachable);

        // ถ้าไม่มีปีการศึกษา (เช่น EducationRecord, ProfessionalLicense) ไม่ต้องตรวจสอบ
        if (! $academicYear) {
            return;
        }

        // ถ้าปียังไม่ปิด ไม่ต้องตรวจสอบเพิ่ม
        if (! $academicYear->isClosed()) {
            return;
        }

        // ตรวจสอบว่ามีสิทธิ์ override หรือไม่
        if (! Gate::allows('academic-years.attachments.override')) {
            throw new InvalidArgumentException('Cannot modify attachments in a closed academic year.');
        }

        // ถ้ามีสิทธิ์ override แต่ไม่ระบุเหตุผล
        if (empty($reason)) {
            throw new InvalidArgumentException('Reason is required when modifying attachments in a closed academic year.');
        }
    }

    private function getAcademicYear($attachable)
    {
        if ($attachable instanceof Project) {
            return $attachable->academicYear;
        }

        if ($attachable instanceof Activity) {
            return $attachable->project->academicYear;
        }

        if ($attachable instanceof OfficialOrder) {
            return $attachable->academicYear;
        }

        if ($attachable instanceof Award) {
            return $attachable->academicYear;
        }

        // EducationRecord และ ProfessionalLicense ไม่มี academic_year
        return null;
    }

    private function dispatchClosedYearEvent($attachable, string $action, ?int $attachmentId, ?string $reason): void
    {
        $academicYear = $this->getAcademicYear($attachable);

        // Dispatch event เฉพาะเมื่อเป็นปีที่ปิดและมีเหตุผล
        if ($academicYear && $academicYear->isClosed() && $reason) {
            ClosedYearAttachmentOverridden::dispatch(
                academicYearId: $academicYear->id,
                actorUserId: Auth::id(),
                action: $action,
                attachableType: get_class($attachable),
                attachableId: $attachable->id,
                attachmentId: $attachmentId,
                reason: $reason
            );
        }
    }
}
