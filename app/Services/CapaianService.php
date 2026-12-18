<?php

namespace App\Services;

use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Kuliah;
use App\Models\Mahasiswa;
use App\Models\MkCpmk;
use App\Models\NilaiAsesmen;
use Illuminate\Support\Collection;

class CapaianService
{
    /**
     * Rumus addendum 4.1: skor asesmen = nilai_angka * bobot_persentase / 100.
     */
    public function hitungSkorAsesmen(float $nilaiAngka, float $bobotPersentase): float
    {
        return $nilaiAngka * $bobotPersentase / 100.0;
    }

    /**
     * Rumus addendum 4.4: capaian (%) = skor / bobot_dinilai * 100.
     */
    public function hitungCapaianPersen(float $totalSkor, float $totalBobotDinilai): float
    {
        return ($totalSkor / $totalBobotDinilai) * 100.0;
    }

    /**
     * Mengevaluasi capaian satu mahasiswa pada satu MK-CPMK berdasarkan addendum bagian 4.
     *
     * @param  Collection<int|string, NilaiAsesmen>  $nilaiByAsesmen
     * @return array{
     *     skor: float,
     *     bobot: float,
     *     capaian: ?float,
     *     unassessed_count: int,
     *     has_nilai: bool,
     *     is_provisional: bool
     * }
     */
    public function evaluasiMkCpmkMahasiswa(MkCpmk $mkCpmk, Collection $nilaiByAsesmen): array
    {
        $skor = 0.0;
        $bobot = 0.0;
        $unassessedCount = 0;

        foreach ($mkCpmk->asesmens as $asesmen) {
            $nilai = $nilaiByAsesmen->get($asesmen->id_asesmen);

            if ($nilai !== null && $nilai->nilai_angka !== null) {
                $bobotAsesmen = (float) $asesmen->bobot_persentase;
                $skor += $this->hitungSkorAsesmen((float) $nilai->nilai_angka, $bobotAsesmen);
                $bobot += $bobotAsesmen;
            } elseif (! $asesmen->trashed()) {
                // Addendum 4.5 & 4.6: hanya asesmen aktif tanpa nilai yang menandai capaian sementara
                $unassessedCount++;
            }
        }

        if ($bobot <= 0.0) {
            return [
                'skor' => 0.0,
                'bobot' => 0.0,
                'capaian' => null,
                'unassessed_count' => $unassessedCount,
                'has_nilai' => false,
                'is_provisional' => false,
            ];
        }

        return [
            'skor' => $skor,
            'bobot' => $bobot,
            'capaian' => $this->hitungCapaianPersen($skor, $bobot),
            'unassessed_count' => $unassessedCount,
            'has_nilai' => true,
            'is_provisional' => $unassessedCount > 0,
        ];
    }

    /**
     * Format angka addendum 4.8: koma desimal, tanpa nol tidak perlu.
     */
    public function formatAngka(float $angka, int $maxDecimals = 1): string
    {
        $formatted = number_format($angka, $maxDecimals, ',', '');

        if (str_contains($formatted, ',')) {
            $formatted = rtrim($formatted, '0');
            $formatted = rtrim($formatted, ',');
        }

        return $formatted === '-0' ? '0' : $formatted;
    }

    /**
     * Format sel rekap capaian kelas: "skor (persen%)" (KF-RKPK-03, KF-RKPK-04).
     */
    public function formatSkorPersen(float $skor, float $capaian): string
    {
        $skorStr = $this->formatAngka($skor, 1);
        $persenStr = $this->formatAngka($capaian, 1).'%';

        return "{$skorStr} ({$persenStr})";
    }

