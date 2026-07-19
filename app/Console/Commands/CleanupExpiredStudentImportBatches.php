<?php

namespace App\Console\Commands;

use App\Models\StudentImportBatch;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanupExpiredStudentImportBatches extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'students:cleanup-import-batches {--days=30 : จำนวนวันหลังจากเสร็จสิ้น/ยกเลิก/ล้มเหลว ก่อนจะลบไฟล์ต้นฉบับ}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'ลบไฟล์ต้นฉบับของ Batch นำเข้านักเรียนที่เสร็จสิ้น/ล้มเหลว/ยกเลิกแล้วและหมดอายุ (ไม่ลบ Students/Enrollments/แถว Batch)';

    public function handle(): int
    {
        $days = (int) $this->option('days');
        $cutoff = now()->subDays($days);

        $batches = StudentImportBatch::whereIn('status', [
            StudentImportBatch::STATUS_COMPLETED,
            StudentImportBatch::STATUS_FAILED,
            StudentImportBatch::STATUS_CANCELLED,
        ])
            ->where('updated_at', '<', $cutoff)
            ->whereNotNull('stored_path')
            ->get();

        $deletedCount = 0;

        foreach ($batches as $batch) {
            if ($batch->stored_path && Storage::disk('local')->exists($batch->stored_path)) {
                Storage::disk('local')->delete($batch->stored_path);
                $deletedCount++;
            }
        }

        $this->info("ลบไฟล์ต้นฉบับของ Batch ที่หมดอายุแล้ว: {$deletedCount} ไฟล์");

        return Command::SUCCESS;
    }
}
