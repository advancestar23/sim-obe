<?php

namespace App\Services;

use App\Models\Mahasiswa;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonInterface;

class RaporPdfService
{
    /**
     * Membentuk nama berkas unduhan PDF sesuai KF-RPR-25 & Addendum bagian 5.
     */
    public function buildFilename(Mahasiswa $mahasiswa, ?CarbonInterface $date = null): string
    {
        $tanggal = ($date ?? now('Asia/Jakarta'))->format('Y-m-d');
        $rawName = sprintf('rapor-obe_%s_%s.pdf', $mahasiswa->nim, $tanggal);

        return preg_replace('/[^A-Za-z0-9 ._\-]/', '-', $rawName) ?? 'rapor-obe.pdf';
    }

    /**
     * Membangun SVG data URI untuk Grafik Radar CPL yang kompatibel dengan Dompdf (KF-RPR-24).
     *
     * @param  ?array<string, mixed>  $radarData
     */
    public function buildRadarSvgDataUri(?array $radarData): ?string
    {
        if ($radarData === null) {
            return null;
        }

        $width = (int) $radarData['width'];
        $height = (int) $radarData['height'];
        $cx = (float) $radarData['cx'];
        $cy = (float) $radarData['cy'];

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="'.$width.'" height="'.$height.'" viewBox="0 0 '.$width.' '.$height.'">';

        foreach ($radarData['levels'] as $grid) {
            $svg .= '<polygon points="'.$grid['polygon'].'" fill="none" stroke="#cbd5e1" stroke-width="1" />';
            $labelY = sprintf('%.2f', (float) $grid['label_y'] + 10.0);
            $svg .= '<text x="'.($cx + 4).'" y="'.$labelY.'" font-size="9" fill="#64748b" font-family="Helvetica, sans-serif">'.$grid['level'].'</text>';
        }

        foreach ($radarData['axes'] as $axis) {
            $svg .= '<line x1="'.$cx.'" y1="'.$cy.'" x2="'.$axis['x2'].'" y2="'.$axis['y2'].'" stroke="#cbd5e1" stroke-width="1.2" />';
            $labelText = htmlspecialchars($axis['kode_cpl'].' ('.$axis['formatted'].')', ENT_XML1);
            $ly = sprintf('%.2f', (float) $axis['ly'] + 4.0);
            $svg .= '<text x="'.$axis['lx'].'" y="'.$ly.'" text-anchor="'.$axis['text_anchor'].'" font-size="11" font-weight="bold" fill="#334155" font-family="Helvetica, sans-serif">'.$labelText.'</text>';
        }

        $svg .= '<polygon points="'.$radarData['polygon'].'" fill="#0d6efd" fill-opacity="0.2" stroke="#0d6efd" stroke-width="2.5" />';

        foreach ($radarData['circles'] as $circle) {
            $svg .= '<circle cx="'.$circle['cx'].'" cy="'.$circle['cy'].'" r="4.5" fill="#0d6efd" stroke="#ffffff" stroke-width="1.5" />';
        }

        $svg .= '</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /**
     * Menghasilkan biner PDF Rapor OBE A4 tegak dengan nomor halaman "Halaman x dari y" (KF-RPR-21..25).
     *
     * @param  array<string, mixed>  $rapor  Hasil dari CapaianService::hitungRaporMahasiswa()
     */
    public function generatePdfBinary(Mahasiswa $mahasiswa, array $rapor, ?CarbonInterface $printedAt = null): string
    {
        $tanggalCetak = ($printedAt ?? now('Asia/Jakarta'))->format('d-m-Y H:i').' WIB';
        $radarSvgDataUri = $this->buildRadarSvgDataUri($rapor['radar_data']);

        $pdf = Pdf::loadView('pdf.rapor-obe', [
            'mahasiswa' => $mahasiswa,
            'tanggalCetak' => $tanggalCetak,
            'activeCpls' => $rapor['active_cpls'],
            'matrixRows' => $rapor['matrix_rows'],
            'gabunganRows' => $rapor['gabungan_rows'],
            'hasProvisional' => $rapor['has_provisional'],
            'radarSvgDataUri' => $radarSvgDataUri,
            'cplDetails' => $rapor['cpl_details'],
        ])->setPaper('a4', 'portrait');

        $dompdf = $pdf->getDomPDF();
        $dompdf->render();

        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('Helvetica', 'normal');
        $width = $canvas->get_width();
        $height = $canvas->get_height();

        $canvas->page_text(
            $width - 120,
            $height - 28,
            'Halaman {PAGE_NUM} dari {PAGE_COUNT}',
            $font,
            9,
            [0.39, 0.45, 0.55]
        );

        return $dompdf->output();
    }
}
