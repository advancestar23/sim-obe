<?php

namespace App\Http\Controllers;

use App\Services\CapaianService;
use App\Services\RaporPdfService;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Throwable;

class RaporObePdfController extends Controller
{
    public function __invoke(CapaianService $capaianService, RaporPdfService $pdfService): Response|RedirectResponse
    {
        $user = auth()->user();
        if (! $user || ! $user->isMahasiswa()) {
            abort(403, 'Akses ditolak. Halaman ini hanya untuk Mahasiswa.');
        }

        $mahasiswa = $user->mahasiswa;
        if (! $mahasiswa) {
            abort(403, 'Data mahasiswa tidak ditemukan.');
        }

        $rapor = $capaianService->hitungRaporMahasiswa($mahasiswa);
        if (! $rapor['has_nilai']) {
            return redirect()
                ->route('rapor-obe.index')
                ->with('error', 'Data nilai belum tersedia');
        }

        try {
            $binary = $pdfService->generatePdfBinary($mahasiswa, $rapor);
            $filename = $pdfService->buildFilename($mahasiswa);
        } catch (Throwable) {
            return redirect()
                ->route('rapor-obe.index')
                ->with('error', 'PDF tidak dapat dibuat, coba lagi.');
        }

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
