<?php

namespace App\Livewire\MataKuliah;

use App\Models\Cpl;
use App\Models\Dosen;
use App\Models\Matakuliah;
use App\Models\MkCpl;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Edit extends Component
{
    public string $kode_mk = '';

    public string $nama_mk = '';

    public ?int $sks = null;

    public string $id_dosen_kordinator = '';

    /** @var array<int, string> */
    public array $selected_cpl = [];

    public function mount(string $kode): void
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $mk = Matakuliah::with('cpls')->findOrFail($kode);

        $this->kode_mk = $mk->kode_mk;
        $this->nama_mk = $mk->nama_mk;
        $this->sks = $mk->sks;
        $this->id_dosen_kordinator = (string) $mk->id_dosen_kordinator;
        $this->selected_cpl = $mk->cpls->pluck('kode_cpl')->toArray();
    }

    protected function rules(): array
    {
        return [
            'nama_mk' => [
                'required',
                'string',
                'max:100',
                Rule::unique('matakuliah', 'nama_mk')->ignore($this->kode_mk, 'kode_mk'),
            ],
            'sks' => [
                'required',
                'integer',
                'between:1,6',
            ],
            'id_dosen_kordinator' => [
                'required',
                'exists:dosen,id_dosen',
            ],
            'selected_cpl' => [
                'array',
            ],
            'selected_cpl.*' => [
                'exists:cpl,kode_cpl',
            ],
        ];
    }

    protected function messages(): array
    {
        return [
            'nama_mk.required' => 'Data tidak boleh kosong',
            'nama_mk.max' => 'Nama mata kuliah maksimal 100 karakter.',
            'nama_mk.unique' => 'Nama mata kuliah sudah digunakan.',
            'sks.required' => 'Data tidak boleh kosong',
            'sks.integer' => 'SKS harus bilangan bulat 1 sampai 6.',
            'sks.between' => 'SKS harus bilangan bulat 1 sampai 6.',
            'id_dosen_kordinator.required' => 'Data tidak boleh kosong',
            'id_dosen_kordinator.exists' => 'Dosen koordinator tidak valid.',
        ];
    }

    public function save(): mixed
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $this->validate();

        $mk = Matakuliah::findOrFail($this->kode_mk);

        // Periksa pencabutan CPL yang masih dipakai oleh CPMK (KF-MK-08)
        $currentCpls = MkCpl::where('kode_mk', $this->kode_mk)->pluck('kode_cpl')->toArray();
        $removedCpls = array_diff($currentCpls, $this->selected_cpl);

        foreach ($removedCpls as $removedKodeCpl) {
            if ($mk->isCplDipakaiCpmk($removedKodeCpl)) {
                $this->addError('selected_cpl', 'CPL tidak dapat dicabut karena masih digunakan oleh CPMK aktif pada MK ini.');

                return null;
            }
        }

        DB::transaction(function () use ($mk) {
            $mk->update([
                'nama_mk' => trim($this->nama_mk),
                'sks' => (int) $this->sks,
                'id_dosen_kordinator' => (int) $this->id_dosen_kordinator,
            ]);

            // Hapus CPL yang tidak lagi dipilih
            MkCpl::where('kode_mk', $mk->kode_mk)
                ->whereNotIn('kode_cpl', $this->selected_cpl)
                ->delete();

            // Tambahkan CPL baru yang dipilih
            $existing = MkCpl::where('kode_mk', $mk->kode_mk)->pluck('kode_cpl')->toArray();
            $toAdd = array_diff($this->selected_cpl, $existing);

            $insertData = [];
            foreach ($toAdd as $cplKode) {
                $insertData[] = [
                    'kode_mk' => $mk->kode_mk,
                    'kode_cpl' => $cplKode,
                ];
            }

            if (! empty($insertData)) {
                MkCpl::insert($insertData);
            }
        });

        session()->flash('status', 'Data berhasil diperbarui');

        return redirect()->route('matakuliah.index');
    }

    public function render(): View
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $dosens = Dosen::with('pengguna')
            ->orderBy('nama_dosen')
            ->get();

        $cpls = Cpl::orderBy('kode_cpl')->get();

        return view('livewire.mata-kuliah.edit', [
            'dosens' => $dosens,
            'cpls' => $cpls,
        ])->layout('layouts.app', [
            'title' => 'Edit Data Mata Kuliah',
        ]);
    }
}
