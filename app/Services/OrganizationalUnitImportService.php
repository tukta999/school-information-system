<?php

namespace App\Services;

use App\Models\OrganizationalUnit;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;

class OrganizationalUnitImportService
{
    public const HEADERS = [
        'รหัส',
        'ประเภท',
        'ชื่อกลุ่มสาระ/งาน/ฝ่าย',
        'ลำดับ',
        'สถานะ',
    ];

    public const MAX_ROWS = 1000;

    private const SESSION_PREFIX = 'organizational_unit_import.';

    private const SESSION_LIFETIME_MINUTES = 30;

    public function stage(UploadedFile $file, User $actor, School $school): string
    {
        if (! $file->isValid() || strtolower($file->getClientOriginalExtension()) !== 'xlsx') {
            throw new InvalidArgumentException('ไฟล์ Excel ไม่ถูกต้อง กรุณาใช้ไฟล์ .xlsx จากแม่แบบของระบบ');
        }

        $data = $this->readWorkbook($file->getRealPath());
        $this->validateHeaders($data['headers']);

        if (count($data['rows']) > self::MAX_ROWS) {
            throw new InvalidArgumentException('นำเข้าได้ไม่เกิน '.number_format(self::MAX_ROWS).' รายการต่อครั้ง');
        }

        if ($data['rows'] === []) {
            throw new InvalidArgumentException('ไม่พบข้อมูลกลุ่มสาระ/งาน/ฝ่ายในไฟล์');
        }

        $rows = $this->validateRows($data['rows'], $school);
        $summary = $this->summarize($rows);
        $token = Str::random(40);

        session()->put(self::SESSION_PREFIX.$token, [
            'user_id' => $actor->id,
            'school_id' => $school->id,
            'original_filename' => $file->getClientOriginalName(),
            'created_at' => now()->toIso8601String(),
            'expires_at' => now()->addMinutes(self::SESSION_LIFETIME_MINUTES)->timestamp,
            'rows' => $rows,
            'summary' => $summary,
        ]);

        return $token;
    }

    public function preview(string $token, User $actor, School $school): array
    {
        return $this->stagedPayload($token, $actor, $school);
    }

    public function confirm(string $token, User $actor, School $school): array
    {
        $payload = $this->stagedPayload($token, $actor, $school);

        if ($payload['summary']['invalid'] > 0 || $payload['summary']['valid'] < 1) {
            throw new InvalidArgumentException('ยังมีข้อมูลไม่ถูกต้อง กรุณาแก้ไขไฟล์และอัปโหลดใหม่');
        }

        $created = 0;
        $updated = 0;
        $unchanged = 0;

        try {
            DB::transaction(function () use ($payload, $school, &$created, &$updated, &$unchanged) {
                $codes = collect($payload['rows'])->pluck('code')->all();
                $existingUnits = OrganizationalUnit::query()
                    ->whereIn('code', $codes)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy(fn (OrganizationalUnit $unit) => mb_strtoupper($unit->code, 'UTF-8'));

                foreach ($payload['rows'] as $row) {
                    $current = $existingUnits->get($row['code']);

                    if ($row['existing_id'] !== null) {
                        if (! $current || $current->id !== $row['existing_id']) {
                            throw new InvalidArgumentException('ข้อมูลในระบบเปลี่ยนแปลงหลังการตรวจสอบ กรุณาอัปโหลดไฟล์ใหม่');
                        }

                        if ($current->getRawOriginal('updated_at') !== $row['existing_updated_at']) {
                            throw new InvalidArgumentException("รายการ {$row['code']} ถูกแก้ไขหลังการตรวจสอบ กรุณาอัปโหลดไฟล์ใหม่");
                        }

                        if ((int) $current->school_id !== (int) $school->id) {
                            throw new InvalidArgumentException("รหัส {$row['code']} เป็นของสถานศึกษาอื่น");
                        }

                        if ($current->unit_type !== $row['unit_type'] && $current->hasReferences()) {
                            throw new InvalidArgumentException("ไม่สามารถเปลี่ยนประเภทของรหัส {$row['code']} เนื่องจากมีข้อมูลอ้างอิงแล้ว");
                        }

                        $current->fill($this->attributesForRow($row, $school));

                        if ($current->isDirty()) {
                            $current->save();
                            $updated++;
                        } else {
                            $unchanged++;
                        }

                        continue;
                    }

                    if ($current) {
                        throw new InvalidArgumentException("รหัส {$row['code']} ถูกเพิ่มหลังการตรวจสอบ กรุณาอัปโหลดไฟล์ใหม่");
                    }

                    $unit = OrganizationalUnit::create($this->attributesForRow($row, $school));
                    $existingUnits->put($row['code'], $unit);
                    $created++;
                }
            });
        } catch (QueryException $e) {
            throw new InvalidArgumentException('ข้อมูลชนกับรายการที่มีอยู่ในระบบ กรุณาอัปโหลดไฟล์ใหม่', 0, $e);
        }

        session()->forget(self::SESSION_PREFIX.$token);

        return compact('created', 'updated', 'unchanged');
    }

