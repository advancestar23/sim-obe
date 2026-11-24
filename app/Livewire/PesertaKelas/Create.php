<?php

namespace App\Livewire\PesertaKelas;

use App\Models\Kelas;
use App\Models\Kuliah;
use App\Models\Mahasiswa;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;

class Create extends Component
{
    #[Url(as: 'kelas')]
    public ?int $selectedKelasId = null;

    public string $nim_list = '';

    public string $semester = '';

    public function mount(?int $kelas = null): void
    {
        $this->ensureAuthorizedDosen();

        if ($kelas) {
            $this->selectedKelasId = $kelas;
        } elseif (request()->query('kelas')) {
            $this->selectedKelasId = (int) request()->query('kelas');
        }

        $dosen = auth()->user()->dosen;
        $kelasModel = Kelas::where('id_kelas', $this->selectedKelasId)
            ->where('id_dosen', $dosen->id_dosen)
            ->with('matakuliah')
            ->first();

        if (! $kelasModel) {
            abort(403, 'Akses kelas tidak diizinkan atau kelas tidak ditemukan.');
        }

        // Isi otomatis semester terakhir yang pernah diketik dosen jika ada (KF-PESERTA-03 (e))
        $latestKuliah = Kuliah::whereHas('kelas', function ($q) use ($dosen) {
            $q->where('id_dosen', $dosen->id_dosen);
        })->orderByDesc('id_kuliah')->first();

        if ($latestKuliah && ! empty($latestKuliah->semester)) {
            $this->semester = $latestKuliah->semester;
        }
    }

    protected function ensureAuthorizedDosen(): void
    {
        $user = auth()->user();
        if (! $user?->isDosen() || ! $user->dosen) {
            abort(403, 'Akses tidak diizinkan.');
        }
    }

