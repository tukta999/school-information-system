<?php

namespace App\Rules;

use App\Support\UploadSize;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class MaxUploadSize implements ValidationRule
{
    public function __construct(private ?string $type = null) {}

    public static function image(): self
    {
        return new self(UploadSize::IMAGE);
    }

    public static function document(): self
    {
        return new self(UploadSize::DOCUMENT);
    }

    public static function video(): self
    {
        return new self(UploadSize::VIDEO);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            return;
        }

        $type = $this->type ?? UploadSize::detectType($value);
        $maxMegabytes = UploadSize::maxMegabytesFor($type);

        if ((int) $value->getSize() > UploadSize::maxBytesFor($type)) {
            $fail("ไฟล์ต้องมีขนาดไม่เกิน {$maxMegabytes} MB");
        }
    }
}