    public function cancel(string $token, User $actor, School $school): void
    {
        $this->stagedPayload($token, $actor, $school);
        session()->forget(self::SESSION_PREFIX.$token);
    }

    public function template(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('ข้อมูลหน่วยงาน');
        $sheet->fromArray(self::HEADERS, null, 'A1');
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:E1');

        $sheet->getStyle('A1:E1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2F6B5F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);
        $sheet->getColumnDimension('A')->setWidth(18);
        $sheet->getColumnDimension('B')->setWidth(18);
        $sheet->getColumnDimension('C')->setWidth(42);
        $sheet->getColumnDimension('D')->setWidth(12);
        $sheet->getColumnDimension('E')->setWidth(18);
        $sheet->getStyle('A:A')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->getStyle('D:D')->getNumberFormat()->setFormatCode('0');

        $typeValidation = $sheet->getCell('B2')->getDataValidation();
        $typeValidation->setType(DataValidation::TYPE_LIST);
        $typeValidation->setErrorStyle(DataValidation::STYLE_STOP);
        $typeValidation->setAllowBlank(false);
        $typeValidation->setShowErrorMessage(true);
        $typeValidation->setShowDropDown(true);
        $typeValidation->setFormula1('"ฝ่าย,กลุ่มสาระ,งาน"');
        $typeValidation->setSqref('B2:B1001');

        $statusValidation = $sheet->getCell('E2')->getDataValidation();
        $statusValidation->setType(DataValidation::TYPE_LIST);
        $statusValidation->setErrorStyle(DataValidation::STYLE_STOP);
        $statusValidation->setAllowBlank(true);
        $statusValidation->setShowErrorMessage(true);
        $statusValidation->setShowDropDown(true);
        $statusValidation->setFormula1('"เปิดใช้งาน,ปิดใช้งาน"');
        $statusValidation->setSqref('E2:E1001');

        $exampleSheet = $spreadsheet->createSheet();
        $exampleSheet->setTitle('ตัวอย่าง');
        $exampleSheet->fromArray([
            self::HEADERS,
            ['DIV-01', 'ฝ่าย', 'ฝ่ายบริหารวิชาการ', 10, 'เปิดใช้งาน'],
            ['SUB-01', 'กลุ่มสาระ', 'กลุ่มสาระการเรียนรู้ภาษาไทย', 20, 'เปิดใช้งาน'],
            ['WORK-01', 'งาน', 'งานทะเบียนนักเรียน', 30, 'เปิดใช้งาน'],
        ], null, 'A1');
        $exampleSheet->getStyle('A1:E1')->getFont()->setBold(true);
        foreach (['A' => 18, 'B' => 18, 'C' => 42, 'D' => 12, 'E' => 18] as $column => $width) {
            $exampleSheet->getColumnDimension($column)->setWidth($width);
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    public function writeTemplate(Spreadsheet $spreadsheet, string $target): void
    {
        (new Xlsx($spreadsheet))->save($target);
    }

    private function stagedPayload(string $token, User $actor, School $school): array
    {
        $key = self::SESSION_PREFIX.$token;
        $payload = session()->get($key);

        if (! is_array($payload)
            || (int) ($payload['user_id'] ?? 0) !== (int) $actor->id
            || (int) ($payload['school_id'] ?? 0) !== (int) $school->id
            || (int) ($payload['expires_at'] ?? 0) < now()->timestamp) {
            session()->forget($key);

            throw new InvalidArgumentException('ข้อมูลตัวอย่างหมดอายุหรือไม่ถูกต้อง กรุณาอัปโหลดไฟล์ใหม่');
        }

        return $payload;
    }

    private function readWorkbook(string|false $path): array
    {
        if ($path === false || ! is_file($path)) {
            throw new InvalidArgumentException('ไม่สามารถอ่านไฟล์ที่อัปโหลดได้');
        }

        $spreadsheet = null;

        try {
            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(false);
            $spreadsheet = $reader->load($path);
            $sheet = $spreadsheet->getActiveSheet();
            $headers = [];

            for ($column = 1; $column <= count(self::HEADERS); $column++) {
                $value = $this->cellToString($sheet->getCell([$column, 1]));
                $headers[] = ltrim(trim((string) $value), "\xEF\xBB\xBF");
            }

            $rows = [];
            $highestRow = $sheet->getHighestDataRow();

            for ($rowNumber = 2; $rowNumber <= $highestRow; $rowNumber++) {
                $values = [];

                for ($column = 1; $column <= count(self::HEADERS); $column++) {
                    $values[] = $this->cellToString($sheet->getCell([$column, $rowNumber]));
                }

                if (count(array_filter($values, fn ($value) => $value !== null && $value !== '')) === 0) {
                    continue;
                }

                $rows[$rowNumber] = array_combine(self::HEADERS, $values);
            }

            return compact('headers', 'rows');
        } catch (InvalidArgumentException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new InvalidArgumentException('ไม่สามารถอ่านไฟล์ Excel ได้ กรุณาใช้แม่แบบจากระบบ', 0, $e);
        } finally {
            $spreadsheet?->disconnectWorksheets();
        }
    }

    private function validateHeaders(array $headers): void
    {
        if ($headers !== self::HEADERS) {
            throw new InvalidArgumentException('หัวตารางไม่ถูกต้อง กรุณาใช้ไฟล์แม่แบบล่าสุดจากระบบ');
        }
    }

    private function validateRows(array $rawRows, School $school): array
    {
        $normalizedRows = [];
        $codeOccurrences = [];

        foreach ($rawRows as $rowNumber => $raw) {
            $code = mb_strtoupper(trim((string) ($raw['รหัส'] ?? '')), 'UTF-8');
            $codeOccurrences[$code] = ($codeOccurrences[$code] ?? 0) + 1;
            $normalizedRows[$rowNumber] = $this->normalizeRow($rowNumber, $raw, $code);
        }

        $existingUnits = OrganizationalUnit::query()
            ->withCount(OrganizationalUnit::REFERENCE_RELATIONS)
            ->get()
            ->keyBy(fn (OrganizationalUnit $unit) => mb_strtoupper($unit->code, 'UTF-8'));

        foreach ($normalizedRows as &$row) {
            if ($row['code'] !== '' && ($codeOccurrences[$row['code']] ?? 0) > 1) {
                $row['errors'][] = 'รหัสซ้ำกันภายในไฟล์';
            }

            $existing = $existingUnits->get($row['code']);
            $row['existing_id'] = $existing?->id;
            $row['existing_updated_at'] = $existing?->getRawOriginal('updated_at');

            if ($existing && (int) $existing->school_id !== (int) $school->id) {
                $row['errors'][] = 'รหัสนี้เป็นของสถานศึกษาอื่น';
            }

            if ($existing && $existing->reference_count > 0 && $row['unit_type'] !== null && $existing->unit_type !== $row['unit_type']) {
                $row['errors'][] = 'ไม่สามารถเปลี่ยนประเภทได้ เนื่องจากมีข้อมูลอ้างอิงแล้ว';
            }

            if ($row['errors'] !== []) {
                $row['action'] = 'invalid';

                continue;
            }

            if (! $existing) {
                $row['action'] = 'create';

                continue;
            }

            $row['action'] = $this->rowChangesExistingUnit($row, $existing) ? 'update' : 'unchanged';
        }
        unset($row);

        return array_values($normalizedRows);
    }

    private function normalizeRow(int $rowNumber, array $raw, string $code): array
    {
        $errors = [];
        $name = trim((string) ($raw['ชื่อกลุ่มสาระ/งาน/ฝ่าย'] ?? ''));
        $unitType = $this->normalizeType($raw['ประเภท'] ?? null);
        $sortOrder = $this->normalizeSortOrder($raw['ลำดับ'] ?? null);
        $isActive = $this->normalizeStatus($raw['สถานะ'] ?? null);

        if ($code === '') {
            $errors[] = 'กรุณาระบุรหัส';
        } elseif (mb_strlen($code) > 50) {
            $errors[] = 'รหัสยาวเกิน 50 ตัวอักษร';
        } elseif (! preg_match('/^[\pL\pN._-]+$/u', $code)) {
            $errors[] = 'รหัสมีช่องว่างหรืออักขระที่ไม่รองรับ';
        }

        if ($unitType === null) {
            $errors[] = 'ประเภทต้องเป็น ฝ่าย กลุ่มสาระ หรือ งาน';
        }

        if ($name === '') {
            $errors[] = 'กรุณาระบุชื่อ';
        } elseif (mb_strlen($name) > 255) {
            $errors[] = 'ชื่อยาวเกิน 255 ตัวอักษร';
        }

        if ($sortOrder === null) {
            $errors[] = 'ลำดับต้องเป็นจำนวนเต็มตั้งแต่ 0 ถึง 9999';
        }

        if ($isActive === null) {
            $errors[] = 'สถานะต้องเป็น เปิดใช้งาน หรือ ปิดใช้งาน';
        }

        return [
            'row_number' => $rowNumber,
            'code' => $code,
            'unit_type' => $unitType,
            'type_label' => $unitType ? OrganizationalUnit::TYPE_LABELS[$unitType] : trim((string) ($raw['ประเภท'] ?? '')),
            'name_th' => $name,
            'sort_order' => $sortOrder,
            'is_active' => $isActive,
            'status_label' => $isActive === false ? 'ปิดใช้งาน' : 'เปิดใช้งาน',
            'errors' => $errors,
            'action' => 'invalid',
            'existing_id' => null,
            'existing_updated_at' => null,
        ];
    }

    private function normalizeType(mixed $value): ?string
    {
        $normalized = mb_strtolower(trim((string) $value), 'UTF-8');

        return match ($normalized) {
            'ฝ่าย', 'administration_group' => OrganizationalUnit::TYPE_ADMINISTRATION_GROUP,
            'กลุ่มสาระ', 'กลุ่มสาระการเรียนรู้', 'subject_group' => OrganizationalUnit::TYPE_SUBJECT_GROUP,
            'งาน', 'work' => OrganizationalUnit::TYPE_WORK,
            default => null,
        };
    }

    private function normalizeSortOrder(mixed $value): ?int
    {
        $value = trim((string) $value);

        if ($value === '') {
            return 0;
        }

        if (filter_var($value, FILTER_VALIDATE_INT) === false) {
            return null;
        }

        $value = (int) $value;

        return $value >= 0 && $value <= 9999 ? $value : null;
    }

    private function normalizeStatus(mixed $value): ?bool
    {
        $normalized = mb_strtolower(trim((string) $value), 'UTF-8');

        return match ($normalized) {
            '', 'เปิดใช้งาน', 'ใช้งาน', 'active', '1', 'true', 'yes' => true,
            'ปิดใช้งาน', 'inactive', '0', 'false', 'no' => false,
            default => null,
        };
    }

    private function rowChangesExistingUnit(array $row, OrganizationalUnit $unit): bool
    {
        return $unit->unit_type !== $row['unit_type']
            || $unit->name_th !== $row['name_th']
            || (int) $unit->sort_order !== (int) $row['sort_order']
            || (bool) $unit->is_active !== (bool) $row['is_active']
            || $unit->parent_id !== null;
    }

    private function summarize(array $rows): array
    {
        $summary = [
            'total' => count($rows),
            'valid' => 0,
            'invalid' => 0,
            'create' => 0,
            'update' => 0,
            'unchanged' => 0,
        ];

        foreach ($rows as $row) {
            if ($row['errors'] !== []) {
                $summary['invalid']++;

                continue;
            }

            $summary['valid']++;
            $summary[$row['action']]++;
        }

        return $summary;
    }

    private function attributesForRow(array $row, School $school): array
    {
        return [
            'school_id' => $school->id,
            'parent_id' => null,
            'code' => $row['code'],
            'unit_type' => $row['unit_type'],
            'name_th' => $row['name_th'],
            'sort_order' => $row['sort_order'],
            'is_active' => $row['is_active'],
        ];
    }

    private function cellToString(Cell $cell): ?string
    {
        $value = $cell->getValue();

        if ($value === null) {
            return null;
        }

        if (is_float($value) || is_int($value)) {
            $formattedValue = trim($cell->getFormattedValue());

            if (preg_match('/^\d+$/', $formattedValue)) {
                return $formattedValue;
            }

            if (is_float($value) && floor($value) === $value) {
                return (string) (int) $value;
            }

            return rtrim(rtrim(sprintf('%.10F', $value), '0'), '.');
        }

        return trim((string) $value);
    }
}
