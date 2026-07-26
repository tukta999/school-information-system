<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const LEGACY_LEVEL_LABEL = 'อื่น ๆ (ข้อมูลเดิม)';

    public function up(): void
    {
        DB::table('awards')
            ->where('award_level', 'network')
            ->update([
                'award_level' => 'other',
                'award_level_other' => self::LEGACY_LEVEL_LABEL,
            ]);
    }

    public function down(): void
    {
        DB::table('awards')
            ->where('award_level', 'other')
            ->where('award_level_other', self::LEGACY_LEVEL_LABEL)
            ->update([
                'award_level' => 'network',
                'award_level_other' => null,
            ]);
    }
};
