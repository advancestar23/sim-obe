<?php

namespace App\Livewire\RaporObe;

use App\Models\Kuliah;
use App\Models\Mahasiswa;
use App\Models\MkCpmk;
use App\Models\NilaiAsesmen;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Component;

class Index extends Component
{
    public string $selectedCpl = '';

    public function mount(): void
    {
        $this->ensureAuthorizedMahasiswa();
    }

    public function render(): View
    {
        $mahasiswa = $this->ensureAuthorizedMahasiswa();
        $rapor = $this->hitungRapor($mahasiswa);

        return view('livewire.rapor-obe.index', [
            'mahasiswa' => $mahasiswa,
            'hasNilai' => $rapor['has_nilai'],
            'activeCpls' => $rapor['active_cpls'],
            'matrixRows' => $rapor['matrix_rows'],
            'gabunganRows' => $rapor['gabungan_rows'],
            'hasProvisional' => $rapor['has_provisional'],
            'radarData' => $rapor['radar_data'],
            'cpmkCplOptions' => $rapor['cpmk_cpl_options'],
            'cpmkRows' => $rapor['cpmk_rows'],
            'hasCpmkProvisional' => $rapor['has_cpmk_provisional'],
            'cpmkRadarData' => $rapor['cpmk_radar_data'],
        ])->layout('layouts.app', ['title' => 'Rapor OBE']);
    }

    protected function ensureAuthorizedMahasiswa(): Mahasiswa
    {
        $user = auth()->user();
        if (! $user || ! $user->isMahasiswa()) {
            abort(403, 'Akses ditolak. Halaman ini hanya untuk Mahasiswa.');
        }

        $mahasiswa = $user->mahasiswa;
        if (! $mahasiswa) {
            abort(403, 'Data mahasiswa tidak ditemukan.');
        }

        return $mahasiswa;
    }