    public function save()
    {
        $this->ensureAuthorizedDosen();

        $dosen = auth()->user()->dosen;
        $kelas = Kelas::where('id_kelas', $this->selectedKelasId)
            ->where('id_dosen', $dosen->id_dosen)
            ->first();

        if (! $kelas) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $nimRaw = trim($this->nim_list);
        $semesterRaw = trim($this->semester);

        // 1. Validasi kosong
        if ($nimRaw === '' || $semesterRaw === '') {
            $this->addError('general', 'Data tidak boleh kosong');
            if ($nimRaw === '') {
                $this->addError('nim_list', 'Data tidak boleh kosong');
            }
            if ($semesterRaw === '') {
                $this->addError('semester', 'Data tidak boleh kosong');
            }

            return null;
        }

        // 2. Validasi format semester baku (KF-PESERTA-03)
        if (! preg_match('/^(\d{4})\/(\d{4})\s+(ganjil|genap)$/i', $semesterRaw, $matches)) {
            $this->addError('semester', 'Format semester harus seperti 2026/2027 Ganjil atau 2026/2027 Genap');

            return null;
        }

        $tahunAwal = (int) $matches[1];
        $tahunAkhir = (int) $matches[2];
        $tipe = ucfirst(strtolower($matches[3]));

        if ($tahunAkhir !== $tahunAwal + 1) {
            $this->addError('semester', 'Format semester harus seperti 2026/2027 Ganjil atau 2026/2027 Genap');

            return null;
        }

        $currentYear = (int) date('Y');
        if ($tahunAwal < ($currentYear - 1) || $tahunAwal > ($currentYear + 1)) {
            $this->addError('semester', 'Tahun semester harus dalam rentang tahun berjalan ± 1');

            return null;
        }

        $canonicalSemester = "{$tahunAwal}/{$tahunAkhir} {$tipe}";

        // 3. Parsing NIM (koma atau baris baru, spasi diabaikan)
        $rawNims = preg_split('/[\r\n,]+/', $nimRaw, -1, PREG_SPLIT_NO_EMPTY);
        $nims = [];
        foreach ($rawNims as $rawNim) {
            $t = trim($rawNim);
            if ($t !== '') {
                $nims[] = $t;
            }
        }

        if (empty($nims)) {
            $this->addError('nim_list', 'Data tidak boleh kosong');

            return null;
        }

        // 4. Deteksi NIM ganda dalam input yang sama (KF-PESERTA-05 (d))
        $counts = array_count_values($nims);
        $duplicates = [];
        foreach ($counts as $nim => $count) {
            if ($count > 1) {
                $duplicates[] = $nim;
            }
        }
        if (! empty($duplicates)) {
            $this->addError('nim_list', 'NIM ganda dalam daftar: '.implode(', ', $duplicates));

            return null;
        }

        // 5. Deteksi NIM tidak ditemukan di database mahasiswa (KF-PESERTA-05 (a))
        $mahasiswaRecords = Mahasiswa::whereIn('nim', $nims)->with('pengguna')->get()->keyBy('nim');
        $notFoundNims = [];
        foreach ($nims as $nim) {
            if (! isset($mahasiswaRecords[$nim])) {
                $notFoundNims[] = $nim;
            }
        }
        if (! empty($notFoundNims)) {
            $this->addError('nim_list', 'NIM tidak ditemukan: '.implode(', ', $notFoundNims));

            return null;
        }

        // 6. Deteksi NIM akun mahasiswa nonaktif (KF-PESERTA-05 (c))
        $inactiveNims = [];
        foreach ($nims as $nim) {
            $mhs = $mahasiswaRecords[$nim];
            if (! $mhs->pengguna || ! $mhs->pengguna->is_active) {
                $inactiveNims[] = $nim;
            }
        }
        if (! empty($inactiveNims)) {
            $this->addError('nim_list', 'Akun mahasiswa nonaktif: '.implode(', ', $inactiveNims));

            return null;
        }

        // 7. Deteksi NIM sudah terdaftar aktif (submitted) di kelas ini (KF-PESERTA-05 (b))
        $mhsIds = $mahasiswaRecords->pluck('id_mhs')->all();
        $existingKuliahRecords = Kuliah::where('id_kelas', $this->selectedKelasId)
            ->whereIn('id_mhs', $mhsIds)
            ->get()
            ->keyBy('id_mhs');

        $alreadySubmittedNims = [];
        foreach ($nims as $nim) {
            $mhs = $mahasiswaRecords[$nim];
            if (isset($existingKuliahRecords[$mhs->id_mhs]) && $existingKuliahRecords[$mhs->id_mhs]->status_krs === 'submitted') {
                $alreadySubmittedNims[] = $nim;
            }
        }
        if (! empty($alreadySubmittedNims)) {
            $this->addError('nim_list', 'NIM sudah terdaftar di kelas ini: '.implode(', ', $alreadySubmittedNims));

            return null;
        }

        // 7b. Deteksi NIM sudah terdaftar aktif (submitted) di kelas lain pada mata kuliah yang sama
        $otherClassKuliahRecords = Kuliah::where('status_krs', 'submitted')
            ->where('id_kelas', '!=', $this->selectedKelasId)
            ->whereHas('kelas', fn ($q) => $q->where('kode_mk', $kelas->kode_mk))
            ->whereIn('id_mhs', $mhsIds)
            ->with('mahasiswa')
            ->get();

        if ($otherClassKuliahRecords->isNotEmpty()) {
            $otherClassNims = $otherClassKuliahRecords->pluck('mahasiswa.nim')->unique()->all();
            $this->addError('nim_list', 'NIM sudah terdaftar pada kelas lain di mata kuliah ini: '.implode(', ', $otherClassNims));

            return null;
        }

        // 8. Simpan atomik (KF-PESERTA-04, KF-PESERTA-05, KF-PESERTA-07)
        DB::transaction(function () use ($nims, $mahasiswaRecords, $existingKuliahRecords, $canonicalSemester) {
            foreach ($nims as $nim) {
                $mhs = $mahasiswaRecords[$nim];
                if (isset($existingKuliahRecords[$mhs->id_mhs])) {
                    // Daftar ulang: baris lama berstatus 'dibatalkan' diaktifkan kembali
                    $existingKuliahRecords[$mhs->id_mhs]->update([
                        'status_krs' => 'submitted',
                        'semester' => $canonicalSemester,
                    ]);
                } else {
                    // Baris baru
                    Kuliah::create([
                        'id_kelas' => $this->selectedKelasId,
                        'id_mhs' => $mhs->id_mhs,
                        'semester' => $canonicalSemester,
                        'status_krs' => 'submitted',
                    ]);
                }
            }
        });

        session()->flash('status', 'Data berhasil disimpan');

        return redirect()->route('peserta-kelas.index', ['kelas' => $this->selectedKelasId]);
    }

    public function render(): View
    {
        $dosen = auth()->user()->dosen;
        $kelas = Kelas::where('id_kelas', $this->selectedKelasId)
            ->where('id_dosen', $dosen->id_dosen)
            ->with(['matakuliah', 'dosenPengampu'])
            ->firstOrFail();

        return view('livewire.peserta-kelas.create', [
            'kelas' => $kelas,
        ])->layout('layouts.app', ['title' => 'Tambah Peserta Kelas']);
    }
}
