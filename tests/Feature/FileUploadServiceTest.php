<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\File;
use App\Models\Project;
use App\Services\FileUploadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FileUploadServiceTest extends TestCase
{
    use RefreshDatabase;

    protected FileUploadService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new FileUploadService;
        Storage::fake('local');
    }

    public function test_can_upload_valid_jpg_image(): void
    {
        $project = Project::factory()->create();
        $file = UploadedFile::fake()->image('test.jpg', 800, 600)->size(1024);

        $attachment = $this->service->uploadFile($file, 'image', $project);

        $this->assertInstanceOf(Attachment::class, $attachment);
        $this->assertEquals('image', $attachment->category);
        $this->assertEquals('jpg', $attachment->file->extension);
        $this->assertEquals('image/jpeg', $attachment->file->mime_type);
    }

    public function test_can_upload_valid_png_image(): void
    {
        $project = Project::factory()->create();
        $file = UploadedFile::fake()->image('test.png')->size(2048);

        $attachment = $this->service->uploadFile($file, 'image', $project);

        $this->assertEquals('png', $attachment->file->extension);
        $this->assertEquals('image/png', $attachment->file->mime_type);
    }

    public function test_can_upload_valid_pdf_document(): void
    {
        $project = Project::factory()->create();
        $file = UploadedFile::fake()->create('document.pdf', 5120, 'application/pdf');

        $attachment = $this->service->uploadFile($file, 'document', $project);

        $this->assertEquals('document', $attachment->category);
        $this->assertEquals('pdf', $attachment->file->extension);
    }

    public function test_can_upload_valid_jpg_as_document(): void
    {
        $project = Project::factory()->create();
        $file = UploadedFile::fake()->image('evidence.jpg')->size(6144);

        $attachment = $this->service->uploadFile($file, 'document', $project);

        $this->assertEquals('document', $attachment->category);
        $this->assertEquals('jpg', $attachment->file->extension);
        $this->assertEquals('image/jpeg', $attachment->file->mime_type);
    }

    public function test_can_upload_valid_docx_document(): void
    {
        $project = Project::factory()->create();
        $file = UploadedFile::fake()->create(
            'document.docx',
            3072,
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        );

        $attachment = $this->service->uploadFile($file, 'document', $project);

        $this->assertEquals('docx', $attachment->file->extension);
    }

    public function test_can_upload_valid_mp4_video(): void
    {
        $project = Project::factory()->create();
        $file = UploadedFile::fake()->create('video.mp4', 30720, 'video/mp4');

        $attachment = $this->service->uploadFile($file, 'video', $project);

        $this->assertEquals('video', $attachment->category);
        $this->assertEquals('mp4', $attachment->file->extension);
    }

    public function test_rejects_exe_file(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $project = Project::factory()->create();
        $file = UploadedFile::fake()->create('malware.exe', 1024, 'application/x-msdownload');

        $this->service->uploadFile($file, 'document', $project);
    }

    public function test_rejects_php_file(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $project = Project::factory()->create();
        $file = UploadedFile::fake()->create('script.php', 512, 'text/x-php');

        $this->service->uploadFile($file, 'document', $project);
    }

    public function test_rejects_js_file(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $project = Project::factory()->create();
        $file = UploadedFile::fake()->create('script.js', 512, 'application/javascript');

        $this->service->uploadFile($file, 'document', $project);
    }

    public function test_rejects_docm_file(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $project = Project::factory()->create();
        $file = UploadedFile::fake()->create('macro.docm', 2048, 'application/vnd.ms-word.document.macroEnabled.12');

        $this->service->uploadFile($file, 'document', $project);
    }

    public function test_rejects_mismatched_extension_and_mime_type(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $project = Project::factory()->create();
        // ไฟล์มีนามสกุล .jpg แต่ MIME type เป็น PDF
        $file = UploadedFile::fake()->create('fake.jpg', 1024, 'application/pdf');

        $this->service->uploadFile($file, 'image', $project);
    }

    public function test_image_limit_is_10_per_record(): void
    {
        $project = Project::factory()->create();

        for ($i = 0; $i < 10; $i++) {
            $file = UploadedFile::fake()->image("image{$i}.jpg")->size(512);
            $this->service->uploadFile($file, 'image', $project);
        }

        $this->assertEquals(10, $project->attachments()->where('category', 'image')->count());

        $this->expectException(\InvalidArgumentException::class);
        $file = UploadedFile::fake()->image('image11.jpg')->size(512);
        $this->service->uploadFile($file, 'image', $project);
    }

    public function test_document_limit_is_5_per_record(): void
    {
        $project = Project::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $file = UploadedFile::fake()->create("doc{$i}.pdf", 1024, 'application/pdf');
            $this->service->uploadFile($file, 'document', $project);
        }

        $this->assertEquals(5, $project->attachments()->where('category', 'document')->count());

        $this->expectException(\InvalidArgumentException::class);
        $file = UploadedFile::fake()->create('doc6.pdf', 1024, 'application/pdf');
        $this->service->uploadFile($file, 'document', $project);
    }

    public function test_video_limit_is_1_per_record(): void
    {
        $project = Project::factory()->create();

        $file1 = UploadedFile::fake()->create('video1.mp4', 10240, 'video/mp4');
        $this->service->uploadFile($file1, 'video', $project);

        $this->assertEquals(1, $project->attachments()->where('category', 'video')->count());

        $this->expectException(\InvalidArgumentException::class);
        $file2 = UploadedFile::fake()->create('video2.mp4', 10240, 'video/mp4');
        $this->service->uploadFile($file2, 'video', $project);
    }

    public function test_image_size_limit_is_10mb(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $project = Project::factory()->create();
        $file = UploadedFile::fake()->image('large.jpg')->size(10241); // 10.001 MB

        $this->service->uploadFile($file, 'image', $project);
    }

    public function test_pdf_size_limit_is_5mb(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $project = Project::factory()->create();
        $file = UploadedFile::fake()->create('large.pdf', 5121, 'application/pdf'); // 5.001 MB

        $this->service->uploadFile($file, 'document', $project);
    }

    public function test_word_size_limit_is_5mb(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $project = Project::factory()->create();
        $file = UploadedFile::fake()->create(
            'large.docx',
            5121,
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ); // 5.001 MB

        $this->service->uploadFile($file, 'document', $project);
    }

    public function test_document_image_size_limit_is_10mb(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $project = Project::factory()->create();
        $file = UploadedFile::fake()->image('large-evidence.jpg')->size(11264);

        $this->service->uploadFile($file, 'document', $project);
    }

    public function test_video_size_limit_is_30mb(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $project = Project::factory()->create();
        $file = UploadedFile::fake()->create('large.mp4', 30721, 'video/mp4'); // 30.001 MB

        $this->service->uploadFile($file, 'video', $project);
    }

    public function test_file_stored_with_uuid_name(): void
    {
        $project = Project::factory()->create();
        $file = UploadedFile::fake()->image('original.jpg')->size(1024);

        $attachment = $this->service->uploadFile($file, 'image', $project);

        $this->assertNotEquals('original.jpg', basename($attachment->file->path));
        $this->assertMatchesRegularExpression('/^[0-9a-f\-]{36}\.jpg$/', basename($attachment->file->path));
    }

    public function test_physical_file_is_removed_when_outer_transaction_rolls_back(): void
    {
        $project = Project::factory()->create();

        try {
            DB::transaction(function () use ($project) {
                $file = UploadedFile::fake()->image('rollback.jpg')->size(1024);
                $attachment = $this->service->uploadFile($file, 'image', $project);

                Storage::disk('local')->assertExists($attachment->file->path);

                throw new \RuntimeException('Force rollback after storing the file.');
            });

            $this->fail('The transaction should have thrown an exception.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Force rollback after storing the file.', $exception->getMessage());
        }

        $this->assertDatabaseCount('attachments', 0);
        $this->assertDatabaseCount('files', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_file_has_correct_checksum(): void
    {
        $project = Project::factory()->create();
        $file = UploadedFile::fake()->image('test.jpg')->size(1024);

        $attachment = $this->service->uploadFile($file, 'image', $project);

        $this->assertNotEmpty($attachment->file->checksum_sha256);
        $this->assertEquals(64, strlen($attachment->file->checksum_sha256));
    }

    public function test_file_is_private_by_default(): void
    {
        $project = Project::factory()->create();
        $file = UploadedFile::fake()->image('test.jpg')->size(1024);

        $attachment = $this->service->uploadFile($file, 'image', $project);

        $this->assertFalse($attachment->is_public);
    }

    public function test_only_one_cover_image_per_record(): void
    {
        $project = Project::factory()->create();

        $file1 = UploadedFile::fake()->image('cover1.jpg')->size(512);
        $attachment1 = $this->service->uploadFile($file1, 'image', $project, isCover: true);

        $this->assertTrue($attachment1->is_cover);

        $file2 = UploadedFile::fake()->image('cover2.jpg')->size(512);
        $attachment2 = $this->service->uploadFile($file2, 'image', $project, isCover: true);

        $attachment1->refresh();

        $this->assertFalse($attachment1->is_cover);
        $this->assertTrue($attachment2->is_cover);
    }

    public function test_only_images_can_be_cover(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $project = Project::factory()->create();
        $file = UploadedFile::fake()->create('document.pdf', 1024, 'application/pdf');

        $this->service->uploadFile($file, 'document', $project, isCover: true);
    }

    public function test_original_filename_is_preserved(): void
    {
        $project = Project::factory()->create();
        $file = UploadedFile::fake()->image('my-original-name.jpg')->size(1024);

        $attachment = $this->service->uploadFile($file, 'image', $project);

        $this->assertEquals('my-original-name.jpg', $attachment->file->original_name);
    }

    public function test_can_delete_attachment(): void
    {
        $project = Project::factory()->create();
        $file = UploadedFile::fake()->image('test.jpg')->size(1024);

        $attachment = $this->service->uploadFile($file, 'image', $project);
        $attachmentId = $attachment->id;
        $fileId = $attachment->file_id;

        $result = $this->service->deleteAttachment($attachment);

        $this->assertTrue($result);

        // ตรวจสอบว่า attachment ถูก soft delete
        $this->assertDatabaseMissing('attachments', [
            'id' => $attachmentId,
            'deleted_at' => null,
        ]);

        // ตรวจสอบว่า file ถูก soft delete
        $this->assertDatabaseMissing('files', [
            'id' => $fileId,
            'deleted_at' => null,
        ]);
    }
}
