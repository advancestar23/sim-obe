<?php

namespace App\Services;

use App\Models\Kelas;
use Carbon\CarbonInterface;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class RekapKelasExportService
{
    /**
     * Membentuk nama file sesuai KF-RKPK-07 & Addendum bagian 5 (karakter terlarang diganti '-').
     */
    public function buildFilename(Kelas $kelas, string $semester, ?CarbonInterface $date = null): string
    {
        $tanggal = ($date ?? now('Asia/Jakarta'))->format('Y-m-d');
        $rawName = sprintf(
            'rekap-capaian_%s_%s_%s_%s.xlsx',
            $kelas->kode_mk,
            $kelas->nama_kls,
            $semester,
            $tanggal
        );

        return preg_replace('/[^A-Za-z0-9 ._\-]/', '-', $rawName) ?? 'rekap-capaian.xlsx';
    }

    /**
     * Menghasilkan isi biner file .xlsx untuk rekap capaian kelas (KF-RKPK-07).
     *
     * @param  array<string, mixed>  $rekap  Hasil dari CapaianService::hitungRekapCapaianKelas()
     */
    public function generateXlsxBinary(Kelas $kelas, string $semester, array $rekap, ?CarbonInterface $exportedAt = null): string
    {
        $kelas->loadMissing(['matakuliah', 'dosenPengampu']);
        $timestamp = ($exportedAt ?? now('Asia/Jakarta'))->format('d-m-Y H:i').' WIB';

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Capaian Kelas');

        // Blok judul (KF-RKPK-07)
        $metaRows = [
            ['Rekap Capaian CPMK Kelas'],
            ['Mata Kuliah', ($kelas->matakuliah?->nama_mk ?? '-')],
            ['Kode MK', $kelas->kode_mk],
            ['Nama Kelas', $kelas->nama_kls],
            ['Semester', $semester],
            ['Dosen Pengampu', ($kelas->dosenPengampu?->nama_dosen ?? '-')],
            ['Tanggal Export', $timestamp],
        ];

        foreach ($metaRows as $index => $meta) {
            $rowNum = $index + 1;
            $sheet->setCellValue("A{$rowNum}", $meta[0]);
            if (isset($meta[1])) {
                $sheet->setCellValue("B{$rowNum}", $meta[1]);
            }
        }

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A2:A7')->getFont()->setBold(true);

        $headerRow = 9;
        $headers = ['No', 'NIM', 'Nama'];

        foreach ($rekap['cpmk_columns'] as $col) {
            $labelPrefix = $col['is_active']
                ? $col['kode_cpmk']
                : $col['kode_cpmk'].' (tidak aktif)';
            $headers[] = $labelPrefix.' Skor';
            $headers[] = $labelPrefix.' Capaian (%)';
        }

        $headers[] = 'Keterangan';

        $totalCols = count($headers);
        $lastColLetter = Coordinate::stringFromColumnIndex($totalCols);

        foreach ($headers as $cIdx => $headerText) {
            $colLetter = Coordinate::stringFromColumnIndex($cIdx + 1);
            $sheet->setCellValue("{$colLetter}{$headerRow}", $headerText);
        }

        $sheet->getStyle("A{$headerRow}:{$lastColLetter}{$headerRow}")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'E9ECEF'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CED4DA']],
            ],
        ]);

        // Baris seluruh peserta (KF-RKPK-07)
        $currentRow = $headerRow + 1;
        foreach ($rekap['rows'] as $rowIndex => $row) {
            $sheet->setCellValueExplicit("A{$currentRow}", $rowIndex + 1, DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit("B{$currentRow}", (string) $row['nim'], DataType::TYPE_STRING);
            $sheet->getStyle("B{$currentRow}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
            $sheet->setCellValueExplicit("C{$currentRow}", (string) $row['nama_mhs'], DataType::TYPE_STRING);

            $colIndex = 4;
            foreach ($rekap['cpmk_columns'] as $col) {
                $cell = $row['cells'][$col['id_mk_cpmk']];
                $skorCol = Coordinate::stringFromColumnIndex($colIndex);
                $persenCol = Coordinate::stringFromColumnIndex($colIndex + 1);

                if ($cell['has_nilai']) {
                    $sheet->setCellValueExplicit("{$skorCol}{$currentRow}", round((float) $cell['skor'], 1), DataType::TYPE_NUMERIC);
                    $sheet->setCellValueExplicit("{$persenCol}{$currentRow}", round((float) $cell['capaian'], 1), DataType::TYPE_NUMERIC);
                }

                $colIndex += 2;
            }

            $ketCol = Coordinate::stringFromColumnIndex($colIndex);
            if (! empty($row['provisional_cpmks'])) {
                $ketText = implode(', ', array_map(
                    fn (string $kode): string => "{$kode} sementara",
                    $row['provisional_cpmks']
                ));
                $sheet->setCellValueExplicit("{$ketCol}{$currentRow}", $ketText, DataType::TYPE_STRING);
            }

            $currentRow++;
        }

        // Baris terakhir: Rata-rata Kelas (KF-RKPK-04, KF-RKPK-07)
        $avgRow = $currentRow;
        $sheet->mergeCells("A{$avgRow}:C{$avgRow}");
        $sheet->setCellValue("A{$avgRow}", 'Rata-rata Kelas');

        $colIndex = 4;
        foreach ($rekap['cpmk_columns'] as $col) {
            $avg = $rekap['averages'][$col['id_mk_cpmk']];
            $skorCol = Coordinate::stringFromColumnIndex($colIndex);
            $persenCol = Coordinate::stringFromColumnIndex($colIndex + 1);

            if ($avg['has_data']) {
                $sheet->setCellValueExplicit("{$skorCol}{$avgRow}", round((float) $avg['skor'], 1), DataType::TYPE_NUMERIC);
                $sheet->setCellValueExplicit("{$persenCol}{$avgRow}", round((float) $avg['capaian'], 1), DataType::TYPE_NUMERIC);
            }

            $colIndex += 2;
        }

        $sheet->getStyle("A{$headerRow}:{$lastColLetter}{$avgRow}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()
            ->setRGB('CED4DA');

        $sheet->getStyle("A{$avgRow}:{$lastColLetter}{$avgRow}")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'F8F9FA'],
            ],
        ]);
        $sheet->getStyle("A{$avgRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        for ($c = 1; $c <= $totalCols; $c++) {
            $colLetter = Coordinate::stringFromColumnIndex($c);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        $tmpPath = tempnam(sys_get_temp_dir(), 'simobe_export_');
        if ($tmpPath === false) {
            throw new \RuntimeException('Gagal membuat berkas sementara export.');
        }

        try {
            $writer = new Xlsx($spreadsheet);
            $writer->save($tmpPath);
            $binary = file_get_contents($tmpPath);

            if ($binary === false) {
                throw new \RuntimeException('Gagal membaca berkas sementara export.');
            }

            return $binary;
        } finally {
            @unlink($tmpPath);
        }
    }
}
