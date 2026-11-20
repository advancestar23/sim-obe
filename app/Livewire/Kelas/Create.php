<?php

namespace App\Livewire\Kelas;

use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Matakuliah;
use Livewire\Attributes\Url;
use Livewire\Component;

class Create extends Component
{
    #[Url(as: 'mk')]
    public string $kode_mk = '';

    public string $nama_kls = '';

    public ?int $id_dosen = null;

    public ?string $ruangan = null;

    public string $hari = '';

    public string $jam_mulai = '';

    public string $jam_selesai = '';

    public function mount(?string $mk = null, ?string $kode_mk = null): void
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $this->kode_mk = $mk ?? $kode_mk ?? (string) request()->query('mk', '');

        if ($this->kode_mk === '') {
            $this->redirect(route('kelas.index'));

            return;
        }

        Matakuliah::findOrFail($this->kode_mk);
    }

    public function save()
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $this->validate([
            'nama_kls' => ['required', 'string', 'max:15'],
            'id_dosen' => ['required', 'integer', 'exists:dosen,id_dosen'],
            'ruangan' => ['nullable', 'string', 'max:15'],
            'hari' => ['required', 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i'],
        ], [
            'nama_kls.required' => 'Data tidak boleh kosong',
            'nama_kls.max' => 'Maksimal 15 karakter.',
            'id_dosen.required' => 'Data tidak boleh kosong',
            'id_dosen.exists' => 'Data dosen tidak valid.',
            'ruangan.max' => 'Maksimal 15 karakter.',
            'hari.required' => 'Data tidak boleh kosong',
            'hari.in' => 'Pilihan hari tidak valid.',
            'jam_mulai.required' => 'Data tidak boleh kosong',
            'jam_mulai.date_format' => 'Format jam mulai tidak valid.',
            'jam_selesai.required' => 'Data tidak boleh kosong',
            'jam_selesai.date_format' => 'Format jam selesai tidak valid.',
        ]);

        // Validasi: jam selesai harus lebih besar dari jam mulai
        if ($this->jam_selesai <= $this->jam_mulai) {
            $this->addError('jam_selesai', 'Jam selesai harus lebih besar dari jam mulai.');

            return;
        }

        // Validasi: nama kelas unik per mata kuliah (case-insensitive & trim)
        $namaTrim = trim($this->nama_kls);
        $namaExists = Kelas::where('kode_mk', $this->kode_mk)
            ->whereRaw('LOWER(TRIM(nama_kls)) = ?', [strtolower($namaTrim)])
            ->exists();

        if ($namaExists) {
            $this->addError('nama_kls', 'Nama kelas sudah digunakan pada mata kuliah ini.');

            return;
        }

        // Validasi: bentrok jadwal dosen
        $isBentrok = Kelas::cekBentrokJadwal(
            (int) $this->id_dosen,
            $this->hari,
            $this->jam_mulai,
            $this->jam_selesai
        );

        if ($isBentrok) {
            $this->addError('id_dosen', 'Dosen sudah mengampu kelas lain pada hari dan jam yang beririsan.');

            return;
        }

        Kelas::create([
            'kode_mk' => $this->kode_mk,
            'id_dosen' => (int) $this->id_dosen,
            'nama_kls' => $namaTrim,
            'ruangan' => $this->ruangan ? trim($this->ruangan) : null,
            'hari' => $this->hari,
            'jam_mulai' => "2000-01-01 {$this->jam_mulai}:00",
            'jam_selesai' => "2000-01-01 {$this->jam_selesai}:00",
        ]);

        session()->flash('success', 'Data berhasil disimpan');

        return $this->redirect(route('kelas.index', ['mk' => $this->kode_mk]));
    }

    public function render()
    {
        $matakuliah = Matakuliah::find($this->kode_mk);
        $dosenList = Dosen::with('pengguna')->orderBy('nama_dosen')->get();

        return view('livewire.kelas.create', [
            'matakuliah' => $matakuliah,
            'dosenList' => $dosenList,
        ])->layout('layouts.app', ['title' => 'Tambah Kelas Mata Kuliah']);
    }
}
