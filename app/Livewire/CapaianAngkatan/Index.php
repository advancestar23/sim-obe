<?php

namespace App\Livewire\CapaianAngkatan;

use App\Models\Kuliah;
use App\Models\Mahasiswa;
use App\Models\MkCpmk;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Component;

class Index extends Component
{
    public string $selectedAngkatan = '';

    public string $activeTab = 'cpl';

    public string $selectedCpl = '';

    public function mount(): void
    {
        $this->ensureAuthorizedAdmin();

        $availableAngkatans = $this->getAvailableAngkatans();
        if ($availableAngkatans->isNotEmpty()) {
            $this->selectedAngkatan = (string) $availableAngkatans->first()['kode'];
        }
    }

    public function setTab(string $tab): void
    {
        $this->ensureAuthorizedAdmin();

        if (in_array($tab, ['cpl', 'cpmk'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function render(): View
    {
        $this->ensureAuthorizedAdmin();

        $availableAngkatans = $this->getAvailableAngkatans();

        if ($this->selectedAngkatan !== '' && ! $availableAngkatans->contains('kode', $this->selectedAngkatan)) {
            $this->selectedAngkatan = $availableAngkatans->isNotEmpty()
                ? (string) $availableAngkatans->first()['kode']
                : '';
        }

        $data = $this->hitungCapaianAngkatan();

        return view('livewire.capaian-angkatan.index', [
            'availableAngkatans' => $availableAngkatans,
            'cplOptions' => $data['cpl_options'],
            'rows' => $data['rows'],
            'batasLulus' => $data['batas_lulus'],
            'radarData' => $data['radar_data'],
        ])->layout('layouts.app', ['title' => 'Lihat Capaian Angkatan']);
    }

    protected function ensureAuthorizedAdmin(): void
    {
        $user = auth()->user();

        if (! $user || ! $user->isAdmin()) {
            abort(403, 'Akses ditolak. Halaman ini hanya untuk Admin.');
        }
    }

    /**
     * Mengambil daftar angkatan unik dari 2 digit awal mahasiswa.nim, diurutkan dari terbaru.
     *
     * @return Collection<int, array{kode: string, label: string}>
     */
    protected function getAvailableAngkatans(): Collection
    {
        return Mahasiswa::query()
            ->pluck('nim')
            ->map(function (string $nim): ?string {
                if (preg_match('/^(\d{2})/', $nim, $matches)) {
                    return $matches[1];
                }

                return null;
            })
            ->filter()
            ->unique()
            ->sortDesc()
            ->values()
            ->map(fn (string $kode): array => [
                'kode' => $kode,
                'label' => '20'.$kode,
            ]);
    }

    /**
     * Menghitung ringkasan capaian CPL dan CPMK untuk angkatan terpilih dalam satu rangkaian query massal.
     *
     * @return array{
     *     cpl_options: Collection<int, string>,
     *     rows: array<int, array{
     *         kode: string,
     *         kode_cpl: string,
     *         bernilai: int,
     *         sementara: int,
     *         dihitung: int,
     *         lulus: int|string,
     *         persentase: string,
     *         persentase_numeric: ?float
     *     }>,
     *     batas_lulus: ?float,
     *     radar_data: ?array<string, mixed>
     * }
     */
    protected function hitungCapaianAngkatan(): array
    {
        $batasLulusRaw = $this->activeTab === 'cpmk'
            ? config('obe.batas_lulus_cpmk')
            : config('obe.batas_lulus_cpl');
        $batasLulus = $batasLulusRaw !== null ? (float) $batasLulusRaw : null;

        if ($this->selectedAngkatan === '') {
            return [
                'cpl_options' => collect(),
                'rows' => [],
                'batas_lulus' => $batasLulus,
                'radar_data' => null,
            ];
        }

        $mahasiswaIds = Mahasiswa::query()
            ->where('nim', 'like', $this->selectedAngkatan.'%')
            ->pluck('id_mhs');

        if ($mahasiswaIds->isEmpty()) {
            return [
                'cpl_options' => collect(),
                'rows' => [],
                'batas_lulus' => $batasLulus,
                'radar_data' => null,
            ];
        }

        // Ambil sekaligus semua kuliah bernilai milik angkatan ini (tanpa query per mahasiswa)
        $kuliahsWithNilai = Kuliah::query()
            ->with([
                'kelas:id_kelas,kode_mk',
                'nilaiAsesmens:id_nilai,id_asesmen,id_kuliah,nilai_angka',
            ])
            ->whereIn('id_mhs', $mahasiswaIds)
            ->whereHas('nilaiAsesmens')
            ->get(['id_kuliah', 'id_kelas', 'id_mhs']);

        if ($kuliahsWithNilai->isEmpty()) {
            return [
                'cpl_options' => collect(),
                'rows' => [],
                'batas_lulus' => $batasLulus,
                'radar_data' => null,
            ];
        }

        // Tangani MK mengulang: per mahasiswa per kode_mk hanya ambil id_kuliah terbesar yang punya nilai
        $activeKuliahs = $kuliahsWithNilai
            ->groupBy(fn (Kuliah $kuliah): string => $kuliah->id_mhs.'|'.$kuliah->kelas->kode_mk)
            ->map(fn (Collection $group): Kuliah => $group->sortByDesc('id_kuliah')->first())
            ->values();

        // Ambil sekaligus pemetaan MK-CPMK (termasuk soft-delete) beserta asesmen dan master CPMK
        $kodeMks = $activeKuliahs
            ->map(fn (Kuliah $kuliah): string => $kuliah->kelas->kode_mk)
            ->unique()
            ->values();

        $mkCpmksByMk = MkCpmk::withTrashed()
            ->with([
                'asesmens' => fn ($query) => $query->withTrashed()->select(['id_asesmen', 'id_mk_cpmk', 'bobot_persentase', 'deleted_at']),
                'cpmk:kode_cpmk,kode_cpl',
            ])
            ->whereIn('kode_mk', $kodeMks)
            ->get(['id_mk_cpmk', 'kode_mk', 'kode_cpmk', 'deleted_at'])
            ->groupBy('kode_mk');

        // Akumulasi capaian per mahasiswa per CPL dan per CPMK lintas MK
        $studentCplStats = [];
        $studentCpmkStats = [];

        foreach ($activeKuliahs as $kuliah) {
            $idMhs = $kuliah->id_mhs;
            $kodeMk = $kuliah->kelas->kode_mk;
            $nilaiByAsesmen = $kuliah->nilaiAsesmens->keyBy('id_asesmen');

            /** @var Collection<int, MkCpmk> $mkCpmksInMk */
            $mkCpmksInMk = $mkCpmksByMk->get($kodeMk, collect());

            foreach ($mkCpmksInMk as $mkCpmk) {
                $cpmk = $mkCpmk->cpmk;
                if (! $cpmk) {
                    continue;
                }

                $kodeCpmk = $mkCpmk->kode_cpmk;
                $kodeCpl = $cpmk->kode_cpl;

                if (! isset($studentCplStats[$idMhs][$kodeCpl])) {
                    $studentCplStats[$idMhs][$kodeCpl] = [
                        'kode_cpl' => $kodeCpl,
                        'skor' => 0.0,
                        'bobot' => 0.0,
                        'unassessed' => 0,
                    ];
                }

                if (! isset($studentCpmkStats[$idMhs][$kodeCpmk])) {
                    $studentCpmkStats[$idMhs][$kodeCpmk] = [
                        'kode_cpl' => $kodeCpl,
                        'skor' => 0.0,
                        'bobot' => 0.0,
                        'unassessed' => 0,
                    ];
                }

                foreach ($mkCpmk->asesmens as $asesmen) {
                    $nilai = $nilaiByAsesmen->get($asesmen->id_asesmen);

                    if ($nilai !== null && $nilai->nilai_angka !== null) {
                        $bobot = (float) $asesmen->bobot_persentase;
                        $skor = ((float) $nilai->nilai_angka) * $bobot / 100.0;

                        $studentCplStats[$idMhs][$kodeCpl]['skor'] += $skor;
                        $studentCplStats[$idMhs][$kodeCpl]['bobot'] += $bobot;

                        $studentCpmkStats[$idMhs][$kodeCpmk]['skor'] += $skor;
                        $studentCpmkStats[$idMhs][$kodeCpmk]['bobot'] += $bobot;
                    } elseif (! $asesmen->trashed()) {
                        // Hanya asesmen aktif tanpa nilai yang memicu status sementara (KF-PRB-01)
                        $studentCplStats[$idMhs][$kodeCpl]['unassessed']++;
                        $studentCpmkStats[$idMhs][$kodeCpmk]['unassessed']++;
                    }
                }
            }
        }

        $cplOptions = collect();
        if ($this->activeTab === 'cpmk') {
            $allCpmkRows = $this->aggregateSummary($studentCpmkStats, $batasLulus);
            $cplOptions = collect($allCpmkRows)
                ->pluck('kode_cpl')
                ->unique()
                ->sortBy(fn (string $kode): string => $this->naturalCodeSortKey($kode))
                ->values();

            if ($this->selectedCpl !== '' && ! $cplOptions->contains($this->selectedCpl)) {
                $this->selectedCpl = '';
            }

            $rows = $this->selectedCpl !== ''
                ? array_values(array_filter($allCpmkRows, fn (array $row): bool => $row['kode_cpl'] === $this->selectedCpl))
                : $allCpmkRows;
        } else {
            $rows = $this->aggregateSummary($studentCplStats, $batasLulus);
        }

        $radarValues = collect($rows)
            ->filter(fn (array $row): bool => $row['persentase_numeric'] !== null)
            ->map(fn (array $row): array => [
                'kode' => $row['kode'],
                'capaian' => (float) $row['persentase_numeric'],
                'formatted' => $row['persentase'],
            ])
            ->values()
            ->all();

        $radarData = $this->generateRadarChartData($radarValues);

        return [
            'cpl_options' => $cplOptions,
            'rows' => $rows,
            'batas_lulus' => $batasLulus,
            'radar_data' => $radarData,
        ];
    }

    /**
     * Mengagregasi statistik Bernilai, Sementara, Dihitung, Lulus, dan Persentase per kode (CPL atau CPMK).
     *
     * @param  array<int, array<string, array{kode_cpl: string, skor: float, bobot: float, unassessed: int}>>  $studentStats
     * @return array<int, array{
     *     kode: string,
     *     kode_cpl: string,
     *     bernilai: int,
     *     sementara: int,
     *     dihitung: int,
     *     lulus: int|string,
     *     persentase: string,
     *     persentase_numeric: ?float
     * }>
     */
    protected function aggregateSummary(array $studentStats, ?float $batasLulus): array
    {
        $summary = [];

        foreach ($studentStats as $codes) {
            foreach ($codes as $kode => $entry) {
                if ($entry['bobot'] <= 0.0) {
                    continue;
                }

                if (! isset($summary[$kode])) {
                    $summary[$kode] = [
                        'kode' => $kode,
                        'kode_cpl' => $entry['kode_cpl'],
                        'bernilai' => 0,
                        'sementara' => 0,
                        'dihitung' => 0,
                        'lulus_count' => 0,
                    ];
                }

                $summary[$kode]['bernilai']++;

                if ($entry['unassessed'] > 0) {
                    $summary[$kode]['sementara']++;
                } else {
                    $summary[$kode]['dihitung']++;

                    if ($batasLulus !== null) {
                        $capaian = ($entry['skor'] / $entry['bobot']) * 100.0;
                        if (round($capaian, 10) >= $batasLulus) {
                            $summary[$kode]['lulus_count']++;
                        }
                    }
                }
            }
        }

        return collect($summary)
            ->filter(fn (array $item): bool => $item['bernilai'] > 0)
            ->sortBy(fn (array $item): string => $this->naturalCodeSortKey($item['kode']))
            ->map(function (array $item) use ($batasLulus): array {
                $dihitung = $item['dihitung'];

                if ($batasLulus === null) {
                    $lulus = '-';
                    $persentase = '-';
                    $persentaseNumeric = null;
                } elseif ($dihitung === 0) {
                    $lulus = $item['lulus_count'];
                    $persentase = '-';
                    $persentaseNumeric = null;
                } else {
                    $lulus = $item['lulus_count'];
                    $persentaseNumeric = ($lulus / $dihitung) * 100.0;
                    $persentase = number_format($persentaseNumeric, 1, ',', '').'%';
                }

                return [
                    'kode' => $item['kode'],
                    'kode_cpl' => $item['kode_cpl'],
                    'bernilai' => $item['bernilai'],
                    'sementara' => $item['sementara'],
                    'dihitung' => $dihitung,
                    'lulus' => $lulus,
                    'persentase' => $persentase,
                    'persentase_numeric' => $persentaseNumeric,
                ];
            })
            ->values()
            ->all();
    }

    protected function naturalCodeSortKey(string $kode): string
    {
        if (preg_match('/^([A-Za-z]+)(\d+)$/', $kode, $matches)) {
            return sprintf('%s%05d', $matches[1], (int) $matches[2]);
        }

        return $kode;
    }

    /**
     * Menghasilkan data geometri SVG untuk grafik radar persentase kelulusan angkatan (KF-CPA-07 & KF-CPA-08).
     *
     * @param  array<int, array{kode: string, capaian: float, formatted: string}>  $values
     * @return ?array<string, mixed>
     */
    protected function generateRadarChartData(array $values): ?array
    {
        $count = count($values);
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

        $axes = [];
        $dataPolygonPoints = [];
        $dataCircles = [];

        for ($i = 0; $i < $count; $i++) {
            $item = $values[$i];
            $angle = -M_PI / 2 + (2 * M_PI * $i / $count);

            $axisX = $cx + $maxRadius * cos($angle);
            $axisY = $cy + $maxRadius * sin($angle);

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
                'kode' => $item['kode'],
                'formatted' => $item['formatted'],
                'x2' => sprintf('%.2f', $axisX),
                'y2' => sprintf('%.2f', $axisY),
                'lx' => sprintf('%.2f', $lx),
                'ly' => sprintf('%.2f', $ly),
                'text_anchor' => $textAnchor,
            ];

            $capaianClamped = max(0.0, min(100.0, (float) $item['capaian']));
            $dataR = $maxRadius * ($capaianClamped / 100.0);
            $dx = $cx + $dataR * cos($angle);
            $dy = $cy + $dataR * sin($angle);

            $dataPolygonPoints[] = sprintf('%.2f,%.2f', $dx, $dy);
            $dataCircles[] = [
                'cx' => sprintf('%.2f', $dx),
                'cy' => sprintf('%.2f', $dy),
                'kode' => $item['kode'],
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
