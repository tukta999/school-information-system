<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Student;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StudentReportService
{
    private const HEADER_COLOR = '28536B';

    private const BORDER_COLOR = 'D5DEE5';

    private const TOTAL_COLOR = 'DCEAE5';

    private const MALE_COLOR = 'E5F2F8';

    private const FEMALE_COLOR = 'FAE8ED';

    private const UNSPECIFIED_COLOR = 'EEF1F4';

    private const GENDER_COUNT_ATTRIBUTES = [
        Student::GENDER_MALE => 'male_count',
        Student::GENDER_FEMALE => 'female_count',
        Student::GENDER_UNSPECIFIED => 'unspecified_count',
    ];

    /**
     * @return array{
     *     rows: array<int, array<string, mixed>>,
     *     grades: array<int, array<string, mixed>>,
     *     gender_totals: array<string, int>,
     *     total: int,
     *     room_count: int,
     *     inactive_room_count: int
     * }
     */
    public function summary(AcademicYear $academicYear): array
    {
        $report = $this->emptySummary();
        $withCounts = [];

        foreach (self::GENDER_COUNT_ATTRIBUTES as $gender => $attribute) {
            $withCounts["studentEnrollments as {$attribute}"] = fn ($query) => $query->where('gender_snapshot', $gender);
        }

        $classGroups = ClassGroup::query()
            ->forYear($academicYear->id)
            ->withCount($withCounts)
            ->orderBy('grade_level')
            ->orderBy('room_number')
            ->get();

        $gradesByLevel = collect($report['grades'])->keyBy('grade_level');

        foreach ($classGroups as $classGroup) {
            $genderCounts = [];

            foreach (self::GENDER_COUNT_ATTRIBUTES as $gender => $attribute) {
                $genderCounts[$gender] = (int) $classGroup->{$attribute};
                $report['gender_totals'][$gender] += $genderCounts[$gender];
            }

            $row = [
                'grade_level' => $classGroup->grade_level,
                'room_number' => $classGroup->room_number,
                'class_code' => $classGroup->class_code,
                'display_name' => $classGroup->displayName(),
                'is_active' => $classGroup->is_active,
                'gender_counts' => $genderCounts,
                'total' => array_sum($genderCounts),
            ];

            $report['rows'][] = $row;
            $report['total'] += $row['total'];
            $report['room_count']++;
            $report['inactive_room_count'] += $classGroup->is_active ? 0 : 1;

            $grade = $gradesByLevel->get($classGroup->grade_level);
            $grade['rows'][] = $row;
            $grade['room_count']++;
            $grade['total'] += $row['total'];

            foreach (self::GENDER_COUNT_ATTRIBUTES as $gender => $attribute) {
                $grade['gender_counts'][$gender] += $genderCounts[$gender];
            }

            $gradesByLevel->put($classGroup->grade_level, $grade);
        }

        $report['grades'] = $gradesByLevel->sortKeys()->values()->all();

        return $report;
    }

    /** @return array<string, mixed> */
    public function emptySummary(): array
    {
        $genderCounts = array_fill_keys(array_keys(self::GENDER_COUNT_ATTRIBUTES), 0);
        $grades = [];

        for ($gradeLevel = ClassGroup::MIN_GRADE_LEVEL; $gradeLevel <= ClassGroup::MAX_GRADE_LEVEL; $gradeLevel++) {
            $grades[] = [
                'grade_level' => $gradeLevel,
                'room_count' => 0,
                'rows' => [],
                'gender_counts' => $genderCounts,
                'total' => 0,
            ];
        }

        return [
            'rows' => [],
            'grades' => $grades,
            'gender_totals' => $genderCounts,
            'total' => 0,
            'room_count' => 0,
            'inactive_room_count' => 0,
        ];
    }

    public function workbook(AcademicYear $academicYear): Spreadsheet
    {
        $report = $this->summary($academicYear);
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getDefaultStyle()->getFont()->setName('TH Sarabun New')->setSize(14);
        $spreadsheet->getProperties()
            ->setCreator('School Information System')
            ->setTitle("รายงานจำนวนนักเรียน ปีการศึกษา {$academicYear->year_be}")
            ->setDescription('รายงานจำนวนนักเรียนแยกตามระดับชั้น ห้อง และเพศ')
            ->setCustomProperty('academic_year_be', $academicYear->year_be);

        $classSheet = $spreadsheet->getActiveSheet();
        $classSheet->setTitle('สรุปรายห้อง');
        $this->writeClassSheet($classSheet, $academicYear, $report);

        $gradeSheet = $spreadsheet->createSheet();
        $gradeSheet->setTitle('สรุประดับชั้น');
        $this->writeGradeSheet($gradeSheet, $academicYear, $report);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    public function filename(AcademicYear $academicYear): string
    {
        return "student-summary-{$academicYear->year_be}.xlsx";
    }

    /** @param array<string, mixed> $report */
    private function writeClassSheet(Worksheet $sheet, AcademicYear $academicYear, array $report): void
    {
        $lastColumn = 'E';
        $this->writeTitle($sheet, $lastColumn, $academicYear, 'สรุปจำนวนนักเรียนรายห้อง');

        $headers = [
            'ห้องเรียน',
            Student::genderLabel(Student::GENDER_MALE),
            Student::genderLabel(Student::GENDER_FEMALE),
            Student::genderLabel(Student::GENDER_UNSPECIFIED),
            'รวม',
        ];
        $sheet->fromArray($headers, null, 'A4');

        $rowNumber = 5;
        $firstDataRow = $rowNumber;

        foreach ($report['rows'] as $row) {
            $sheet->setCellValue("A{$rowNumber}", $row['display_name']);
            $sheet->setCellValue("B{$rowNumber}", $row['gender_counts'][Student::GENDER_MALE]);
            $sheet->setCellValue("C{$rowNumber}", $row['gender_counts'][Student::GENDER_FEMALE]);
            $sheet->setCellValue("D{$rowNumber}", $row['gender_counts'][Student::GENDER_UNSPECIFIED]);
            $sheet->setCellValue("E{$rowNumber}", $row['total']);

            $rowNumber++;
        }

        $lastDataRow = $rowNumber - 1;

        if ($report['room_count'] === 0) {
            $sheet->mergeCells("A{$rowNumber}:E{$rowNumber}");
            $sheet->setCellValue("A{$rowNumber}", 'ไม่มีข้อมูลห้องเรียนในปีการศึกษานี้');
            $sheet->getStyle("A{$rowNumber}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $rowNumber++;
        } else {
            $sheet->setAutoFilter("A4:E{$lastDataRow}");
        }

        $totalRow = $rowNumber;
        $sheet->setCellValue("A{$totalRow}", 'รวมทั้งปีการศึกษา');
        $sheet->setCellValue("B{$totalRow}", $report['gender_totals'][Student::GENDER_MALE]);
        $sheet->setCellValue("C{$totalRow}", $report['gender_totals'][Student::GENDER_FEMALE]);
        $sheet->setCellValue("D{$totalRow}", $report['gender_totals'][Student::GENDER_UNSPECIFIED]);
        $sheet->setCellValue("E{$totalRow}", $report['total']);

        $this->styleHeader($sheet, 'A4:E4');
        $this->styleTable($sheet, "A4:E{$totalRow}");
        $this->styleGenderColumns($sheet, $firstDataRow, $totalRow - 1, 'B', 'C', 'D');
        $this->styleTotalRow($sheet, "A{$totalRow}:E{$totalRow}");

        if ($lastDataRow >= $firstDataRow) {
            $sheet->getStyle("A{$firstDataRow}:A{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $sheet->getStyle("B5:E{$totalRow}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("B5:E{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->freezePane('A5');
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
        $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(1, 4);

        foreach (['A' => 20, 'B' => 14, 'C' => 14, 'D' => 16, 'E' => 14] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
    }

    /** @param array<string, mixed> $report */
    private function writeGradeSheet(Worksheet $sheet, AcademicYear $academicYear, array $report): void
    {
        $lastColumn = 'F';
        $this->writeTitle($sheet, $lastColumn, $academicYear, 'สรุปจำนวนนักเรียนตามระดับชั้น');

        $headers = [
            'ระดับชั้น',
            'จำนวนห้อง',
            Student::genderLabel(Student::GENDER_MALE),
            Student::genderLabel(Student::GENDER_FEMALE),
            Student::genderLabel(Student::GENDER_UNSPECIFIED),
            'รวม',
        ];
        $sheet->fromArray($headers, null, 'A4');

        $rowNumber = 5;

        foreach ($report['grades'] as $grade) {
            $sheet->setCellValue("A{$rowNumber}", "ม.{$grade['grade_level']}");
            $sheet->setCellValue("B{$rowNumber}", $grade['room_count']);
            $sheet->setCellValue("C{$rowNumber}", $grade['gender_counts'][Student::GENDER_MALE]);
            $sheet->setCellValue("D{$rowNumber}", $grade['gender_counts'][Student::GENDER_FEMALE]);
            $sheet->setCellValue("E{$rowNumber}", $grade['gender_counts'][Student::GENDER_UNSPECIFIED]);
            $sheet->setCellValue("F{$rowNumber}", $grade['total']);
            $rowNumber++;
        }

        $totalRow = $rowNumber;
        $sheet->setCellValue("A{$totalRow}", 'รวมทั้งปีการศึกษา');
        $sheet->setCellValue("B{$totalRow}", $report['room_count']);
        $sheet->setCellValue("C{$totalRow}", $report['gender_totals'][Student::GENDER_MALE]);
        $sheet->setCellValue("D{$totalRow}", $report['gender_totals'][Student::GENDER_FEMALE]);
        $sheet->setCellValue("E{$totalRow}", $report['gender_totals'][Student::GENDER_UNSPECIFIED]);
        $sheet->setCellValue("F{$totalRow}", $report['total']);

        $this->styleHeader($sheet, 'A4:F4');
        $this->styleTable($sheet, "A4:F{$totalRow}");
        $this->styleGenderColumns($sheet, 5, $totalRow - 1, 'C', 'D', 'E');
        $this->styleTotalRow($sheet, "A{$totalRow}:F{$totalRow}");
        $sheet->getStyle("B5:F{$totalRow}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("B5:F{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->freezePane('A5');
        $sheet->getPageSetup()->setFitToWidth(1)->setFitToHeight(0);
        $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(1, 4);

        foreach (['A' => 20, 'B' => 16, 'C' => 14, 'D' => 14, 'E' => 16, 'F' => 14] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
    }

    private function writeTitle(Worksheet $sheet, string $lastColumn, AcademicYear $academicYear, string $title): void
    {
        $sheet->mergeCells("A1:{$lastColumn}1");
        $sheet->mergeCells("A2:{$lastColumn}2");
        $sheet->setCellValue('A1', $title);
        $sheet->setCellValue('A2', 'ปีการศึกษา พ.ศ. '.$academicYear->year_be.' | สร้างเมื่อ '.now('Asia/Bangkok')->format('d/m/Y H:i'));
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(20)->getColor()->setRGB(self::HEADER_COLOR);
        $sheet->getStyle('A2')->getFont()->setSize(12)->getColor()->setRGB('60717D');
        $sheet->getStyle("A1:{$lastColumn}2")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(30);
        $sheet->getRowDimension(2)->setRowHeight(22);
    }

    private function styleHeader(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::HEADER_COLOR]],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(32);
    }

    private function styleTable(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => self::BORDER_COLOR],
                ],
            ],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
    }

    private function styleTotalRow(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::TOTAL_COLOR]],
        ]);
    }

    private function styleGenderColumns(
        Worksheet $sheet,
        int $firstRow,
        int $lastRow,
        string $maleColumn,
        string $femaleColumn,
        string $unspecifiedColumn,
    ): void {
        if ($lastRow < $firstRow) {
            return;
        }

        foreach ([
            $maleColumn => self::MALE_COLOR,
            $femaleColumn => self::FEMALE_COLOR,
            $unspecifiedColumn => self::UNSPECIFIED_COLOR,
        ] as $column => $color) {
            $sheet->getStyle("{$column}{$firstRow}:{$column}{$lastRow}")->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setRGB($color);
        }
    }
}
