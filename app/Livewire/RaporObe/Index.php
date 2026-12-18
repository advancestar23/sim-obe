<?php

namespace App\Livewire\RaporObe;

use App\Models\Mahasiswa;
use App\Services\CapaianService;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Index extends Component
{
    public string $selectedCpl = '';

    public function mount(): void
    {
        $this->ensureAuthorizedMahasiswa();
    }

    public function render(CapaianService $capaianService): View
    {
        $mahasiswa = $this->ensureAuthorizedMahasiswa();
        $rapor = $capaianService->hitungRaporMahasiswa($mahasiswa, $this->selectedCpl);
        $this->selectedCpl = $rapor['selected_cpl'];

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
}
