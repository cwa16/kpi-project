<?php

namespace App\Services;

use App\Models\Actual;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Protection;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use ZipArchive;

class IndividualActualExcelService
{
    public const MONTH_NAMES = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public const FILTER_LABELS = [
        'unfilled' => 'KPI yang Belum Diinput',
        'filled' => 'KPI yang Sudah Diinput',
        'both' => 'Kombinasi Keduanya (Sudah & Belum Diinput)',
    ];

    /**
     * Build an Excel workbook template pre-filled with the employee's active KPI targets.
     */
    public function generateTemplate(Employee $employee, int $year, int $semester, ?int $month = null, string $inputFilter = 'both'): Spreadsheet
    {
        $departmentName = DB::table('departments')
            ->where('id', $employee->department_id)
            ->value('name') ?? '-';

        $targets = DB::table('targets')
            ->leftJoin('target_units', 'targets.target_unit_id', '=', 'target_units.id')
            ->where('targets.employee_id', $employee->id)
            ->where('targets.is_active', 1)
            ->whereYear('targets.date', $year)
            ->select(
                'targets.id as target_id',
                'targets.code',
                'targets.indicator',
                'targets.period',
                'targets.unit',
                'targets.trend',
                'targets.weighting',
                'targets.calculation',
                'targets.supporting_document',
                'targets.detail',
                'target_units.target_1',
                'target_units.target_2',
                'target_units.target_3',
                'target_units.target_4',
                'target_units.target_5',
                'target_units.target_6',
                'target_units.target_7',
                'target_units.target_8',
                'target_units.target_9',
                'target_units.target_10',
                'target_units.target_11',
                'target_units.target_12'
            )
            ->orderBy('targets.id')
            ->get();

        $existingActuals = DB::table('actuals')
            ->where('employee_id', $employee->id)
            ->whereYear('date', $year)
            ->get()
            ->keyBy(function ($item) {
                $m = (int) Carbon::parse($item->date)->format('m');
                return $item->kpi_code . '|' . $m;
            });

        $monthsToInclude = $month ? [$month] : ($semester === 1 ? range(1, 6) : range(7, 12));

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Input KPI Aktual');

        // Header & Metadata block (Rows 1-4)
        $sheet->mergeCells('A1:N1');
        $sheet->setCellValue('A1', 'TEMPLATE INPUT REALISASI (ACTUAL) KPI INDIVIDU');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1D4ED8']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $sheet->setCellValue('A2', 'NIK');
        $sheet->setCellValueExplicit('B2', (string) $employee->nik, DataType::TYPE_STRING);
        $sheet->setCellValue('C2', 'Nama Karyawan');
        $sheet->setCellValue('D2', $employee->name);
        $sheet->setCellValue('E2', 'Departemen');
        $sheet->setCellValue('F2', $departmentName);
        $sheet->setCellValue('G2', 'Jabatan');
        $sheet->setCellValue('H2', $employee->occupation ?? '-');

        $sheet->setCellValue('A3', 'Tahun');
        $sheet->setCellValue('B3', $year);
        $sheet->setCellValue('C3', 'Semester');
        $sheet->setCellValue('D3', $semester);
        $sheet->setCellValue('E3', 'Employee ID');
        $sheet->setCellValue('F3', $employee->id);
        $sheet->setCellValue('G3', 'Kategori KPI');
        $sheet->mergeCells('H3:N3');
        $filterLabel = self::FILTER_LABELS[$inputFilter] ?? self::FILTER_LABELS['both'];
        $sheet->setCellValue('H3', $filterLabel . ' — Isi kolom berwarna kuning (Aktual, Komentar, Evidence). Lihat sheet "Panduan Pengisian".');

        $sheet->getStyle('A2:N3')->applyFromArray([
            'font' => ['size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EFF6FF']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'BFDBFE']]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        foreach (['A2', 'C2', 'E2', 'G2', 'A3', 'C3', 'E3', 'G3'] as $labelCell) {
            $sheet->getStyle($labelCell)->getFont()->setBold(true);
        }
        $sheet->getRowDimension(2)->setRowHeight(20);
        $sheet->getRowDimension(3)->setRowHeight(20);

        $sheet->mergeCells('A4:N4');
        $sheet->setCellValue(
            'A4',
            'Evidence bisa berupa: (1) Foto disisipkan langsung ke sel kolom M (Insert -> Pictures -> Place over Cells), ATAU (2) Tulis nama file PDF/Foto di kolom M lalu upload file-nya saat import.'
        );
        $sheet->getStyle('A4')->applyFromArray([
            'font' => ['italic' => true, 'size' => 9, 'color' => ['rgb' => '1E3A8A']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DBEAFE']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(20);

        // Table Header (Row 5)
        $headers = [
            'A' => 'Target ID',
            'B' => 'Kode KPI',
            'C' => 'Item KPI',
            'D' => 'Periode',
            'E' => 'Satuan',
            'F' => 'Trend',
            'G' => 'Bulan (Angka)',
            'H' => 'Bulan',
            'I' => 'Target',
            'J' => 'Aktual (Isi)',
            'K' => '% Pencapaian',
            'L' => 'Komentar (Opsional)',
            'M' => 'Evidence (Foto / Nama File PDF/Foto)',
            'N' => 'Status Saat Ini',
        ];

        foreach ($headers as $col => $text) {
            $sheet->setCellValue("{$col}5", $text);
        }

        $sheet->getStyle('A5:N5')->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E40AF']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '93C5FD']]],
        ]);
        // Highlight editable header columns in amber/gold accent
        $sheet->getStyle('J5')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('B45309');
        $sheet->getStyle('L5:M5')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('B45309');
        $sheet->getRowDimension(5)->setRowHeight(28);

        // Populate Rows
        $rowIdx = 6;
        $userRole = auth()->user()->role ?? '';

        foreach ($targets as $target) {
            foreach ($monthsToInclude as $m) {
                $targetCol = 'target_' . $m;
                $rawTarget = $target->$targetCol;
                $existing = $existingActuals->get($target->code . '|' . $m);

                // Match input-actual-employee behavior: only include months with non-null target (or already inputted actual)
                if ($rawTarget === null && !$existing) {
                    continue;
                }

                // Filter by KPI input status
                if ($inputFilter === 'unfilled' && $existing !== null) {
                    continue;
                }
                if ($inputFilter === 'filled' && $existing === null) {
                    continue;
                }

                $displayTarget = $this->normalizeTargetValue($rawTarget, (string) $target->unit);
                $isLocked = $existing && in_array($existing->status, ['Approved', 'Invalid'], true) && $userRole !== 'Approver';

                $statusText = 'Belum Diisi';
                if ($existing) {
                    $hasFile = !empty($existing->record_file);
                    $statusText = $existing->status ?: 'Filled';
                    if ($isLocked) {
                        $statusText .= ' (Terkunci)';
                    } elseif ($hasFile) {
                        $statusText .= ' (Evidence Ada)';
                    } else {
                        $statusText .= ' (Tanpa Evidence)';
                    }
                }

                $sheet->setCellValue("A{$rowIdx}", $target->target_id);
                $sheet->setCellValueExplicit("B{$rowIdx}", (string) $target->code, DataType::TYPE_STRING);
                $sheet->setCellValue("C{$rowIdx}", $target->indicator);
                $sheet->setCellValue("D{$rowIdx}", $target->period);
                $sheet->setCellValue("E{$rowIdx}", $target->unit);
                $sheet->setCellValue("F{$rowIdx}", $target->trend ?? '');
                $sheet->setCellValue("G{$rowIdx}", $m);
                $sheet->setCellValue("H{$rowIdx}", self::MONTH_NAMES[$m] ?? (string) $m);

                if ($displayTarget !== null) {
                    $sheet->setCellValue("I{$rowIdx}", $displayTarget);
                } else {
                    $sheet->setCellValue("I{$rowIdx}", '');
                }

                if ($existing && $existing->actual !== null && $existing->actual !== '') {
                    $sheet->setCellValue("J{$rowIdx}", is_numeric($existing->actual) ? (float) $existing->actual : $existing->actual);
                } else {
                    $sheet->setCellValue("J{$rowIdx}", '');
                }

                // Live Excel achievement formula
                $formula = $this->buildExcelAchievementFormula(
                    $rowIdx,
                    $displayTarget ?? 0.0,
                    (string) $target->unit,
                    $target->trend
                );
                $sheet->setCellValue("K{$rowIdx}", $formula);
                $sheet->getStyle("K{$rowIdx}")->getNumberFormat()->setFormatCode('0%');

                $sheet->setCellValue("L{$rowIdx}", $existing->comment ?? '');
                $sheet->setCellValue("M{$rowIdx}", '');
                $sheet->setCellValue("N{$rowIdx}", $statusText);

                // Row Styling
                $baseBg = ($rowIdx % 2 === 0) ? 'FFFFFF' : 'F8FAFC';
                $sheet->getStyle("A{$rowIdx}:N{$rowIdx}")->applyFromArray([
                    'font' => ['size' => 10],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $baseBg]],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                ]);

                $sheet->getStyle("C{$rowIdx}")->getAlignment()->setWrapText(true);
                $sheet->getStyle("L{$rowIdx}:N{$rowIdx}")->getAlignment()->setWrapText(true);
                $sheet->getStyle("A{$rowIdx}:B{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("D{$rowIdx}:H{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("I{$rowIdx}:K{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle("K{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("N{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                if (in_array((string) $target->unit, ['Rp', 'Rp/Kg', 'Kg', 'Kg/Tap'], true)) {
                    $sheet->getStyle("I{$rowIdx}:J{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0.##');
                } else {
                    $sheet->getStyle("I{$rowIdx}:J{$rowIdx}")->getNumberFormat()->setFormatCode('0.##');
                }

                if ($isLocked) {
                    $sheet->getStyle("J{$rowIdx}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');
                    $sheet->getStyle("L{$rowIdx}:M{$rowIdx}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');
                } else {
                    // Editable cells highlighted & unlocked
                    foreach (['J', 'L', 'M'] as $editableCol) {
                        $sheet->getStyle("{$editableCol}{$rowIdx}")->getFill()
                            ->setFillType(Fill::FILL_SOLID)
                            ->getStartColor()->setRGB('FEF9C3');
                        $sheet->getStyle("{$editableCol}{$rowIdx}")->getProtection()
                            ->setLocked(Protection::PROTECTION_UNPROTECTED);
                    }
                }

                $sheet->getRowDimension($rowIdx)->setRowHeight(42);
                $rowIdx++;
            }
        }

        // Column widths
        $widths = [
            'A' => 11,
            'B' => 13,
            'C' => 38,
            'D' => 12,
            'E' => 10,
            'F' => 10,
            'G' => 13,
            'H' => 13,
            'I' => 14,
            'J' => 15,
            'K' => 14,
            'L' => 26,
            'M' => 34,
            'N' => 22,
        ];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        // Freeze header rows and protect structure while allowing image insertion & row resizing
        $sheet->freezePane('A6');
        $protection = $sheet->getProtection();
        $protection->setSheet(true);
        $protection->setObjects(false);
        $protection->setFormatRows(false);
        $protection->setFormatColumns(false);
        $protection->setSelectLockedCells(false);
        $protection->setSelectUnlockedCells(false);

        // Sheet 2: Instructions
        $guide = $spreadsheet->createSheet();
        $guide->setTitle('Panduan Pengisian');
        $guideLines = [
            ['PANDUAN PENGISIAN EXCEL ACTUAL KPI INDIVIDU'],
            ['1. Buka sheet "Input KPI Aktual". Jangan mengubah Target ID, Kode KPI, Bulan (Angka), atau Target.'],
            ['2. Isi kolom J ("Aktual (Isi)") pada baris KPI dan bulan yang ingin dilaporkan. Baris yang Aktual-nya kosong tidak akan diimport.'],
            ['3. Untuk KPI dengan satuan "%", ketik angka persentase langsung (misal: target 80, realisasi 85 -> ketik 85).'],
            ['4. Kolom K ("% Pencapaian") terhitung otomatis sebagai preview di Excel dan akan dihitung ulang oleh sistem saat import.'],
            ['5. Kolom L ("Komentar") bersifat opsional.'],
            ['6. Kolom M ("Evidence") mendukung Foto (.jpg/.jpeg/.png) maupun PDF (.pdf) dengan 3 cara fleksibel:'],
            ['   a. Sisipkan Foto langsung di sel kolom M baris terkait (Excel: Insert -> Pictures -> Place over Cells).'],
            ['   b. Tulis nama file evidence di kolom M (contoh: laporan_jan.pdf atau bukti_kpi1.jpg), lalu upload file-file tersebut (atau .zip) di halaman Import.'],
            ['   c. Kosongkan dulu kolom M, lalu pilih/upload file PDF atau Foto langsung per baris pada halaman Preview Import sebelum disimpan.'],
            ['7. Setelah selesai mengisi, simpan file Excel (.xlsx), lalu upload kembali melalui menu Import Excel & Evidence pada aplikasi.'],
        ];
        foreach ($guideLines as $idx => $line) {
            $r = $idx + 1;
            $guide->setCellValue("A{$r}", $line[0]);
            $guide->getRowDimension($r)->setRowHeight(22);
        }
        $guide->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $guide->getColumnDimension('A')->setWidth(120);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Parse uploaded Excel workbook + optional bulk/zip evidence files into preview rows.
     */
    public function parseUploadedWorkbook(
        string $xlsxPath,
        Employee $employee,
        int $year,
        int $semester,
        array $uploadedEvidenceFiles = [],
        ?string $zipPath = null,
        string $previewToken = '',
        string $inputFilter = 'both'
    ): array {
        $spreadsheet = IOFactory::load($xlsxPath);
        $sheet = $spreadsheet->getSheetByName('Input KPI Aktual') ?? $spreadsheet->getActiveSheet();

        // Validate template metadata if present
        $metaEmployeeId = trim((string) $sheet->getCell('F3')->getCalculatedValue());
        $metaNik = trim((string) $sheet->getCell('B2')->getCalculatedValue());
        $metaYear = trim((string) $sheet->getCell('B3')->getCalculatedValue());

        if ($metaEmployeeId !== '' && (int) $metaEmployeeId !== (int) $employee->id) {
            throw new \InvalidArgumentException(
                "Template Excel ini milik karyawan lain (Employee ID: {$metaEmployeeId}, NIK: {$metaNik}). Silakan download ulang template untuk {$employee->name}."
            );
        }

        if ($metaYear !== '' && (int) $metaYear !== $year) {
            throw new \InvalidArgumentException(
                "Template Excel ini untuk tahun {$metaYear}, bukan tahun {$year}. Silakan pilih tahun yang sesuai atau download ulang template."
            );
        }

        $tempDir = public_path('temp/import_preview/' . $previewToken);
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        // Index uploaded evidence files and zip contents by filename
        $evidencePool = $this->buildEvidencePool($uploadedEvidenceFiles, $zipPath, $tempDir);

        // Extract embedded drawings (photos) per row
        $drawingsByRow = $this->extractDrawingsByRow($sheet, $tempDir);

        // Load employee targets & existing actuals
        $targetsById = DB::table('targets')
            ->leftJoin('target_units', 'targets.target_unit_id', '=', 'target_units.id')
            ->where('targets.employee_id', $employee->id)
            ->where('targets.is_active', 1)
            ->whereYear('targets.date', $year)
            ->select(
                'targets.*',
                'target_units.target_1',
                'target_units.target_2',
                'target_units.target_3',
                'target_units.target_4',
                'target_units.target_5',
                'target_units.target_6',
                'target_units.target_7',
                'target_units.target_8',
                'target_units.target_9',
                'target_units.target_10',
                'target_units.target_11',
                'target_units.target_12'
            )
            ->get()
            ->keyBy('id');

        $targetsByCode = $targetsById->keyBy('code');

        $existingActuals = DB::table('actuals')
            ->where('employee_id', $employee->id)
            ->whereYear('date', $year)
            ->get()
            ->keyBy(function ($item) {
                $m = (int) Carbon::parse($item->date)->format('m');
                return $item->kpi_code . '|' . $m;
            });

        $actualDeadline = DB::table('setting_actual_deadlines')->first();
        $deadlineDay = (int) ($actualDeadline->open_until ?? 15);
        $currentDay = (int) now()->format('d');
        $userRole = auth()->user()->role ?? '';

        $highestRow = $sheet->getHighestDataRow();
        // Also consider rows that only have drawings attached
        if (!empty($drawingsByRow)) {
            $highestRow = max($highestRow, max(array_keys($drawingsByRow)));
        }

        $parsedRows = [];
        for ($r = 6; $r <= $highestRow; $r++) {
            $targetIdRaw = trim((string) $sheet->getCell("A{$r}")->getCalculatedValue());
            $kpiCode = trim((string) $sheet->getCell("B{$r}")->getCalculatedValue());
            $monthRaw = trim((string) $sheet->getCell("G{$r}")->getCalculatedValue());

            if ($targetIdRaw === '' && $kpiCode === '') {
                continue;
            }

            $actualCell = $sheet->getCell("J{$r}");
            $actualRawValue = $actualCell->getCalculatedValue();
            $hasEmbeddedImage = isset($drawingsByRow[$r]) && count($drawingsByRow[$r]) > 0;
            $evidenceText = trim((string) $sheet->getCell("M{$r}")->getCalculatedValue());
            $commentText = trim((string) $sheet->getCell("L{$r}")->getCalculatedValue());

            // Skip completely unfilled rows (no actual entered and no new evidence attached)
            if (($actualRawValue === null || trim((string) $actualRawValue) === '') && !$hasEmbeddedImage && $evidenceText === '') {
                continue;
            }

            $targetObj = null;
            if ($targetIdRaw !== '' && $targetsById->has((int) $targetIdRaw)) {
                $targetObj = $targetsById->get((int) $targetIdRaw);
            } elseif ($kpiCode !== '' && $targetsByCode->has($kpiCode)) {
                $targetObj = $targetsByCode->get($kpiCode);
            }

            $monthNum = $this->parseMonthNumber($monthRaw, (string) $sheet->getCell("H{$r}")->getCalculatedValue());

            $errors = [];
            $warnings = [];

            if (!$targetObj) {
                $errors[] = "Target KPI '{$kpiCode}' (ID: {$targetIdRaw}) tidak ditemukan atau tidak aktif di tahun {$year}.";
            }
            if ($monthNum < 1 || $monthNum > 12) {
                $errors[] = "Bulan tidak valid pada baris {$r}.";
            }

            $actualNumeric = $this->parseActualCellValue(
                $actualRawValue,
                $actualCell->getStyle()->getNumberFormat()->getFormatCode(),
                $targetObj->unit ?? ''
            );

            if ($actualNumeric === null) {
                $errors[] = 'Nilai Aktual kosong atau bukan angka yang valid.';
            }

            $targetNumeric = 0.0;
            $targetIsZero = false;
            $achievement = '0%';
            $existing = null;

            if ($targetObj && $monthNum >= 1 && $monthNum <= 12) {
                $targetCol = 'target_' . $monthNum;
                $rawTarget = $targetObj->$targetCol;
                $targetNumeric = $this->normalizeTargetValue($rawTarget, (string) $targetObj->unit) ?? 0.0;
                $targetIsZero = ((float) ($rawTarget ?? 0) == 0.0);

                if ($actualNumeric !== null) {
                    $achievement = $this->calculateAchievement(
                        $targetNumeric,
                        $actualNumeric,
                        (string) $targetObj->unit,
                        $targetObj->trend,
                        $targetIsZero
                    );
                }

                $existing = $existingActuals->get($targetObj->code . '|' . $monthNum);

                // Enforce chosen KPI filter mode
                if ($inputFilter === 'unfilled' && $existing !== null) {
                    $errors[] = "Dilewati: Opsi import memilih 'KPI yang Belum Diinput', sedangkan bulan ini sudah pernah diinput (Status: " . ($existing->status ?: 'Filled') . ").";
                } elseif ($inputFilter === 'filled' && $existing === null) {
                    $errors[] = "Dilewati: Opsi import memilih 'KPI yang Sudah Diinput', sedangkan bulan ini belum pernah diinput sebelumnya.";
                }

                // Check approval lock
                if ($existing && in_array($existing->status, ['Approved', 'Invalid'], true) && $userRole !== 'Approver') {
                    $errors[] = "Data sudah berstatus '{$existing->status}' dan terkunci (hanya Approver yang dapat mengubah).";
                }

                // Check deadline
                $isRevised = $existing && $existing->status === 'Revise';
                if (!$isRevised && $currentDay > $deadlineDay && in_array($userRole, ['', 'Inputer', 'Checker 1', 'Checker 2', 'Mng Approver'], true)) {
                    $errors[] = "Sudah melewati batas tanggal pengisian KPI (tgl {$deadlineDay}).";
                }
            }

            // Resolve evidence for this row
            $evidenceSource = 'none';
            $evidenceLabel = '';
            $tempEvidenceFiles = []; // relative paths inside tempDir or absolute paths
            $previewImageUrls = [];

            if ($hasEmbeddedImage) {
                $evidenceSource = 'excel_image';
                $tempEvidenceFiles = array_column($drawingsByRow[$r], 'path');
                $previewImageUrls = array_column($drawingsByRow[$r], 'url');
                $evidenceLabel = count($tempEvidenceFiles) . ' foto dari Excel';
            } elseif ($evidenceText !== '') {
                $matched = $this->matchEvidenceFile($evidenceText, $evidencePool);
                if ($matched) {
                    $evidenceSource = 'matched_file';
                    $tempEvidenceFiles = [$matched['path']];
                    $previewImageUrls = $matched['is_image'] ? [$matched['url']] : [];
                    $evidenceLabel = $matched['original_name'];
                } else {
                    $warnings[] = "File '{$evidenceText}' belum ditemukan di lampiran upload. Anda dapat memilih file-nya langsung di baris ini.";
                }
            }

            if ($evidenceSource === 'none' && $existing && !empty($existing->record_file)) {
                $evidenceSource = 'existing_db';
                $evidenceLabel = 'Evidence sebelumnya (' . $existing->record_file . ')';
            }

            $parsedRows[] = [
                'row_index' => $r,
                'target_id' => $targetObj->id ?? (int) $targetIdRaw,
                'kpi_code' => $targetObj->code ?? $kpiCode,
                'kpi_item' => $targetObj->indicator ?? (string) $sheet->getCell("C{$r}")->getCalculatedValue(),
                'kpi_unit' => $targetObj->unit ?? (string) $sheet->getCell("E{$r}")->getCalculatedValue(),
                'review_period' => $targetObj->period ?? (string) $sheet->getCell("D{$r}")->getCalculatedValue(),
                'trend' => $targetObj->trend ?? (string) $sheet->getCell("F{$r}")->getCalculatedValue(),
                'month' => $monthNum,
                'month_name' => self::MONTH_NAMES[$monthNum] ?? (string) $monthNum,
                'target' => $targetNumeric,
                'actual' => $actualNumeric,
                'kpi_percentage' => $achievement,
                'comment' => $commentText,
                'evidence_requested_name' => $evidenceText,
                'evidence_source' => $evidenceSource,
                'evidence_label' => $evidenceLabel,
                'temp_evidence_files' => $tempEvidenceFiles,
                'preview_image_urls' => $previewImageUrls,
                'existing_record_file' => $existing->record_file ?? null,
                'existing_status' => $existing->status ?? null,
                'errors' => $errors,
                'warnings' => $warnings,
                'can_save' => empty($errors),
            ];
        }

        return [
            'preview_token' => $previewToken,
            'input_filter' => $inputFilter,
            'rows' => $parsedRows,
            'pool_count' => count($evidencePool),
        ];
    }

    /**
     * Save confirmed rows to `actuals` table and convert/move evidence files into `public/record_files`.
     */
    public function commitRows(
        Employee $employee,
        int $year,
        array $selectedIndices,
        array $rowsPayload,
        array $perRowFiles,
        string $previewToken,
        Authenticatable $authUser,
        string $inputFilter = 'both'
    ): array {
        $departmentName = DB::table('departments')
            ->where('id', $employee->department_id)
            ->value('name') ?? '';

        $targetsById = DB::table('targets')
            ->leftJoin('target_units', 'targets.target_unit_id', '=', 'target_units.id')
            ->where('targets.employee_id', $employee->id)
            ->where('targets.is_active', 1)
            ->whereYear('targets.date', $year)
            ->select(
                'targets.*',
                'target_units.target_1',
                'target_units.target_2',
                'target_units.target_3',
                'target_units.target_4',
                'target_units.target_5',
                'target_units.target_6',
                'target_units.target_7',
                'target_units.target_8',
                'target_units.target_9',
                'target_units.target_10',
                'target_units.target_11',
                'target_units.target_12'
            )
            ->get()
            ->keyBy('id');

        $actualDeadline = DB::table('setting_actual_deadlines')->first();
        $deadlineDay = (int) ($actualDeadline->open_until ?? 15);
        $currentDay = (int) now()->format('d');
        $userRole = $authUser->role ?? '';

        $inputBy = in_array($userRole, ['Approver', 'Checker Div 1', 'Checker Div 2'], true)
            ? $employee->name
            : ($authUser->name ?? $employee->name);

        $savedCount = 0;
        $skippedErrors = [];

        DB::beginTransaction();
        try {
            foreach ($selectedIndices as $idx) {
                if (!isset($rowsPayload[$idx])) {
                    continue;
                }

                $row = $rowsPayload[$idx];
                $targetId = (int) ($row['target_id'] ?? 0);
                $month = (int) ($row['month'] ?? 0);
                $targetObj = $targetsById->get($targetId);

                if (!$targetObj || $month < 1 || $month > 12) {
                    $skippedErrors[] = "Baris #{$idx}: Target KPI atau bulan tidak valid.";
                    continue;
                }

                $actualRaw = $row['actual'] ?? null;
                if ($actualRaw === null || $actualRaw === '' || !is_numeric($actualRaw)) {
                    $skippedErrors[] = "{$targetObj->code} ({$month}): Nilai Aktual tidak valid.";
                    continue;
                }
                $actualVal = (float) $actualRaw;

                $date = Carbon::createFromDate($year, $month, 1)->startOfMonth();
                $semester = ($month > 6 && $month <= 12) ? '2' : '1';

                $searchConditions = [
                    'kpi_code' => $targetObj->code,
                    'date' => $date,
                    'employee_id' => $employee->id,
                ];

                $existingActual = DB::table('actuals')->where($searchConditions)->first();
                if ($inputFilter === 'unfilled' && $existingActual !== null) {
                    $skippedErrors[] = "{$targetObj->code} (" . self::MONTH_NAMES[$month] . "): Dilewati karena filter memilih 'KPI Belum Diinput'.";
                    continue;
                }
                if ($inputFilter === 'filled' && $existingActual === null) {
                    $skippedErrors[] = "{$targetObj->code} (" . self::MONTH_NAMES[$month] . "): Dilewati karena filter memilih 'KPI Sudah Diinput'.";
                    continue;
                }
                if ($existingActual && in_array($existingActual->status, ['Approved', 'Invalid'], true) && $userRole !== 'Approver') {
                    $skippedErrors[] = "{$targetObj->code} (" . self::MONTH_NAMES[$month] . "): Sudah berstatus {$existingActual->status}.";
                    continue;
                }

                $isRevised = $existingActual && $existingActual->status === 'Revise';
                if (!$isRevised && $currentDay > $deadlineDay && in_array($userRole, ['', 'Inputer', 'Checker 1', 'Checker 2', 'Mng Approver'], true)) {
                    $skippedErrors[] = "{$targetObj->code} (" . self::MONTH_NAMES[$month] . "): Melewati deadline input (tgl {$deadlineDay}).";
                    continue;
                }

                // Resolve evidence file (Priority: 1. Newly uploaded per-row file, 2. Temp files from Excel/ZIP/bulk upload, 3. Existing DB record_file)
                $recordFileName = null;
                if (isset($perRowFiles[$idx]) && $perRowFiles[$idx]->isValid()) {
                    $uploadedFile = $perRowFiles[$idx];
                    $ext = strtolower($uploadedFile->getClientOriginalExtension());
                    if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
                        $skippedErrors[] = "{$targetObj->code} (" . self::MONTH_NAMES[$month] . "): Format file harus .pdf, .jpg, .jpeg, atau .png.";
                        continue;
                    }
                    $recordFileName = $this->storeUploadedEvidenceFile($uploadedFile);
                } elseif (!empty($row['temp_evidence_files']) && is_array($row['temp_evidence_files'])) {
                    $validTempPaths = array_values(array_filter($row['temp_evidence_files'], function ($p) use ($previewToken) {
                        return is_string($p) && $this->isSafePreviewTempPath($p, $previewToken) && file_exists($p);
                    }));

                    if (!empty($validTempPaths)) {
                        $recordFileName = $this->convertTempFilesToRecordFile($validTempPaths);
                    }
                }

                if ($recordFileName === null && $existingActual && !empty($existingActual->record_file)) {
                    $recordFileName = $existingActual->record_file;
                }

                if ($recordFileName === null) {
                    $skippedErrors[] = "{$targetObj->code} (" . self::MONTH_NAMES[$month] . "): Evidence (Foto/PDF) wajib dilampirkan.";
                    continue;
                }

                $targetCol = 'target_' . $month;
                $rawTarget = $targetObj->$targetCol;
                $targetVal = $this->normalizeTargetValue($rawTarget, (string) $targetObj->unit) ?? 0.0;
                $targetIsZero = ((float) ($rawTarget ?? 0) == 0.0);

                $kpiPercentage = $this->calculateAchievement(
                    $targetVal,
                    $actualVal,
                    (string) $targetObj->unit,
                    $targetObj->trend,
                    $targetIsZero
                );

                Actual::updateOrCreate($searchConditions, [
                    'kpi_item' => $targetObj->indicator,
                    'kpi_unit' => $targetObj->unit,
                    'review_period' => $targetObj->period,
                    'target' => $targetVal,
                    'actual' => $actualVal,
                    'kpi_percentage' => $kpiPercentage,
                    'kpi_calculation' => $targetObj->calculation ?? '',
                    'supporting_document' => $targetObj->supporting_document,
                    'comment' => $row['comment'] ?? null,
                    'record_file' => $recordFileName,
                    'department_name' => $departmentName,
                    'kpi_weighting' => $targetObj->weighting ?? '0%',
                    'trend' => $targetObj->trend,
                    'status' => 'Filled',
                    'semester' => $semester,
                    'detail' => $targetObj->detail,
                    'is_valid' => 1,
                    'invalid_weight' => null,
                    'input_by' => $inputBy,
                    'input_at' => now(),
                ]);

                $savedCount++;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        // Cleanup preview temp directory
        $this->cleanupPreviewDirectory($previewToken);

        return [
            'saved' => $savedCount,
            'errors' => $skippedErrors,
        ];
    }

    /**
     * Exact achievement percentage calculation matching Actual input UI rules.
     */
    public function calculateAchievement(
        float $target,
        float $actual,
        string $unit,
        ?string $trend,
        bool $targetIsZero = false
    ): string {
        $unitTrimmed = trim($unit);
        $unitLower = strtolower($unitTrimmed);
        $trendLower = strtolower(trim((string) $trend));

        if ($targetIsZero && in_array($unitLower, ['freq', 'freq "0"'], true)) {
            if ($actual == 0) {
                return '100%';
            }
            if ($actual == 1) {
                return '75%';
            }
            if ($actual == 2) {
                return '50%';
            }
            if ($actual == 3) {
                return '25%';
            }
            if ($actual == 4) {
                return '10%';
            }
            return '0%';
        }

        if ($unitLower === 'tgl') {
            $t = (int) round($target);
            $a = (int) round($actual);

            return match ($t) {
                1 => match (true) {
                    $a === 1 => '100%',
                    $a === 2 => '75%',
                    $a === 3 => '50%',
                    default => '0%',
                },
                2 => match (true) {
                    $a === 1 => '105%',
                    $a === 2 => '100%',
                    $a === 3 => '90%',
                    $a === 4 => '80%',
                    default => '0%',
                },
                3 => match (true) {
                    $a === 1 => '110%',
                    $a === 2 => '105%',
                    $a === 3 => '100%',
                    $a === 4 => '90%',
                    $a === 5 => '80%',
                    $a === 6 => '70%',
                    default => '0%',
                },
                4 => match (true) {
                    $a === 1 || $a === 2 => '110%',
                    $a === 3 => '105%',
                    $a === 4 => '100%',
                    $a === 5 => '90%',
                    $a === 6 => '80%',
                    $a === 7 => '70%',
                    $a === 8 => '60%',
                    default => '0%',
                },
                5 => match (true) {
                    $a >= 1 && $a <= 3 => '110%',
                    $a === 4 => '105%',
                    $a === 5 => '100%',
                    $a === 6 => '90%',
                    $a === 7 => '80%',
                    $a === 8 => '70%',
                    $a === 9 => '60%',
                    $a === 10 => '50%',
                    default => '0%',
                },
                6 => match (true) {
                    $a >= 1 && $a <= 4 => '110%',
                    $a === 5 => '105%',
                    $a === 6 => '100%',
                    $a === 7 => '90%',
                    $a === 8 => '80%',
                    $a === 9 => '70%',
                    $a === 10 => '60%',
                    $a === 11 => '50%',
                    $a === 12 => '40%',
                    default => '0%',
                },
                default => '0%',
            };
        }

        if ($target == 1 && $unitTrimmed !== '%') {
            if ($actual == $target) {
                return '100%';
            }
            if ($actual == $target + 1) {
                return '105%';
            }
            if ($actual == $target + 2) {
                return '110%';
            }
            if ($actual == $target + 3) {
                return '115%';
            }
            if ($actual >= $target + 4) {
                return '120%';
            }
            return '0%';
        }

        if ($target == 0.0) {
            return '0%';
        }

        $isNegative = ($unitTrimmed === 'Rp') || in_array($trendLower, ['n', 'negatif'], true);

        if ($isNegative) {
            $achievement = ($actual != 0.0) ? ($target / $actual) * 100 : 120.0;
        } else {
            $achievement = ($actual / $target) * 100;
        }

        if ($achievement >= 150 && $unitTrimmed === '%') {
            $achievement = 150;
        } elseif ($achievement >= 120 && in_array($unitTrimmed, ['Kg/Tap', 'Rp', 'Rp/Kg', 'Hari', 'Jam'], true)) {
            $achievement = 120;
        } elseif ($achievement >= 110 && in_array($unitTrimmed, ['Jlh', 'Freq'], true)) {
            $achievement = 110;
        }

        return (int) round($achievement) . '%';
    }

    protected function normalizeTargetValue(mixed $rawTarget, string $unit): ?float
    {
        if ($rawTarget === null || $rawTarget === '') {
            return null;
        }

        $cleaned = (float) str_replace([',', '%', ' '], '', (string) $rawTarget);
        if (trim($unit) === '%') {
            return round($cleaned * 100, 4);
        }

        return $cleaned;
    }

    protected function buildExcelAchievementFormula(int $row, float $target, string $unit, ?string $trend): string
    {
        $unitTrimmed = trim($unit);
        $unitLower = strtolower($unitTrimmed);
        $trendLower = strtolower(trim((string) $trend));

        if ($target == 0.0 && in_array($unitLower, ['freq', 'freq "0"'], true)) {
            return "=IF(J{$row}=\"\",\"\",IF(J{$row}=0,1,IF(J{$row}=1,0.75,IF(J{$row}=2,0.5,IF(J{$row}=3,0.25,IF(J{$row}=4,0.1,0))))))";
        }

        if ($unitLower === 'tgl') {
            $t = (int) round($target);
            if ($t === 1) {
                return "=IF(J{$row}=\"\",\"\",IF(J{$row}=1,1,IF(J{$row}=2,0.75,IF(J{$row}=3,0.5,0))))";
            }
            if ($t === 2) {
                return "=IF(J{$row}=\"\",\"\",IF(J{$row}=1,1.05,IF(J{$row}=2,1,IF(J{$row}=3,0.9,IF(J{$row}=4,0.8,0)))))";
            }
            if ($t === 3) {
                return "=IF(J{$row}=\"\",\"\",IF(J{$row}=1,1.1,IF(J{$row}=2,1.05,IF(J{$row}=3,1,IF(J{$row}=4,0.9,IF(J{$row}=5,0.8,IF(J{$row}=6,0.7,0)))))))";
            }
            if ($t === 4) {
                return "=IF(J{$row}=\"\",\"\",IF(J{$row}<=2,1.1,IF(J{$row}=3,1.05,IF(J{$row}=4,1,IF(J{$row}=5,0.9,IF(J{$row}=6,0.8,IF(J{$row}=7,0.7,IF(J{$row}=8,0.6,0))))))))";
            }
            if ($t === 5) {
                return "=IF(J{$row}=\"\",\"\",IF(J{$row}<=3,1.1,IF(J{$row}=4,1.05,IF(J{$row}=5,1,IF(J{$row}=6,0.9,IF(J{$row}=7,0.8,IF(J{$row}=8,0.7,IF(J{$row}=9,0.6,IF(J{$row}=10,0.5,0)))))))))";
            }
            if ($t === 6) {
                return "=IF(J{$row}=\"\",\"\",IF(J{$row}<=4,1.1,IF(J{$row}=5,1.05,IF(J{$row}=6,1,IF(J{$row}=7,0.9,IF(J{$row}=8,0.8,IF(J{$row}=9,0.7,IF(J{$row}=10,0.6,IF(J{$row}=11,0.5,IF(J{$row}=12,0.4,0))))))))))";
            }
        }

        if ($target == 1.0 && $unitTrimmed !== '%') {
            return "=IF(J{$row}=\"\",\"\",IF(J{$row}=I{$row},1,IF(J{$row}=I{$row}+1,1.05,IF(J{$row}=I{$row}+2,1.1,IF(J{$row}=I{$row}+3,1.15,IF(J{$row}>=I{$row}+4,1.2,0))))))";
        }

        $cap = match ($unitTrimmed) {
            '%' => 1.5,
            'Kg/Tap', 'Rp', 'Rp/Kg', 'Hari', 'Jam' => 1.2,
            'Jlh', 'Freq' => 1.1,
            default => 999,
        };

        $isNegative = ($unitTrimmed === 'Rp') || in_array($trendLower, ['n', 'negatif'], true);

        if ($isNegative) {
            return "=IF(J{$row}=\"\",\"\",IF(I{$row}=0,0,IF(J{$row}=0,MIN(1.2,{$cap}),MIN({$cap},I{$row}/J{$row}))))";
        }

        return "=IF(J{$row}=\"\",\"\",IF(I{$row}=0,0,MIN({$cap},J{$row}/I{$row})))";
    }

    protected function parseMonthNumber(string $monthNumStr, string $monthNameStr): int
    {
        if (is_numeric($monthNumStr)) {
            $m = (int) $monthNumStr;
            if ($m >= 1 && $m <= 12) {
                return $m;
            }
        }

        $lower = strtolower(trim($monthNameStr));
        $map = [
            'januari' => 1, 'january' => 1, 'jan' => 1,
            'februari' => 2, 'february' => 2, 'feb' => 2,
            'maret' => 3, 'march' => 3, 'mar' => 3,
            'april' => 4, 'apr' => 4,
            'mei' => 5, 'may' => 5,
            'juni' => 6, 'june' => 6, 'jun' => 6,
            'juli' => 7, 'july' => 7, 'jul' => 7,
            'agustus' => 8, 'august' => 8, 'aug' => 8, 'agu' => 8,
            'september' => 9, 'sep' => 9, 'sept' => 9,
            'oktober' => 10, 'october' => 10, 'oct' => 10, 'okt' => 10,
            'november' => 11, 'nov' => 11,
            'desember' => 12, 'december' => 12, 'dec' => 12, 'des' => 12,
        ];

        return $map[$lower] ?? 0;
    }

    protected function parseActualCellValue(mixed $rawValue, ?string $numberFormat, string $unit): ?float
    {
        if ($rawValue === null) {
            return null;
        }

        if (is_int($rawValue) || is_float($rawValue)) {
            $val = (float) $rawValue;
            // If user typed "85%" into a percentage-formatted cell in Excel, rawValue is 0.85
            if (trim($unit) === '%' && $numberFormat && str_contains($numberFormat, '%') && abs($val) <= 2) {
                $val *= 100;
            }
            return $val;
        }

        $str = trim((string) $rawValue);
        if ($str === '') {
            return null;
        }

        $hadPercent = str_contains($str, '%');
        // Handle Indonesian or English thousands/decimal formatting gracefully
        $cleaned = str_replace(['%', ' ', 'Rp', 'rp'], '', $str);
        if (str_contains($cleaned, ',') && str_contains($cleaned, '.')) {
            // Assume 1,234.56 or 1.234,56 based on last separator
            if (strrpos($cleaned, ',') > strrpos($cleaned, '.')) {
                $cleaned = str_replace('.', '', $cleaned);
                $cleaned = str_replace(',', '.', $cleaned);
            } else {
                $cleaned = str_replace(',', '', $cleaned);
            }
        } elseif (str_contains($cleaned, ',')) {
            $commaCount = substr_count($cleaned, ',');
            if ($commaCount > 1) {
                $cleaned = str_replace(',', '', $cleaned);
            } else {
                $parts = explode(',', $cleaned);
                if (count($parts) === 2 && strlen($parts[1]) === 3 && strlen($parts[0]) >= 1) {
                    $cleaned = str_replace(',', '', $cleaned);
                } else {
                    $cleaned = str_replace(',', '.', $cleaned);
                }
            }
        } elseif (substr_count($cleaned, '.') > 1) {
            $cleaned = str_replace('.', '', $cleaned);
        }

        if (!is_numeric($cleaned)) {
            return null;
        }

        $val = (float) $cleaned;
        if (trim($unit) === '%' && !$hadPercent && $numberFormat && str_contains($numberFormat, '%') && abs($val) <= 2) {
            $val *= 100;
        }

        return $val;
    }

    protected function buildEvidencePool(array $uploadedFiles, ?string $zipPath, string $tempDir): array
    {
        $pool = [];
        $allowedExt = ['pdf', 'jpg', 'jpeg', 'png'];

        foreach ($uploadedFiles as $file) {
            if (!$file || !$file->isValid()) {
                continue;
            }
            $ext = strtolower($file->getClientOriginalExtension());
            if (!in_array($ext, $allowedExt, true)) {
                continue;
            }
            $originalName = $file->getClientOriginalName();
            $safeName = Str::random(24) . '.' . $ext;
            $file->move($tempDir, $safeName);
            $destPath = $tempDir . DIRECTORY_SEPARATOR . $safeName;
            $pool[] = [
                'original_name' => $originalName,
                'lower_name' => strtolower($originalName),
                'lower_stem' => strtolower(pathinfo($originalName, PATHINFO_FILENAME)),
                'ext' => $ext,
                'path' => $destPath,
                'is_image' => in_array($ext, ['jpg', 'jpeg', 'png'], true),
                'url' => asset('temp/import_preview/' . basename($tempDir) . '/' . $safeName),
            ];
        }

        if ($zipPath && file_exists($zipPath) && class_exists(ZipArchive::class)) {
            $zip = new ZipArchive();
            if ($zip->open($zipPath) === true) {
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $entryName = $zip->getNameIndex($i);
                    if (!$entryName || str_ends_with($entryName, '/')) {
                        continue;
                    }
                    $baseName = basename($entryName);
                    if (str_starts_with($baseName, '.') || str_contains($entryName, '__MACOSX')) {
                        continue;
                    }
                    $ext = strtolower(pathinfo($baseName, PATHINFO_EXTENSION));
                    if (!in_array($ext, $allowedExt, true)) {
                        continue;
                    }
                    $contents = $zip->getFromIndex($i);
                    if ($contents === false) {
                        continue;
                    }
                    $safeName = Str::random(24) . '.' . $ext;
                    $destPath = $tempDir . DIRECTORY_SEPARATOR . $safeName;
                    file_put_contents($destPath, $contents);

                    $pool[] = [
                        'original_name' => $baseName,
                        'lower_name' => strtolower($baseName),
                        'lower_stem' => strtolower(pathinfo($baseName, PATHINFO_FILENAME)),
                        'ext' => $ext,
                        'path' => $destPath,
                        'is_image' => in_array($ext, ['jpg', 'jpeg', 'png'], true),
                        'url' => asset('temp/import_preview/' . basename($tempDir) . '/' . $safeName),
                    ];
                }
                $zip->close();
            }
        }

        return $pool;
    }

    protected function extractDrawingsByRow(Worksheet $sheet, string $tempDir): array
    {
        $byRow = [];
        $previewFolder = basename($tempDir);

        foreach ($sheet->getDrawingCollection() as $drawing) {
            $coords = $drawing->getCoordinates();
            if (!$coords) {
                continue;
            }
            [, $rowNumber] = Coordinate::coordinateFromString($coords);
            $rowNumber = (int) $rowNumber;
            if ($rowNumber < 6) {
                continue;
            }

            $imageData = null;
            $ext = 'png';

            if ($drawing instanceof MemoryDrawing) {
                ob_start();
                call_user_func($drawing->getRenderingFunction(), $drawing->getImageResource());
                $imageData = ob_get_clean();
                $mime = $drawing->getMimeType();
                $ext = match ($mime) {
                    MemoryDrawing::MIMETYPE_JPEG => 'jpg',
                    MemoryDrawing::MIMETYPE_GIF => 'gif',
                    default => 'png',
                };
            } elseif ($drawing instanceof Drawing) {
                $path = $drawing->getPath();
                if ($path) {
                    $stream = @fopen($path, 'r');
                    if ($stream) {
                        $imageData = stream_get_contents($stream);
                        fclose($stream);
                    }
                    $ext = strtolower($drawing->getExtension() ?: 'png');
                }
            }

            if (!$imageData) {
                continue;
            }

            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif'], true)) {
                $ext = 'png';
            }

            $safeName = 'excel_img_' . $rowNumber . '_' . Str::random(12) . '.' . $ext;
            $destPath = $tempDir . DIRECTORY_SEPARATOR . $safeName;
            file_put_contents($destPath, $imageData);

            $byRow[$rowNumber][] = [
                'path' => $destPath,
                'url' => asset('temp/import_preview/' . $previewFolder . '/' . $safeName),
            ];
        }

        return $byRow;
    }

    protected function matchEvidenceFile(string $requestedName, array $evidencePool): ?array
    {
        $needle = strtolower(trim(basename(str_replace('\\', '/', $requestedName))));
        if ($needle === '') {
            return null;
        }

        // Exact filename match first
        foreach ($evidencePool as $item) {
            if ($item['lower_name'] === $needle) {
                return $item;
            }
        }

        // Match without extension if user omitted .pdf/.jpg
        $needleStem = strtolower(pathinfo($needle, PATHINFO_FILENAME));
        foreach ($evidencePool as $item) {
            if ($item['lower_stem'] === $needleStem) {
                return $item;
            }
        }

        return null;
    }

    protected function storeUploadedEvidenceFile($uploadedFile): string
    {
        $this->ensureRecordFilesDir();
        $ext = strtolower($uploadedFile->getClientOriginalExtension());

        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'], true)) {
            $tempDir = public_path('temp');
            if (!file_exists($tempDir)) {
                mkdir($tempDir, 0755, true);
            }
            $tempName = Str::random(40) . '.' . $ext;
            $tempPath = $tempDir . DIRECTORY_SEPARATOR . $tempName;
            $uploadedFile->move($tempDir, $tempName);

            try {
                return $this->renderImagesToPdf([$tempPath]);
            } finally {
                if (file_exists($tempPath)) {
                    @unlink($tempPath);
                }
            }
        }

        $pdfName = Str::random(40) . '.pdf';
        $uploadedFile->move(public_path('record_files'), $pdfName);

        return $pdfName;
    }

    protected function convertTempFilesToRecordFile(array $filePaths): string
    {
        $this->ensureRecordFilesDir();

        $firstExt = strtolower(pathinfo($filePaths[0], PATHINFO_EXTENSION));
        if ($firstExt === 'pdf') {
            $pdfName = Str::random(40) . '.pdf';
            copy($filePaths[0], public_path('record_files/' . $pdfName));
            return $pdfName;
        }

        // Filter only images when converting multiple Excel drawings or image file
        $imagePaths = array_values(array_filter($filePaths, function ($p) {
            $ext = strtolower(pathinfo($p, PATHINFO_EXTENSION));
            return in_array($ext, ['jpg', 'jpeg', 'png', 'gif'], true);
        }));

        if (empty($imagePaths)) {
            $pdfName = Str::random(40) . '.pdf';
            copy($filePaths[0], public_path('record_files/' . $pdfName));
            return $pdfName;
        }

        return $this->renderImagesToPdf($imagePaths);
    }

    protected function renderImagesToPdf(array $imagePaths): string
    {
        $this->ensureRecordFilesDir();
        $pdfName = Str::random(40) . '.pdf';
        $pdfPath = public_path('record_files/' . $pdfName);

        $pdf = app('dompdf.wrapper');
        $pdf->loadView('pdf.evidence-images', ['imagePaths' => $imagePaths]);
        $pdf->save($pdfPath);

        return $pdfName;
    }

    protected function ensureRecordFilesDir(): void
    {
        $dir = public_path('record_files');
        if (!file_exists($dir)) {
            mkdir($dir, 0755, true);
        }
    }

    protected function isSafePreviewTempPath(string $path, string $previewToken): bool
    {
        if ($previewToken === '' || !preg_match('/^[a-zA-Z0-9_-]+$/', $previewToken)) {
            return false;
        }
        $expectedDir = realpath(public_path('temp/import_preview/' . $previewToken));
        $realPath = realpath($path);

        if (!$expectedDir || !$realPath) {
            return false;
        }

        if (DIRECTORY_SEPARATOR === '\\') {
            return str_starts_with(strtolower($realPath), strtolower($expectedDir . DIRECTORY_SEPARATOR));
        }

        return str_starts_with($realPath, $expectedDir . DIRECTORY_SEPARATOR);
    }

    public function cleanupPreviewDirectory(string $previewToken): void
    {
        if ($previewToken === '' || !preg_match('/^[a-zA-Z0-9_-]+$/', $previewToken)) {
            return;
        }
        $dir = public_path('temp/import_preview/' . $previewToken);
        if (!is_dir($dir)) {
            return;
        }
        $files = glob($dir . DIRECTORY_SEPARATOR . '*');
        if ($files) {
            foreach ($files as $file) {
                if (is_file($file)) {
                    @unlink($file);
                }
            }
        }
        @rmdir($dir);
    }
}