    /**
     * Format capaian Rapor OBE & PDF: "skor / bobot (persen%)" (KF-RPR-23).
     *
     * @return array{text: string, persen: string}
     */
    public function formatSkorBobotPersen(float $skor, float $bobot, float $capaian): array
    {
        $skorStr = $this->formatAngka($skor, 2);
        $bobotStr = $this->formatAngka($bobot, 2);
        $persenStr = $this->formatAngka($capaian, 1).'%';

        return [
            'text' => "{$skorStr} / {$bobotStr} ({$persenStr})",
            'persen' => $persenStr,
        ];
    }

    public function naturalCodeSortKey(string $kode): string
    {
        if (preg_match('/^([A-Za-z]+)(\d+)$/', $kode, $matches)) {
            return sprintf('%s%05d', $matches[1], (int) $matches[2]);
        }

        return $kode;
    }

    /**
     * Mengambil seluruh kelas dalam cakupan dosen (Pengampu MK dan/atau Koordinator MK) tanpa duplikat (KF-RKPK-01).
     *
     * @return Collection<int, Kelas>
     */
    public function getDosenScopedClasses(Dosen $dosen): Collection
    {
        return Kelas::query()
            ->with(['matakuliah', 'dosenPengampu'])
            ->where(function ($query) use ($dosen) {
                $query->where('id_dosen', $dosen->id_dosen)
                    ->orWhereHas('matakuliah', function ($mkQuery) use ($dosen) {
                        $mkQuery->where('id_dosen_kordinator', $dosen->id_dosen);
                    });
            })
            ->orderBy('kode_mk')
            ->orderBy('nama_kls')
            ->get();
    }

    /**
     * Mengambil daftar semester unik peserta berstatus submitted pada kelas, diurutkan terbaru lebih dulu (KF-RKPK-02).
     *
     * @return Collection<int, string>
     */
    public function getClassSemesters(int $idKelas): Collection
    {
        return Kuliah::query()
            ->where('id_kelas', $idKelas)
            ->where('status_krs', 'submitted')
            ->distinct()
            ->pluck('semester')
            ->filter(fn (?string $s): bool => $s !== null && trim($s) !== '')
            ->sort(function (string $a, string $b): int {
                return $this->semesterSortKey($b) <=> $this->semesterSortKey($a);
            })
            ->values();
    }

    protected function semesterSortKey(string $semester): string
    {
        if (preg_match('/^(\d{4})\/(\d{4})\s+(ganjil|genap)$/i', trim($semester), $matches)) {
            $termOrder = strtolower($matches[3]) === 'genap' ? '2' : '1';

            return sprintf('1-%04d-%s', (int) $matches[1], $termOrder);
        }

        return '0-'.mb_strtolower(trim($semester));
    }

