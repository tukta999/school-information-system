<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use App\Services\StudentImport\StudentImportRowValidator;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StudentPromotionWorkbookService
{
    private const HEADER_COLOR = '1F4E78';

    private const BORDER_COLOR = 'D9E2F3';

    private const WARNING_COLOR = 'FFF2CC';

    public function __construct(
        private ?AcademicCalendarService $academicCalendarService = null,
    ) {
        $this->academicCalendarService ??= app(AcademicCalendarService::class);
    }

    public function build(AcademicYear $sourceYear, AcademicYear $targetYear, User $actor): Spreadsheet
    {
        $this->assertCanGenerate($sourceYear, $targetYear, $actor);

        $sourceEnrollments = StudentEnrollment::query()
            ->with([
                'student' => fn ($query) => $query->withTrashed(),
                'classGroup',
            ])
            ->where('student_enrollments.academic_year_id', $sourceYear->id)
            ->join('class_groups as source_class_groups', 'source_class_groups.id', '=', 'student_enrollments.class_group_id')
            ->orderBy('source_class_groups.grade_level')
            ->orderBy('source_class_groups.room_number')
            ->orderBy('student_enrollments.student_number')
            ->orderBy('student_enrollments.id')
            ->select('student_enrollments.*')
            ->get();

        if ($sourceEnrollments->isEmpty()) {
            throw new InvalidArgumentException("ไม่พบข้อมูลนักเรียนในปีการศึกษา {$sourceYear->year_be}");
        }

        $targetEnrollments = StudentEnrollment::query()
            ->with('classGroup')
            ->forYear($targetYear->id)
            ->get();
        $targetEnrollmentsByStudent = $targetEnrollments->keyBy('student_id');
        $targetClassGroups = ClassGroup::forYear($targetYear->id)->get()->keyBy('class_code');
        $occupiedNumbers = $targetEnrollments
            ->whereNotNull('student_number')
            ->keyBy(fn (StudentEnrollment $enrollment) => "{$enrollment->classGroup->class_code}-{$enrollment->student_number}");

        $promotions = [];
        $graduates = [];
        $excluded = [];

        foreach ($sourceEnrollments as $enrollment) {
            $student = $enrollment->student;
            $classGroup = $enrollment->classGroup;
            $reviewRow = $this->reviewRow($enrollment);

            if (! $student || $student->trashed()) {
                $excluded[] = [...$reviewRow, 'note' => 'ข้อมูลนักเรียนถูกลบแล้ว'];

                continue;
            }

            if (! preg_match('/^\d{5}$/', $student->student_code)) {
                $excluded[] = [...$reviewRow, 'note' => 'เลขประจำตัวนักเรียนไม่ใช่ตัวเลข 5 หลัก'];

                continue;
            }

            if ($enrollment->status !== StudentEnrollment::STATUS_ENROLLED) {
                $excluded[] = [
                    ...$reviewRow,
                    'note' => 'สถานะปีต้นทาง: '.StudentEnrollment::statusLabel($enrollment->status),
                ];

                continue;
            }

            if ($student->status !== Student::STATUS_ACTIVE) {
                $excluded[] = [
                    ...$reviewRow,
                    'note' => 'สถานะข้อมูลหลัก: '.Student::statusLabel($student->status),
                ];

                continue;
            }

            if ($enrollment->student_number === null || $enrollment->student_number < 1) {
                $excluded[] = [...$reviewRow, 'note' => 'ไม่มีเลขที่ที่ถูกต้องในปีต้นทาง'];

                continue;
            }

            $existingTargetEnrollment = $targetEnrollmentsByStudent->get($student->id);

            if ($existingTargetEnrollment) {
                $excluded[] = [
                    ...$reviewRow,
                    'note' => sprintf(
                        'มีทะเบียนปี %d แล้วที่ห้อง %s เลขที่ %d',
                        $targetYear->year_be,
                        $existingTargetEnrollment->classGroup->displayName(),
                        $existingTargetEnrollment->student_number,
                    ),
                ];

                continue;
            }

            if ($classGroup->grade_level === ClassGroup::MAX_GRADE_LEVEL) {
                $graduates[] = [...$reviewRow, 'note' => 'รอตรวจสอบสถานะจบการศึกษา'];

                continue;
            }

            $targetClassCode = ClassGroup::formatClassCode($classGroup->grade_level + 1, $classGroup->room_number);
            $targetClassGroup = $targetClassGroups->get($targetClassCode);
            $classWarning = $targetClassGroup && ! $targetClassGroup->is_active
                ? "ห้อง {$targetClassCode} ในปี {$targetYear->year_be} ปิดใช้งานอยู่"
                : null;
            $occupiedEnrollment = $occupiedNumbers->get("{$targetClassCode}-{$enrollment->student_number}");
            $numberWarning = $occupiedEnrollment
                ? "เลขที่ {$enrollment->student_number} ในห้อง {$targetClassCode} มีผู้ใช้อยู่แล้ว"
                : null;

            $promotions[] = [
                'data' => [
                    'student_code' => $student->student_code,
                    'prefix' => $enrollment->prefix_snapshot,
                    'gender' => Student::genderLabel($enrollment->gender_snapshot),
                    'first_name' => $enrollment->first_name_snapshot,
                    'last_name' => $enrollment->last_name_snapshot,
                    'class_code' => $targetClassCode,
                    'student_number' => $enrollment->student_number,
                    'status' => StudentEnrollment::STATUS_ENROLLED,
                ],
                'class_warning' => $classWarning,
                'number_warning' => $numberWarning,
            ];
        }

        return $this->createWorkbook($sourceYear, $targetYear, $promotions, $graduates, $excluded);
    }

    public function filename(AcademicYear $sourceYear, AcademicYear $targetYear): string
    {
        return "student-promotion-{$sourceYear->year_be}-to-{$targetYear->year_be}.xlsx";
    }

    private function assertCanGenerate(AcademicYear $sourceYear, AcademicYear $targetYear, User $actor): void
    {
        if (! $actor->can('students.promote')) {
            throw new InvalidArgumentException('ไม่มีสิทธิ์เตรียมข้อมูลเลื่อนชั้น');
        }

        if (! $sourceYear->isValidYear() || ! $targetYear->isValidYear()) {
            throw new InvalidArgumentException('ปีการศึกษาไม่อยู่ในช่วงที่ระบบรองรับ');
        }

        if ($targetYear->year_be !== $sourceYear->year_be + 1) {
            throw new InvalidArgumentException('ปีการศึกษาปลายทางต้องถัดจากปีต้นทาง 1 ปี');
        }

        if ($sourceYear->school_id !== $targetYear->school_id) {
            throw new InvalidArgumentException('ปีการศึกษาต้นทางและปลายทางต้องเป็นของสถานศึกษาเดียวกัน');
        }

        if (! $this->academicCalendarService->canEnterHistoricalData(
            $actor,
            $targetYear->id,
            null,
            'students',
            bypassScope: true,
        )) {
            throw new InvalidArgumentException('ปีการศึกษาปลายทางปิดรับข้อมูลและไม่มีรอบกรอกข้อมูลย้อนหลังที่ใช้งานได้');
        }
    }

    /**
     * @param  array<int, array{data: array<string, mixed>, class_warning: string|null, number_warning: string|null}>  $promotions
     * @param  array<int, array<string, mixed>>  $graduates
     * @param  array<int, array<string, mixed>>  $excluded
     */
    private function createWorkbook(
        AcademicYear $sourceYear,
        AcademicYear $targetYear,
        array $promotions,
        array $graduates,
        array $excluded,
    ): Spreadsheet {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator('School Information System')
            ->setTitle("เตรียมเลื่อนชั้น {$sourceYear->year_be} ไป {$targetYear->year_be}")
            ->setDescription('ไฟล์สำหรับตรวจสอบและนำเข้าทะเบียนนักเรียนปีการศึกษาถัดไป')
            ->setCustomProperty('source_academic_year_be', $sourceYear->year_be)
            ->setCustomProperty('target_academic_year_be', $targetYear->year_be);

        $promotionSheet = $spreadsheet->getActiveSheet();
        $promotionSheet->setTitle('เลื่อนชั้น');
        $this->writePromotionSheet($promotionSheet, $promotions, $targetYear);

        $graduateSheet = $spreadsheet->createSheet();
        $graduateSheet->setTitle('จบการศึกษา');
        $this->writeReviewSheet($graduateSheet, $graduates);

        $excludedSheet = $spreadsheet->createSheet();
        $excludedSheet->setTitle('ไม่นำเข้า');
        $this->writeReviewSheet($excludedSheet, $excluded);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * @param  array<int, array{data: array<string, mixed>, class_warning: string|null, number_warning: string|null}>  $promotions
     */
    private function writePromotionSheet(Worksheet $sheet, array $promotions, AcademicYear $targetYear): void
    {
        $headers = StudentImportRowValidator::TEMPLATE_HEADERS;
        $sheet->fromArray($headers, null, 'A1');

        foreach ($promotions as $index => $promotion) {
            $rowNumber = $index + 2;
            $data = $promotion['data'];

            $sheet->setCellValueExplicit("A{$rowNumber}", $data['student_code'], DataType::TYPE_STRING);
            $sheet->setCellValue("B{$rowNumber}", $data['prefix']);
            $sheet->setCellValue("C{$rowNumber}", $data['gender']);
            $sheet->setCellValue("D{$rowNumber}", $data['first_name']);
            $sheet->setCellValue("E{$rowNumber}", $data['last_name']);
            $sheet->setCellValueExplicit("F{$rowNumber}", $data['class_code'], DataType::TYPE_STRING);
            $sheet->setCellValue("G{$rowNumber}", $data['student_number']);
            $sheet->setCellValue("H{$rowNumber}", $data['status']);

            $this->addWarning($sheet, "F{$rowNumber}", $promotion['class_warning']);
            $this->addWarning($sheet, "G{$rowNumber}", $promotion['number_warning']);

            $genderValidation = $sheet->getCell("C{$rowNumber}")->getDataValidation();
            $genderValidation->setType(DataValidation::TYPE_LIST);
            $genderValidation->setErrorStyle(DataValidation::STYLE_STOP);
            $genderValidation->setAllowBlank(false);
            $genderValidation->setShowErrorMessage(true);
            $genderValidation->setFormula1('"ชาย,หญิง,ไม่ระบุ"');

            $statusValidation = $sheet->getCell("H{$rowNumber}")->getDataValidation();
            $statusValidation->setType(DataValidation::TYPE_LIST);
            $statusValidation->setErrorStyle(DataValidation::STYLE_STOP);
            $statusValidation->setAllowBlank(false);
            $statusValidation->setShowErrorMessage(true);
            $statusValidation->setFormula1('"enrolled,graduated,transferred,withdrawn"');
        }

        $lastRow = max(1, count($promotions) + 1);
        $this->styleTable($sheet, 'H', $lastRow);
        $sheet->freezePane('A2');
        $sheet->setAutoFilter("A1:H{$lastRow}");
        $sheet->getStyle('A:A')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->getStyle('F:F')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->getStyle('G:G')->getNumberFormat()->setFormatCode('0');

        if ($lastRow > 1) {
            $sheet->getStyle("C2:C{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("F2:H{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        foreach (['A' => 18, 'B' => 16, 'C' => 14, 'D' => 22, 'E' => 24, 'F' => 14, 'G' => 14, 'H' => 18] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        $sheet->getComment('A1')->getText()->createTextRun('เลขประจำตัวนักเรียนต้องเป็นตัวเลข 5 หลัก');
        $sheet->getComment('C1')->getText()->createTextRun('กรอก ชาย, หญิง หรือ ไม่ระบุ');
        $sheet->getComment('F1')->getText()->createTextRun("รหัสห้องที่เสนอสำหรับปี พ.ศ. {$targetYear->year_be}");
        $sheet->getComment('G1')->getText()->createTextRun('ตรวจสอบเลขที่ที่มีพื้นหลังสีเหลืองก่อนนำเข้า');
    }

    /** @param array<int, array<string, mixed>> $rows */
    private function writeReviewSheet(Worksheet $sheet, array $rows): void
    {
        $headers = [
            'student_code',
            'prefix',
            'gender',
            'first_name',
            'last_name',
            'source_class_code',
            'student_number',
            'source_status',
            'note',
        ];
        $sheet->fromArray($headers, null, 'A1');

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;
            $sheet->setCellValueExplicit("A{$rowNumber}", $row['student_code'], DataType::TYPE_STRING);
            $sheet->setCellValue("B{$rowNumber}", $row['prefix']);
            $sheet->setCellValue("C{$rowNumber}", $row['gender']);
            $sheet->setCellValue("D{$rowNumber}", $row['first_name']);
            $sheet->setCellValue("E{$rowNumber}", $row['last_name']);
            $sheet->setCellValueExplicit("F{$rowNumber}", $row['source_class_code'], DataType::TYPE_STRING);
            $sheet->setCellValue("G{$rowNumber}", $row['student_number']);
            $sheet->setCellValue("H{$rowNumber}", $row['source_status']);
            $sheet->setCellValue("I{$rowNumber}", $row['note']);
        }

        $lastRow = max(1, count($rows) + 1);
        $this->styleTable($sheet, 'I', $lastRow);
        $sheet->freezePane('A2');
        $sheet->setAutoFilter("A1:I{$lastRow}");
        $sheet->getStyle('A:A')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->getStyle('F:F')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->getStyle('G:G')->getNumberFormat()->setFormatCode('0');

        foreach (['A' => 18, 'B' => 16, 'C' => 14, 'D' => 22, 'E' => 24, 'F' => 18, 'G' => 14, 'H' => 20, 'I' => 46] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
    }

    /** @return array<string, mixed> */
    private function reviewRow(StudentEnrollment $enrollment): array
    {
        return [
            'student_code' => $enrollment->student?->student_code ?? '',
            'prefix' => $enrollment->prefix_snapshot,
            'gender' => Student::genderLabel($enrollment->gender_snapshot),
            'first_name' => $enrollment->first_name_snapshot,
            'last_name' => $enrollment->last_name_snapshot,
            'source_class_code' => $enrollment->classGroup?->class_code ?? '',
            'student_number' => $enrollment->student_number,
            'source_status' => StudentEnrollment::statusLabel($enrollment->status),
        ];
    }

    private function styleTable(Worksheet $sheet, string $lastColumn, int $lastRow): void
    {
        $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => self::HEADER_COLOR],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getStyle("A1:{$lastColumn}{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => self::BORDER_COLOR],
                ],
            ],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);
    }

    private function addWarning(Worksheet $sheet, string $cell, ?string $warning): void
    {
        if ($warning === null) {
            return;
        }

        $sheet->getStyle($cell)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB(self::WARNING_COLOR);
        $sheet->getComment($cell)->getText()->createTextRun($warning);
    }
}
