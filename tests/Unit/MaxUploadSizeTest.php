<?php

namespace Tests\Unit;

use App\Rules\MaxUploadSize;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class MaxUploadSizeTest extends TestCase
{
    public function test_accepts_files_at_the_configured_limits(): void
    {
        $cases = [
            [UploadedFile::fake()->image('photo.jpg')->size(10240), MaxUploadSize::image()],
            [UploadedFile::fake()->create('document.pdf', 5120, 'application/pdf'), MaxUploadSize::document()],
            [UploadedFile::fake()->create('video.mp4', 30720, 'video/mp4'), MaxUploadSize::video()],
        ];

        foreach ($cases as [$file, $rule]) {
            $validator = Validator::make(['file' => $file], ['file' => [$rule]]);

            $this->assertTrue($validator->passes(), $validator->errors()->first('file'));
        }
    }

    public function test_rejects_files_above_the_configured_limits(): void
    {
        $cases = [
            [UploadedFile::fake()->image('photo.jpg')->size(10241), MaxUploadSize::image(), '10 MB'],
            [UploadedFile::fake()->create('document.pdf', 5121, 'application/pdf'), MaxUploadSize::document(), '5 MB'],
            [UploadedFile::fake()->create('video.mp4', 30721, 'video/mp4'), MaxUploadSize::video(), '30 MB'],
        ];

        foreach ($cases as [$file, $rule, $expectedLimit]) {
            $validator = Validator::make(['file' => $file], ['file' => [$rule]]);

            $this->assertTrue($validator->fails());
            $this->assertStringContainsString($expectedLimit, $validator->errors()->first('file'));
        }
    }

    public function test_mixed_attachment_limit_is_detected_from_the_actual_file_type(): void
    {
        $imageValidator = Validator::make(
            ['file' => UploadedFile::fake()->image('evidence.jpg')->size(6144)],
            ['file' => [new MaxUploadSize]],
        );
        $documentValidator = Validator::make(
            ['file' => UploadedFile::fake()->create('evidence.pdf', 5121, 'application/pdf')],
            ['file' => [new MaxUploadSize]],
        );

        $this->assertTrue($imageValidator->passes(), $imageValidator->errors()->first('file'));
        $this->assertTrue($documentValidator->fails());
        $this->assertStringContainsString('5 MB', $documentValidator->errors()->first('file'));
    }
}