    /**
     * Menghitung rekap capaian CPMK untuk satu kelas dan satu semester (dipakai bersama oleh UI dan Export .xlsx).
     *
     * @return array{
     *     cpmk_columns: array<int, array{
     *         id_mk_cpmk: int,
     *         kode_cpmk: string,
     *         kode_cpl: string,
     *         deskripsi_cpmk: string,
     *         is_active: bool
     *     }>,
     *     rows: array<int, array{
     *         id_kuliah: int,
     *         id_mhs: int,
     *         nim: string,
     *         nama_mhs: string,
     *         cells: array<int, array{
     *             has_nilai: bool,
     *             skor: ?float,
     *             bobot: ?float,
     *             capaian: ?float,
     *             is_provisional: bool,
     *             display: string
     *         }>,
     *         provisional_cpmks: array<int, string>
     *     }>,
     *     averages: array<int, array{
     *         has_data: bool,
     *         skor: ?float,
     *         capaian: ?float,
     *         display: string
     *     }>,
     *     has_provisional: bool,
     *     total_peserta: int
     * }
     */
    public function hitungRekapCapaianKelas(
        Kelas $kelas,
        string $semester,
        string $sortField = 'nim',
        string $sortDirection = 'asc'
    ): array {
        $sortField = in_array($sortField, ['nim', 'nama_mhs'], true) ? $sortField : 'nim';
        $sortDirection = $sortDirection === 'desc' ? 'desc' : 'asc';

        // Ambil peserta berstatus submitted pada kelas + semester terpilih; mahasiswa tanpa akun (id_pengguna NULL) tetap tampil
        $kuliahs = Kuliah::query()
            ->join('mahasiswa', 'kuliah.id_mhs', '=', 'mahasiswa.id_mhs')
            ->with([
                'mahasiswa:id_mhs,nim,nama_mhs,id_pengguna',
                'nilaiAsesmens:id_nilai,id_asesmen,id_kuliah,nilai_angka',
            ])
            ->where('kuliah.id_kelas', $kelas->id_kelas)
            ->where('kuliah.semester', $semester)
            ->where('kuliah.status_krs', 'submitted')
            ->select('kuliah.*')
            ->orderBy("mahasiswa.{$sortField}", $sortDirection)
            ->orderBy('mahasiswa.nim', 'asc')
            ->get();

        // Kumpulkan semua id_asesmen yang memiliki nilai pada peserta kelas + semester ini
        $valuedAsesmenIds = [];
        foreach ($kuliahs as $kuliah) {
            foreach ($kuliah->nilaiAsesmens as $nilai) {
                if ($nilai->nilai_angka !== null) {
                    $valuedAsesmenIds[$nilai->id_asesmen] = true;
                }
            }
        }

        // Ambil pemetaan MK-CPMK milik MK kelas ini (termasuk soft delete untuk cek nilai)
        $allMkCpmks = MkCpmk::withTrashed()
            ->with([
                'cpmk:kode_cpmk,kode_cpl,deskripsi_cpmk',
                'asesmens' => fn ($q) => $q->withTrashed()->select(['id_asesmen', 'id_mk_cpmk', 'bobot_persentase', 'deleted_at']),
            ])
            ->where('kode_mk', $kelas->kode_mk)
            ->get()
            ->sortBy(fn (MkCpmk $mc): string => $this->naturalCodeSortKey($mc->kode_cpmk))
            ->values();

        // Filter kolom CPMK sesuai KF-RKPK-03:
        // Aktif + punya min. 1 asesmen aktif; atau soft delete bila ada nilai pada kelas + semester ini
        $selectedMkCpmks = $allMkCpmks->filter(function (MkCpmk $mc) use ($valuedAsesmenIds): bool {
            $hasActiveAsesmen = $mc->asesmens->contains(fn ($a) => ! $a->trashed());
            $isActiveColumn = ! $mc->trashed() && $hasActiveAsesmen;

            if ($isActiveColumn) {
                return true;
            }

            return $mc->asesmens->contains(fn ($a) => isset($valuedAsesmenIds[$a->id_asesmen]));
        })->values();

        $cpmkColumns = $selectedMkCpmks->map(function (MkCpmk $mc): array {
            $hasActiveAsesmen = $mc->asesmens->contains(fn ($a) => ! $a->trashed());
            $isActiveColumn = ! $mc->trashed() && $hasActiveAsesmen;

            return [
                'id_mk_cpmk' => $mc->id_mk_cpmk,
                'kode_cpmk' => $mc->kode_cpmk,
                'kode_cpl' => $mc->cpmk?->kode_cpl ?? '',
                'deskripsi_cpmk' => $mc->cpmk?->deskripsi_cpmk ?? '',
                'is_active' => $isActiveColumn,
            ];
        })->all();

        $avgAccumulators = [];
        foreach ($selectedMkCpmks as $mc) {
            $avgAccumulators[$mc->id_mk_cpmk] = [
                'sum_skor' => 0.0,
                'sum_capaian' => 0.0,
                'count' => 0,
            ];
        }

        $rows = [];
        $hasProvisional = false;

        foreach ($kuliahs as $kuliah) {
            $nilaiByAsesmen = $kuliah->nilaiAsesmens->keyBy('id_asesmen');
            $cells = [];
            $provisionalCpmks = [];

            foreach ($selectedMkCpmks as $mc) {
                $eval = $this->evaluasiMkCpmkMahasiswa($mc, $nilaiByAsesmen);

                if (! $eval['has_nilai']) {
                    $cells[$mc->id_mk_cpmk] = [
                        'has_nilai' => false,
                        'skor' => null,
                        'bobot' => null,
                        'capaian' => null,
                        'is_provisional' => false,
                        'display' => '-',
                    ];
                } else {
                    $capaian = (float) $eval['capaian'];
                    $skor = (float) $eval['skor'];
                    $display = $this->formatSkorPersen($skor, $capaian);

                    if ($eval['is_provisional']) {
                        $hasProvisional = true;
                        $provisionalCpmks[] = $mc->kode_cpmk;
                    } else {
                        // KF-RKPK-04: hanya capaian tidak sementara yang dihitung di rata-rata
                        $avgAccumulators[$mc->id_mk_cpmk]['sum_skor'] += $skor;
                        $avgAccumulators[$mc->id_mk_cpmk]['sum_capaian'] += $capaian;
                        $avgAccumulators[$mc->id_mk_cpmk]['count']++;
                    }

                    $cells[$mc->id_mk_cpmk] = [
                        'has_nilai' => true,
                        'skor' => $skor,
                        'bobot' => (float) $eval['bobot'],
                        'capaian' => $capaian,
                        'is_provisional' => $eval['is_provisional'],
                        'display' => $display,
                    ];
                }
            }

            $rows[] = [
                'id_kuliah' => $kuliah->id_kuliah,
                'id_mhs' => $kuliah->id_mhs,
                'nim' => $kuliah->mahasiswa?->nim ?? '-',
                'nama_mhs' => $kuliah->mahasiswa?->nama_mhs ?? '-',
                'cells' => $cells,
                'provisional_cpmks' => $provisionalCpmks,
            ];
        }

        $averages = [];
        foreach ($selectedMkCpmks as $mc) {
            $acc = $avgAccumulators[$mc->id_mk_cpmk];
            if ($acc['count'] > 0) {
                $avgSkor = $acc['sum_skor'] / $acc['count'];
                $avgCapaian = $acc['sum_capaian'] / $acc['count'];
                $averages[$mc->id_mk_cpmk] = [
                    'has_data' => true,
                    'skor' => $avgSkor,
                    'capaian' => $avgCapaian,
                    'display' => $this->formatSkorPersen($avgSkor, $avgCapaian),
                ];
            } else {
                $averages[$mc->id_mk_cpmk] = [
                    'has_data' => false,
                    'skor' => null,
                    'capaian' => null,
                    'display' => '-',
                ];
            }
        }

        return [
            'cpmk_columns' => $cpmkColumns,
            'rows' => $rows,
            'averages' => $averages,
            'has_provisional' => $hasProvisional,
            'total_peserta' => $kuliahs->count(),
        ];
    }

