<?php

namespace Tests\Unit;

use App\Models\Authentication;
use App\Models\Employee;
use App\Services\IndividualActualExcelService;
use Illuminate\Contracts\Auth\Authenticatable;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;
use ZipArchive;

class IndividualActualExcelServiceTest extends TestCase
{
    public function test_calculate_achievement_handles_all_kpi_unit_types(): void
    {
        $service = new IndividualActualExcelService();

        // Percentage unit (positive trend, capped at 150%)
        $this->assertSame('100%', $service->calculateAchievement(80, 80, '%', 'Positif', false));
        $this->assertSame('150%', $service->calculateAchievement(50, 95, '%', 'Positif', false));

        // Freq "0" with target 0
        $this->assertSame('100%', $service->calculateAchievement(0, 0, 'Freq "0"', 'Negatif', true));
        $this->assertSame('75%', $service->calculateAchievement(0, 1, 'Freq "0"', 'Negatif', true));
        $this->assertSame('50%', $service->calculateAchievement(0, 2, 'Freq "0"', 'Negatif', true));
        $this->assertSame('0%', $service->calculateAchievement(0, 5, 'Freq "0"', 'Negatif', true));

        // Tgl unit
        $this->assertSame('105%', $service->calculateAchievement(3, 2, 'Tgl', 'Negatif', false));
        $this->assertSame('100%', $service->calculateAchievement(3, 3, 'Tgl', 'Negatif', false));
        $this->assertSame('90%', $service->calculateAchievement(3, 4, 'Tgl', 'Negatif', false));

        // Rp unit (negative trend, capped at 120%)
        $this->assertSame('100%', $service->calculateAchievement(1000, 1000, 'Rp', 'Negatif', false));
        $this->assertSame('120%', $service->calculateAchievement(1000, 500, 'Rp', 'Negatif', false));

        // Target == 1 non-%
        $this->assertSame('100%', $service->calculateAchievement(1, 1, 'Jlh', 'Positif', false));
        $this->assertSame('110%', $service->calculateAchievement(1, 3, 'Jlh', 'Positif', false));
    }

    public function test_commit_rows_accepts_authentication_and_employee_models(): void
    {
        $rm = new \ReflectionMethod(IndividualActualExcelService::class, 'commitRows');
        $authParam = $rm->getParameters()[6];

        $this->assertSame(Authenticatable::class, (string) $authParam->getType());
        $this->assertTrue(is_a(Authentication::class, Authenticatable::class, true));
        $this->assertTrue(is_a(Employee::class, Authenticatable::class, true));
    }

    public function test_excel_drawing_extraction_zip_matching_and_pdf_conversion(): void
    {
        $service = new class extends IndividualActualExcelService {
            public function exposeExtractDrawings($sheet, string $tempDir): array
            {
                return $this->extractDrawingsByRow($sheet, $tempDir);
            }

            public function exposeBuildPool(array $files, ?string $zipPath, string $tempDir): array
            {
                return $this->buildEvidencePool($files, $zipPath, $tempDir);
            }

            public function exposeMatch(string $name, array $pool): ?array
            {
                return $this->matchEvidenceFile($name, $pool);
            }

            public function exposeParseActual($val, ?string $fmt, string $unit): ?float
            {
                return $this->parseActualCellValue($val, $fmt, $unit);
            }

            public function exposeRenderPdf(array $imagePaths): string
            {
                return $this->renderImagesToPdf($imagePaths);
            }
        };

        $workDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'kpi_excel_test_' . uniqid();
        mkdir($workDir, 0755, true);

        // Create a real 20x20 PNG image using GD
        $imgPath = $workDir . DIRECTORY_SEPARATOR . 'sample.png';
        $im = imagecreatetruecolor(20, 20);
        $bg = imagecolorallocate($im, 30, 100, 200);
        imagefill($im, 0, 0, $bg);
        imagepng($im, $imgPath);
        imagedestroy($im);

        // Build workbook with an embedded Drawing at M6
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('J6', 0.85);
        $sheet->getStyle('J6')->getNumberFormat()->setFormatCode('0%');

        $drawing = new Drawing();
        $drawing->setName('Evidence');
        $drawing->setPath($imgPath);
        $drawing->setCoordinates('M6');
        $drawing->setWorksheet($sheet);

        $xlsxPath = $workDir . DIRECTORY_SEPARATOR . 'test.xlsx';
        (new Xlsx($spreadsheet))->save($xlsxPath);

        // Create ZIP containing a PDF evidence
        $zipPath = $workDir . DIRECTORY_SEPARATOR . 'evidence.zip';
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($zipPath, ZipArchive::CREATE) === true);
        $zip->addFromString('folder/laporan_feb.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
        $zip->close();

        // Reload workbook & test extraction
        $loaded = IOFactory::load($xlsxPath);
        $loadedSheet = $loaded->getActiveSheet();

        $previewSubDir = public_path('temp/import_preview/test_unit_' . uniqid());
        mkdir($previewSubDir, 0755, true);

        $drawings = $service->exposeExtractDrawings($loadedSheet, $previewSubDir);
        $this->assertArrayHasKey(6, $drawings);
        $this->assertFileExists($drawings[6][0]['path']);

        // Test percentage parsing when user entered 85%
        $parsedPct = $service->exposeParseActual(
            $loadedSheet->getCell('J6')->getValue(),
            $loadedSheet->getCell('J6')->getStyle()->getNumberFormat()->getFormatCode(),
            '%'
        );
        $this->assertSame(85.0, $parsedPct);

        // Test ZIP pool & filename matching
        $pool = $service->exposeBuildPool([], $zipPath, $previewSubDir);
        $this->assertCount(1, $pool);
        $matched = $service->exposeMatch('laporan_feb.pdf', $pool);
        $this->assertNotNull($matched);
        $this->assertFileExists($matched['path']);

        // Test DomPDF conversion of extracted image to PDF in public/record_files
        $generatedPdfName = $service->exposeRenderPdf([$drawings[6][0]['path']]);
        $generatedPdfPath = public_path('record_files/' . $generatedPdfName);
        $this->assertFileExists($generatedPdfPath);
        $this->assertGreaterThan(100, filesize($generatedPdfPath));

        // Cleanup test artifacts
        @unlink($generatedPdfPath);
        foreach (glob($previewSubDir . DIRECTORY_SEPARATOR . '*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($previewSubDir);
        foreach (glob($workDir . DIRECTORY_SEPARATOR . '*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($workDir);
    }
}