    /**
     * Menghitung Rapor OBE Mahasiswa berdasarkan spesifikasi KF-RPR-01 s.d. KF-RPR-15.
     * Menggunakan rumus APTIKOM Tabel L (hlm. 78-79) dan Revisi 23-26.
     *
     * @return array{
     *     has_nilai: bool,
     *     active_cpls: Collection,
     *     matrix_rows: array,
     *     gabungan_rows: array,
     *     has_provisional: bool,
     *     radar_data: ?array,
     *     cpmk_cpl_options: Collection,
     *     cpmk_rows: array,
     *     has_cpmk_provisional: bool,
     *     cpmk_radar_data: ?array
     * }
     */
    protected function hitungRapor(Mahasiswa $mahasiswa): array
    {
        // 1. Cek keberadaan nilai asesmen milik mahasiswa (KF-RPR-04)
        $hasNilai = NilaiAsesmen::whereHas('kuliah', function ($query) use ($mahasiswa) {
            $query->where('id_mhs', $mahasiswa->id_mhs);
        })->exists();

        if (! $hasNilai) {
            return [
                'has_nilai' => false,
                'active_cpls' => collect(),
                'matrix_rows' => [],
                'gabungan_rows' => [],
                'has_provisional' => false,
                'radar_data' => null,
                'cpmk_cpl_options' => collect(),
                'cpmk_rows' => [],
                'has_cpmk_provisional' => false,
                'cpmk_radar_data' => null,
            ];
        }

        // 2. Ambil semua baris kuliah mahasiswa yang punya nilai_asesmen (KF-RPR-12)
        $kuliahsWithNilai = Kuliah::with([
            'kelas.matakuliah',
            'nilaiAsesmens.asesmen' => fn ($q) => $q->withTrashed(),
        ])
            ->where('id_mhs', $mahasiswa->id_mhs)
            ->whereHas('nilaiAsesmens')
            ->get();

        if ($kuliahsWithNilai->isEmpty()) {
            return [
                'has_nilai' => false,
                'active_cpls' => collect(),
                'matrix_rows' => [],
                'gabungan_rows' => [],
                'has_provisional' => false,
                'radar_data' => null,
                'cpmk_cpl_options' => collect(),
                'cpmk_rows' => [],
                'has_cpmk_provisional' => false,
                'cpmk_radar_data' => null,
            ];
        }

        // 3. Tangani MK Mengulang (KF-RPR-12):
        // Jika satu kode_mk punya > 1 kuliah, hanya ambil kuliah terbaru (id_kuliah terbesar yang punya nilai)
        $activeKuliahs = $kuliahsWithNilai
            ->groupBy(fn ($k) => $k->kelas->kode_mk)
            ->map(fn ($group) => $group->sortByDesc('id_kuliah')->first())
            ->values();

        // Urutkan kuliah berdasarkan kode_mk secara alami
        $activeKuliahs = $activeKuliahs->sortBy(function ($k) {
            $kode = $k->kelas->kode_mk;
            preg_match('/^([A-Za-z]+)(\d+)$/', $kode, $matches);

            return isset($matches[1], $matches[2])
                ? sprintf('%s%05d', $matches[1], (int) $matches[2])
                : $kode;
        })->values();

        // 4. Ambil pemetaan MK-CPMK (termasuk soft-delete) untuk seluruh kode_mk aktif (KF-RPR-13)
        $kodeMks = $activeKuliahs->pluck('kelas.kode_mk')->unique();
        $allMkCpmks = MkCpmk::withTrashed()
            ->with([
                'asesmens' => fn ($q) => $q->withTrashed(),
                'cpmk.cpl',
            ])
            ->whereIn('kode_mk', $kodeMks)
            ->get();

        // 5. Hitung capaian per MK x CPL dan kumpulkan CPL serta CPMK yang memiliki capaian
        // Struktur data akumulator CPL Gabungan: [kode_cpl => ['total_skor' => float, 'total_bobot' => float, 'is_provisional' => bool, 'cpl' => Cpl]]
        $cplAccumulator = [];
        $cpmkAccumulator = [];
        $rawMatrix = [];
        $hasGlobalProvisional = false;

        foreach ($activeKuliahs as $kuliah) {
            $mk = $kuliah->kelas->matakuliah;
            $kodeMk = $mk->kode_mk;
            $nilaiByAsesmen = $kuliah->nilaiAsesmens->keyBy('id_asesmen');

            $mkCpmksInMk = $allMkCpmks->where('kode_mk', $kodeMk);
            // Kelompokkan pemetaan MK-CPMK di MK ini berdasarkan kode_cpl
            $cpmksByCpl = $mkCpmksInMk->groupBy(fn ($mc) => $mc->cpmk->kode_cpl);

            $rowCells = [];

            foreach ($cpmksByCpl as $kodeCpl => $mkCpmkList) {
                $cplModel = $mkCpmkList->first()->cpmk->cpl;

                if (! isset($cplAccumulator[$kodeCpl])) {
                    $cplAccumulator[$kodeCpl] = [
                        'cpl' => $cplModel,
                        'total_skor' => 0.0,
                        'total_bobot' => 0.0,
                        'unassessed_count' => 0,
                    ];
                }

                $skorObtained = 0.0;
                $bobotDinilai = 0.0;
                $unassessedCount = 0;

                foreach ($mkCpmkList as $mkCpmk) {
                    $kodeCpmk = $mkCpmk->kode_cpmk;
                    if (! isset($cpmkAccumulator[$kodeCpmk])) {
                        $cpmkAccumulator[$kodeCpmk] = [
                            'kode_cpmk' => $kodeCpmk,
                            'deskripsi_cpmk' => $mkCpmk->cpmk->deskripsi_cpmk,
                            'kode_cpl' => $kodeCpl,
                            'total_skor' => 0.0,
                            'total_bobot' => 0.0,
                            'unassessed_count' => 0,
                        ];
                    }

                    foreach ($mkCpmk->asesmens as $asesmen) {
                        $idAsesmen = $asesmen->id_asesmen;
                        $nilai = $nilaiByAsesmen->get($idAsesmen);

                        if ($nilai !== null && $nilai->nilai_angka !== null) {
                            $bobot = (float) $asesmen->bobot_persentase;
                            $skor = ((float) $nilai->nilai_angka) * $bobot / 100.0;
                            $skorObtained += $skor;
                            $bobotDinilai += $bobot;

                            $cpmkAccumulator[$kodeCpmk]['total_skor'] += $skor;
                            $cpmkAccumulator[$kodeCpmk]['total_bobot'] += $bobot;
                        } elseif (! $asesmen->trashed()) {
                            // Asesmen aktif belum dinilai: jangan dihitung ke skor dan skor maksimal (KF-RPR-06)
                            // Hitung jumlahnya per sel (MK x CPL) (Arahan 3); asesmen soft delete tanpa nilai diabaikan (KF-PRB-01)
                            $unassessedCount++;
                            $cpmkAccumulator[$kodeCpmk]['unassessed_count']++;
                        }
                    }
                }

                // Akumulasikan ke kolom CPL (Arahan 5)
                $cplAccumulator[$kodeCpl]['total_skor'] += $skorObtained;
                $cplAccumulator[$kodeCpl]['total_bobot'] += $bobotDinilai;
                $cplAccumulator[$kodeCpl]['unassessed_count'] += $unassessedCount;

                // Arahan 4 & 6:
                // Sel diberi penanda "sementara" bila jumlah asesmen belum dinilai > 0 DAN skor maksimal sel > 0 (sel punya angka).
                // Sel yang skor maksimalnya 0 tetap tampil "-" tanpa penanda.
                if ($bobotDinilai > 0) {
                    $capaian = ($skorObtained / $bobotDinilai) * 100.0;
                    $isProvisional = ($unassessedCount > 0);
                    $formattedCell = $this->formatCapaianSkorBobot($skorObtained, $bobotDinilai, $capaian);

                    $rowCells[$kodeCpl] = [
                        'has_cpmk' => true,
                        'value' => $formattedCell['text'],
                        'numeric_value' => $capaian,
                        'is_provisional' => $isProvisional,
                    ];

                    if ($isProvisional) {
                        $hasGlobalProvisional = true;
                    }
                } else {
                    $rowCells[$kodeCpl] = [
                        'has_cpmk' => true,
                        'value' => '-',
                        'numeric_value' => null,
                        'is_provisional' => false,
                    ];
                }
            }

            $rawMatrix[] = [
                'kode_mk' => $kodeMk,
                'nama_mk' => $mk->nama_mk,
                'cells' => $rowCells,
            ];
        }

        // 6. Filter hanya CPL yang memiliki minimal satu capaian pada mahasiswa itu (KF-RPR-09, FR-3 a)
        // CPL yang semua asesmennya belum dinilai pada semua MK (total_bobot == 0) tidak muncul sebagai kolom
        $activeCpls = collect($cplAccumulator)
            ->filter(fn ($item) => $item['total_bobot'] > 0)
            ->map(fn ($item) => $item['cpl'])
            ->sortBy(function ($cpl) {
                $kode = $cpl->kode_cpl;
                preg_match('/^([A-Za-z]+)(\d+)$/', $kode, $matches);

                return isset($matches[1], $matches[2])
                    ? sprintf('%s%05d', $matches[1], (int) $matches[2])
                    : $kode;
            })
            ->values();

        // 7. Susun baris matriks MK × CPL akhir (KF-RPR-09)
        $matrixRows = [];
        foreach ($rawMatrix as $rawRow) {
            $cells = [];
            foreach ($activeCpls as $cpl) {
                $kodeCpl = $cpl->kode_cpl;
                if (isset($rawRow['cells'][$kodeCpl]) && $rawRow['cells'][$kodeCpl]['has_cpmk']) {
                    $cells[$kodeCpl] = $rawRow['cells'][$kodeCpl];
                } else {
                    // MK tidak punya CPMK untuk CPL ini
                    $cells[$kodeCpl] = [
                        'has_cpmk' => false,
                        'value' => '-',
                        'numeric_value' => null,
                        'is_provisional' => false,
                    ];
                }
            }

            $matrixRows[] = [
                'kode_mk' => $rawRow['kode_mk'],
                'nama_mk' => $rawRow['nama_mk'],
                'cpls' => $cells,
            ];
        }

        // 8. Susun baris Capaian CPL Gabungan (KF-RPR-08)
        $gabunganRows = [];
        $radarCplValues = [];

        foreach ($activeCpls as $cpl) {
            $kodeCpl = $cpl->kode_cpl;
            $data = $cplAccumulator[$kodeCpl];

            if ($data['total_bobot'] > 0) {
                $capaianGabungan = ($data['total_skor'] / $data['total_bobot']) * 100.0;
                $formattedGabungan = $this->formatCapaianSkorBobot($data['total_skor'], $data['total_bobot'], $capaianGabungan);
                $formattedRadar = number_format($capaianGabungan, 1, ',', '').'%';

                // Arahan 5: Sel Capaian CPL Gabungan diberi penanda bila jumlah asesmen belum dinilai pada kolom CPL itu > 0 DAN skor maksimal kolom > 0.
                $isProvisional = ($data['unassessed_count'] > 0);

                if ($isProvisional) {
                    $hasGlobalProvisional = true;
                }

                $gabunganRows[$kodeCpl] = [
                    'value' => $formattedGabungan['text'],
                    'numeric_value' => $capaianGabungan,
                    'is_provisional' => $isProvisional,
                ];

                $radarCplValues[] = [
                    'kode_cpl' => $kodeCpl,
                    'capaian' => $capaianGabungan,
                    'formatted' => $formattedRadar,
                ];
            } else {
                $gabunganRows[$kodeCpl] = [
                    'value' => '-',
                    'numeric_value' => null,
                    'is_provisional' => false,
                ];
            }
        }

        // 9. Siapkan data grafik radar Native SVG CPL (KF-RPR-10)
        $radarData = $this->generateRadarChartData($radarCplValues);

        // 10. Susun capaian CPMK gabungan lintas MK, filter CPL, dan data radar CPMK
        $allActiveCpmks = collect($cpmkAccumulator)
            ->filter(fn (array $item): bool => $item['total_bobot'] > 0)
            ->sortBy(fn (array $item): string => $this->naturalCodeSortKey($item['kode_cpmk']))
            ->values();

        $cpmkCplOptions = $allActiveCpmks
            ->pluck('kode_cpl')
            ->unique()
            ->sortBy(fn (string $kode): string => $this->naturalCodeSortKey($kode))
            ->values();

        if ($this->selectedCpl !== '' && ! $cpmkCplOptions->contains($this->selectedCpl)) {
            $this->selectedCpl = '';
        }

        $filteredCpmks = $this->selectedCpl !== ''
            ? $allActiveCpmks->where('kode_cpl', $this->selectedCpl)->values()
            : $allActiveCpmks;

        $cpmkRows = [];
        $radarCpmkValues = [];
        $hasCpmkProvisional = false;

        foreach ($filteredCpmks as $item) {
            $capaian = ($item['total_skor'] / $item['total_bobot']) * 100.0;
            $isProvisional = ($item['unassessed_count'] > 0);
            if ($isProvisional) {
                $hasCpmkProvisional = true;
            }

            $formattedCpmk = $this->formatCapaianSkorBobot($item['total_skor'], $item['total_bobot'], $capaian);

            $cpmkRows[] = [
                'kode_cpmk' => $item['kode_cpmk'],
                'deskripsi_cpmk' => $item['deskripsi_cpmk'],
                'kode_cpl' => $item['kode_cpl'],
                'capaian_text' => $formattedCpmk['text'],
                'persen_text' => $formattedCpmk['persen'],
                'numeric_value' => $capaian,
                'is_provisional' => $isProvisional,
            ];

            $radarCpmkValues[] = [
                'kode_cpl' => $item['kode_cpmk'],
                'capaian' => $capaian,
                'formatted' => $formattedCpmk['persen'],
            ];
        }

        $cpmkRadarData = $this->generateRadarChartData($radarCpmkValues);

        return [
            'has_nilai' => true,
            'active_cpls' => $activeCpls,
            'matrix_rows' => $matrixRows,
            'gabungan_rows' => $gabunganRows,
            'has_provisional' => $hasGlobalProvisional,
            'radar_data' => $radarData,
            'cpmk_cpl_options' => $cpmkCplOptions,
            'cpmk_rows' => $cpmkRows,
            'has_cpmk_provisional' => $hasCpmkProvisional,
            'cpmk_radar_data' => $cpmkRadarData,
        ];
    }

