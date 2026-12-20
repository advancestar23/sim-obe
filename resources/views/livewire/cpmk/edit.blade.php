<div>
    <div class="mb-3">
        <a href="{{ route('cpmk.index', ['mk' => $kode_mk]) }}" class="text-decoration-none d-inline-flex align-items-center gap-1 text-muted small">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Daftar CPMK</span>
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white border-bottom py-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="card-title fw-bold mb-0">Formulir Perubahan CPMK</h5>
                <div class="ms-auto text-end">
                    <span class="badge bg-light text-dark border px-3 py-2 fw-normal">
                        Mata Kuliah: {{ $kode_mk }} - {{ $nama_mk }}
                    </span>
                </div>
            </div>
        </div>
        <div class="card-body p-4">
            {{-- Alert Pesan Validasi Error --}}
            @if ($errors->any())
                <div class="alert alert-danger d-flex align-items-center gap-2 mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
                    <div>{{ $errors->first() }}</div>
                </div>
            @endif

            <form wire:submit="save" novalidate>
                {{-- Field Kode CPMK (Terkunci, KF-CPMK-16) --}}
                <div class="mb-4">
                    <label class="form-label fw-semibold">Kode CPMK</label>
                    <div class="d-flex align-items-center justify-content-between p-3 bg-light rounded border flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge text-bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 fw-bold fs-6">
                                {{ $kode_cpmk }}
                            </span>
                            <span class="text-muted small">
                                <i class="bi bi-lock-fill me-1"></i>
                                Kode CPMK bersifat permanen dan tidak dapat diubah (Read-only)
                            </span>
                        </div>
                        <span class="badge bg-secondary-subtle text-secondary border">
                            <i class="bi bi-lock-fill me-1"></i> Terkunci
                        </span>
                    </div>
                </div>

                {{-- Field CPL Terkait (Terkunci, KF-CPMK-16) --}}
                <div class="mb-4">
                    <label class="form-label fw-semibold">CPL Terkait</label>
                    <div class="d-flex align-items-center justify-content-between p-3 bg-light rounded border flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge text-bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 fw-bold fs-6">
                                {{ $kode_cpl }}
                            </span>
                            <span class="text-muted small">
                                {{ $deskripsi_cpl }}
                            </span>
                        </div>
                        <span class="badge bg-secondary-subtle text-secondary border">
                            <i class="bi bi-lock-fill me-1"></i> Terkunci
                        </span>
                    </div>
                </div>

                {{-- Field Rumusan CPMK --}}
                <div class="mb-4">
                    <label for="deskripsi_cpmk" class="form-label fw-semibold">
                        Rumusan CPMK <span class="text-danger">*</span>
                    </label>
                    <textarea id="deskripsi_cpmk"
                              wire:model="deskripsi_cpmk"
                              rows="4"
                              class="form-control @error('deskripsi_cpmk') is-invalid @enderror"
                              placeholder="Tuliskan rumusan capaian mata kuliah secara jelas..."></textarea>
                    @error('deskripsi_cpmk')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Bagian Asesmen (KF-CPMK-19) --}}
                <div class="mb-4 p-3 bg-light rounded border">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold mb-0 text-dark">
                            Asesmen & Bobot Penilaian
                        </h6>
                        <span class="badge {{ $projectedTotalBobot > 100 ? 'bg-danger' : 'bg-secondary' }}">
                            Total bobot asesmen MK: {{ $projectedTotalBobot }} / 100%
                        </span>
                    </div>

                    @foreach ($asesmens as $index => $row)
                        @php
                            $hasNilaiRow = ! empty($row['has_nilai']);
                            $canDelete = count($asesmens) > 1 && ! $hasNilaiRow;
                            $hasThirdCol = $hasNilaiRow || $canDelete;
                        @endphp
                        <div class="row g-2 align-items-center mb-2">
                            <div class="{{ $hasThirdCol ? 'col-12 col-md-6' : 'col-12 col-md-7' }}">
                                @if ($hasNilaiRow)
                                    <div class="d-flex align-items-center gap-2">
                                        <input type="text"
                                               class="form-control form-control-sm bg-light"
                                               value="{{ ucfirst($row['teknik_penilaian']) }}"
                                               readonly>
                                    </div>
                                @else
                                    <select wire:model.live="asesmens.{{ $index }}.teknik_penilaian"
                                            class="form-select form-select-sm">
                                        <option value="">-- Pilih Teknik Penilaian --</option>
                                        <option value="tugas">Tugas</option>
                                        <option value="quiz">Quiz</option>
                                        <option value="uts">UTS</option>
                                        <option value="uas">UAS</option>
                                    </select>
                                @endif
                            </div>
                            <div class="{{ $hasThirdCol ? 'col-12 col-md-4' : 'col-12 col-md-5' }}">
                                <div class="input-group input-group-sm">
                                    <input type="number"
                                           step="1"
                                           min="1"
                                           max="100"
                                           onkeydown="if(event.key==='-'||event.key==='+'||event.key==='e'||event.key==='E'||event.key==='.')event.preventDefault();"
                                           wire:model.live="asesmens.{{ $index }}.bobot_persentase"
                                           class="form-control"
                                           placeholder="Bobot persentase">
                                    <span class="input-group-text">%</span>
                                </div>
                            </div>
                            @if ($hasThirdCol)
                                <div class="col-12 col-md-2 text-end">
                                    @if ($hasNilaiRow)
                                        <span class="badge bg-secondary-subtle text-muted border py-2 w-100 text-center" title="Asesmen yang sudah memiliki nilai tidak dapat dihapus">
                                            Sudah Bernilai
                                        </span>
                                    @elseif ($canDelete)
                                        <button type="button"
                                                wire:click="removeAsesmenRow({{ $index }})"
                                                class="btn btn-sm btn-outline-danger w-100"
                                                title="Hapus baris asesmen">
                                            Hapus
                                        </button>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endforeach

                    @if (count($asesmens) < 4)
                        <div class="mt-3">
                            <button type="button"
                                    wire:click="addAsesmenRow"
                                    class="btn btn-sm btn-outline-primary">
                                Tambah Asesmen
                            </button>
                        </div>
                    @endif
                </div>

                {{-- Tombol Aksi --}}
                <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                    <a href="{{ route('cpmk.index', ['mk' => $kode_mk]) }}" class="btn btn-secondary px-4">Batal</a>
                    <button type="submit" class="btn btn-primary px-4">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Konfirmasi Ubah Bobot Asesmen Bernilai (KF-CPMK-10) --}}
    @if ($confirmingBobotChange)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content shadow border-0">
                    <div class="modal-body p-4 text-center">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-warning-subtle text-warning p-3 mb-3" style="width: 64px; height: 64px;">
                            <i class="bi bi-exclamation-triangle fs-2"></i>
                        </div>

                        <h5 class="modal-title fw-bold text-dark mb-2">Konfirmasi Perubahan Bobot</h5>
                        <p class="text-muted small mb-4">
                            Asesmen ini sudah memiliki nilai. Mengubah bobot akan mengubah capaian CPMK mahasiswa. Lanjutkan?
                        </p>

                        <div class="d-flex justify-content-center gap-2">
                            <button type="button" class="btn btn-light border px-4" wire:click="cancelPrompt">
                                Tidak
                            </button>
                            <button type="button" class="btn btn-primary px-4" wire:click="confirmSaveAfterPrompt">
                                Ya, Lanjutkan
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal Konfirmasi Perubahan Rumusan CPMK Lintas MK --}}
    @if ($confirmingRumusanChange)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content shadow border-0">
                    <div class="modal-body p-4 text-center">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-warning-subtle text-warning p-3 mb-3" style="width: 64px; height: 64px;">
                            <i class="bi bi-exclamation-triangle fs-2"></i>
                        </div>

                        <h5 class="modal-title fw-bold text-dark mb-2">Konfirmasi Perubahan Rumusan CPMK</h5>
                        <p class="text-muted small mb-3">
                            CPMK ini juga digunakan pada mata kuliah lain. Perubahan rumusan CPMK akan ikut mengubah rumusan pada mata kuliah berikut:
                        </p>

                        <div class="p-3 bg-light rounded border text-start mb-4 small">
                            <ul class="mb-0 ps-3">
                                @foreach ($sharedMkList as $mkItem)
                                    <li class="fw-semibold text-dark">{{ $mkItem }}</li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="d-flex justify-content-center gap-2">
                            <button type="button" class="btn btn-light border px-4" wire:click="cancelRumusanPrompt">
                                Batal
                            </button>
                            <button type="button" class="btn btn-primary px-4" wire:click="confirmRumusanChange">
                                Ya
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
