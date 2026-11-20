<?php

namespace App\Livewire\MataKuliah;

use App\Models\Cpl;
use App\Models\Dosen;
use App\Models\Matakuliah;
use App\Models\MkCpl;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Create extends Component
{
    public string $nama_mk = '';

    public ?int $sks = null;

    public string $id_dosen_kordinator = '';

    /** @var array<int, string> */
    public array $selected_cpl = [];

    public function mount(): void
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }
    }

    protected function rules(): array
    {
        return [
            'nama_mk' => [
                'required',
                'string',
                'max:100',
                Rule::unique('matakuliah', 'nama_mk'),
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

        $kode = Matakuliah::generateNextKode();

        try {
            DB::transaction(function () use ($kode) {
                Matakuliah::create([
                    'kode_mk' => $kode,
                    'id_dosen_kordinator' => (int) $this->id_dosen_kordinator,
                    'nama_mk' => trim($this->nama_mk),
                    'sks' => (int) $this->sks,
                ]);

                if (! empty($this->selected_cpl)) {
                    $insertData = [];
                    foreach ($this->selected_cpl as $kodeCpl) {
                        $insertData[] = [
                            'kode_mk' => $kode,
                            'kode_cpl' => $kodeCpl,
                        ];
                    }
                    MkCpl::insert($insertData);
                }
            });
        } catch (UniqueConstraintViolationException) {
            $this->addError('nama_mk', 'Kode MK sudah digunakan, silakan coba lagi');

            return null;
        }

        session()->flash('status', 'Data berhasil disimpan');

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

        return view('livewire.mata-kuliah.create', [
            'dosens' => $dosens,
            'cpls' => $cpls,
        ])->layout('layouts.app', [
            'title' => 'Tambah Mata Kuliah Baru',
        ]);
    }
}