    protected function naturalCodeSortKey(string $kode): string
    {
        if (preg_match('/^([A-Za-z]+)(\d+)$/', $kode, $matches)) {
            return sprintf('%s%05d', $matches[1], (int) $matches[2]);
        }

        return $kode;
    }

    /**
     * Memformat nilai capaian menjadi "skor / bobot (persen%)" tanpa nol di belakang koma yang tidak perlu.
     *
     * @return array{text: string, persen: string}
     */
    protected function formatCapaianSkorBobot(float $skor, float $bobot, float $capaian): array
    {
        $skorStr = $this->formatAngkaRingkas($skor, 2);
        $bobotStr = $this->formatAngkaRingkas($bobot, 2);
        $persenStr = $this->formatAngkaRingkas($capaian, 1).'%';

        return [
            'text' => "{$skorStr} / {$bobotStr} ({$persenStr})",
            'persen' => $persenStr,
        ];
    }

    protected function formatAngkaRingkas(float $angka, int $maxDecimals): string
    {
        $formatted = number_format($angka, $maxDecimals, ',', '');

        if (str_contains($formatted, ',')) {
            $formatted = rtrim($formatted, '0');
            $formatted = rtrim($formatted, ',');
        }

        return $formatted;
    }

    /**
     * Menghasilkan data geometri SVG untuk grafik radar capaian CPL gabungan (KF-RPR-10).
     * Jika CPL < 3, mengembalikan null (digantikan pesan pada view).
     *
     * @param  array<int, array{kode_cpl: string, capaian: float, formatted: string}>  $cplValues
     */
    protected function generateRadarChartData(array $cplValues): ?array
    {
        $count = count($cplValues);
        if ($count < 3) {
            return null;
        }

        $width = 520;
        $height = 460;
        $cx = $width / 2;
        $cy = $height / 2;
        $maxRadius = 145.0;

        $levels = [20, 40, 60, 80, 100];
        $gridPolygons = [];

        foreach ($levels as $level) {
            $r = $maxRadius * ($level / 100.0);
            $points = [];

            for ($i = 0; $i < $count; $i++) {
                $angle = -M_PI / 2 + (2 * M_PI * $i / $count);
                $x = $cx + $r * cos($angle);
                $y = $cy + $r * sin($angle);
                $points[] = sprintf('%.2f,%.2f', $x, $y);
            }

            $gridPolygons[] = [
                'level' => $level,
                'polygon' => implode(' ', $points),
                'label_y' => sprintf('%.2f', $cy - $r),
            ];
        }

        // Sumbu dan Label CPL
        $axes = [];
        $dataPolygonPoints = [];
        $dataCircles = [];

        for ($i = 0; $i < $count; $i++) {
            $item = $cplValues[$i];
            $angle = -M_PI / 2 + (2 * M_PI * $i / $count);

            // Titik terluar sumbu
            $axisX = $cx + $maxRadius * cos($angle);
            $axisY = $cy + $maxRadius * sin($angle);

            // Posisi label teks
            $labelDistance = $maxRadius + 28.0;
            $lx = $cx + $labelDistance * cos($angle);
            $ly = $cy + $labelDistance * sin($angle);

            $cosVal = cos($angle);
            $textAnchor = 'middle';
            if ($cosVal > 0.2) {
                $textAnchor = 'start';
            } elseif ($cosVal < -0.2) {
                $textAnchor = 'end';
            }

            $axes[] = [
                'kode_cpl' => $item['kode_cpl'],
                'formatted' => $item['formatted'],
                'x2' => sprintf('%.2f', $axisX),
                'y2' => sprintf('%.2f', $axisY),
                'lx' => sprintf('%.2f', $lx),
                'ly' => sprintf('%.2f', $ly),
                'text_anchor' => $textAnchor,
            ];

            // Titik data capaian (clamped 0 - 100)
            $capaianClamped = max(0.0, min(100.0, (float) $item['capaian']));
            $dataR = $maxRadius * ($capaianClamped / 100.0);
            $dx = $cx + $dataR * cos($angle);
            $dy = $cy + $dataR * sin($angle);

            $dataPolygonPoints[] = sprintf('%.2f,%.2f', $dx, $dy);
            $dataCircles[] = [
                'cx' => sprintf('%.2f', $dx),
                'cy' => sprintf('%.2f', $dy),
                'cpl' => $item['kode_cpl'],
                'value' => $item['formatted'],
            ];
        }

        return [
            'width' => $width,
            'height' => $height,
            'cx' => $cx,
            'cy' => $cy,
            'levels' => $gridPolygons,
            'axes' => $axes,
            'polygon' => implode(' ', $dataPolygonPoints),
            'circles' => $dataCircles,
        ];
    }
}