    /**
     * Menghitung Rapor OBE Mahasiswa (dipakai bersama oleh layar Rapor OBE dan unduhan PDF).
     *
     * @return array{
     *     has_nilai: bool,
     *     active_cpls: Collection,
     *     matrix_rows: array<int, array<string, mixed>>,
     *     gabungan_rows: array<string, array<string, mixed>>,
     *     has_provisional: bool,
     *     radar_data: ?array<string, mixed>,
     *     cpmk_cpl_options: Collection,
     *     cpmk_rows: array<int, array<string, mixed>>,
     *     has_cpmk_provisional: bool,
     *     cpmk_radar_data: ?array<string, mixed>,
     *     cpl_details: array<int, array<string, mixed>>,
     *     selected_cpl: string
     * }
     */
    public function hitungRaporMahasiswa(Mahasiswa $mahasiswa, string $selectedCpl = ''): array
    {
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
                'cpl_details' => [],
                'selected_cpl' => $selectedCpl,
            ];
        }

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
                'cpl_details' => [],
                'selected_cpl' => $selectedCpl,
            ];
        }

        // MK mengulang: hanya ambil kuliah terbaru (id_kuliah terbesar yang punya nilai)
        $activeKuliahs = $kuliahsWithNilai
            ->groupBy(fn ($k) => $k->kelas->kode_mk)
            ->map(fn ($group) => $group->sortByDesc('id_kuliah')->first())
            ->sortBy(fn ($k): string => $this->naturalCodeSortKey($k->kelas->kode_mk))
            ->values();

        $kodeMks = $activeKuliahs->pluck('kelas.kode_mk')->unique();
        $allMkCpmks = MkCpmk::withTrashed()
            ->with([
                'asesmens' => fn ($q) => $q->withTrashed(),
                'cpmk.cpl',
            ])
            ->whereIn('kode_mk', $kodeMks)
            ->get();

        $cplAccumulator = [];
        $cpmkAccumulator = [];
        $cplMkDetails = [];
        $rawMatrix = [];
        $hasGlobalProvisional = false;

        foreach ($activeKuliahs as $kuliah) {
            $mk = $kuliah->kelas->matakuliah;
            $kodeMk = $mk->kode_mk;
            $nilaiByAsesmen = $kuliah->nilaiAsesmens->keyBy('id_asesmen');

            $mkCpmksInMk = $allMkCpmks->where('kode_mk', $kodeMk);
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
                $mkCpmkDetailRows = [];

                $sortedMkCpmkList = $mkCpmkList
                    ->sortBy(fn (MkCpmk $mc): string => $this->naturalCodeSortKey($mc->kode_cpmk))
                    ->values();

                foreach ($sortedMkCpmkList as $mkCpmk) {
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

                    $eval = $this->evaluasiMkCpmkMahasiswa($mkCpmk, $nilaiByAsesmen);

                    $skorObtained += $eval['skor'];
                    $bobotDinilai += $eval['bobot'];
                    $unassessedCount += $eval['unassessed_count'];

                    $cpmkAccumulator[$kodeCpmk]['total_skor'] += $eval['skor'];
                    $cpmkAccumulator[$kodeCpmk]['total_bobot'] += $eval['bobot'];
                    $cpmkAccumulator[$kodeCpmk]['unassessed_count'] += $eval['unassessed_count'];

                    if ($eval['has_nilai']) {
                        $formattedCpmkItem = $this->formatSkorBobotPersen(
                            $eval['skor'],
                            $eval['bobot'],
                            (float) $eval['capaian']
                        );

                        $mkCpmkDetailRows[] = [
                            'kode_cpmk' => $kodeCpmk,
                            'deskripsi_cpmk' => $mkCpmk->cpmk->deskripsi_cpmk,
                            'capaian_text' => $formattedCpmkItem['text'],
                            'is_provisional' => $eval['is_provisional'],
                            'is_active' => ! $mkCpmk->trashed(),
                        ];
                    }
                }

                $cplAccumulator[$kodeCpl]['total_skor'] += $skorObtained;
                $cplAccumulator[$kodeCpl]['total_bobot'] += $bobotDinilai;
                $cplAccumulator[$kodeCpl]['unassessed_count'] += $unassessedCount;

                if ($bobotDinilai > 0) {
                    $capaian = $this->hitungCapaianPersen($skorObtained, $bobotDinilai);
                    $isProvisional = ($unassessedCount > 0);
                    $formattedCell = $this->formatSkorBobotPersen($skorObtained, $bobotDinilai, $capaian);

                    $rowCells[$kodeCpl] = [
                        'has_cpmk' => true,
                        'value' => $formattedCell['text'],
                        'numeric_value' => $capaian,
                        'is_provisional' => $isProvisional,
                    ];

                    if ($isProvisional) {
                        $hasGlobalProvisional = true;
                    }

                    $cplMkDetails[$kodeCpl][] = [
                        'kode_mk' => $kodeMk,
                        'nama_mk' => $mk->nama_mk,
                        'capaian_text' => $formattedCell['text'],
                        'is_provisional' => $isProvisional,
                        'cpmks' => $mkCpmkDetailRows,
                    ];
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

        $activeCpls = collect($cplAccumulator)
            ->filter(fn (array $item): bool => $item['total_bobot'] > 0)
            ->map(fn (array $item) => $item['cpl'])
            ->sortBy(fn ($cpl): string => $this->naturalCodeSortKey($cpl->kode_cpl))
            ->values();

        $matrixRows = [];
        foreach ($rawMatrix as $rawRow) {
            $cells = [];
            foreach ($activeCpls as $cpl) {
                $kodeCpl = $cpl->kode_cpl;
                if (isset($rawRow['cells'][$kodeCpl]) && $rawRow['cells'][$kodeCpl]['has_cpmk']) {
                    $cells[$kodeCpl] = $rawRow['cells'][$kodeCpl];
                } else {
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

        $gabunganRows = [];
        $radarCplValues = [];

        foreach ($activeCpls as $cpl) {
            $kodeCpl = $cpl->kode_cpl;
            $data = $cplAccumulator[$kodeCpl];

            if ($data['total_bobot'] > 0) {
                $capaianGabungan = $this->hitungCapaianPersen($data['total_skor'], $data['total_bobot']);
                $formattedGabungan = $this->formatSkorBobotPersen($data['total_skor'], $data['total_bobot'], $capaianGabungan);
                $formattedRadar = number_format($capaianGabungan, 1, ',', '').'%';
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

        $radarData = $this->generateRadarChartData($radarCplValues);

        $allActiveCpmks = collect($cpmkAccumulator)
            ->filter(fn (array $item): bool => $item['total_bobot'] > 0)
            ->sortBy(fn (array $item): string => $this->naturalCodeSortKey($item['kode_cpmk']))
            ->values();

        $cpmkCplOptions = $allActiveCpmks
            ->pluck('kode_cpl')
            ->unique()
            ->sortBy(fn (string $kode): string => $this->naturalCodeSortKey($kode))
            ->values();

        if ($selectedCpl !== '' && ! $cpmkCplOptions->contains($selectedCpl)) {
            $selectedCpl = '';
        }

        $filteredCpmks = $selectedCpl !== ''
            ? $allActiveCpmks->where('kode_cpl', $selectedCpl)->values()
            : $allActiveCpmks;

        $cpmkRows = [];
        $radarCpmkValues = [];
        $hasCpmkProvisional = false;

        foreach ($filteredCpmks as $item) {
            $capaian = $this->hitungCapaianPersen($item['total_skor'], $item['total_bobot']);
            $isProvisional = ($item['unassessed_count'] > 0);
            if ($isProvisional) {
                $hasCpmkProvisional = true;
            }

            $formattedCpmk = $this->formatSkorBobotPersen($item['total_skor'], $item['total_bobot'], $capaian);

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

        $cplDetails = [];
        foreach ($activeCpls as $cpl) {
            $kodeCpl = $cpl->kode_cpl;
            $matakuliahs = $cplMkDetails[$kodeCpl] ?? [];
            if (empty($matakuliahs)) {
                continue;
            }

            $cplDetails[] = [
                'kode_cpl' => $kodeCpl,
                'deskripsi_cpl' => $cpl->deskripsi_cpl,
                'matakuliahs' => $matakuliahs,
            ];
        }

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
            'cpl_details' => $cplDetails,
            'selected_cpl' => $selectedCpl,
        ];
    }

    /**
     * Menghasilkan data geometri SVG untuk grafik radar capaian (CPL / CPMK).
     *
     * @param  array<int, array{kode_cpl: string, capaian: float, formatted: string}>  $values
     */
    public function generateRadarChartData(array $values): ?array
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
                'kode_cpl' => $item['kode_cpl'],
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
