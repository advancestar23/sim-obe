<div>
    <div class="mb-3">
        <a href="{{ route('cpmk.index', ['mk' => $kode_mk]) }}" class="text-decoration-none d-inline-flex align-items-center gap-1 text-muted small">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Daftar CPMK</span>
        </a>
    </div>

    {{-- Kartu Info MK (KF-CPMK-18) --}}
    @if ($selectedMkModel)
        <div class="card shadow-sm border-0 mb-3 bg-white">
            <div class="card-body p-3">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                    <div>
                        <h6 class="fw-bold mb-1 text-dark">
                            {{ $selectedMkModel->kode_mk }} - {{ $selectedMkModel->nama_mk }}
                        </h6>
                        <span class="text-muted small">
                            {{ $selectedMkModel->sks }} SKS &bull; Dosen Koordinator: {{ $selectedMkModel->dosenKoordinator?->nama_dosen ?? '-' }}
                        </span>
                    </div>
                    <div class="text-md-end">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2">
                            Total CPMK Terdaftar: {{ $totalCpmkAktif }} Rumusan
                        </span>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Alert jika MK belum memiliki CPL (KF-CPMK-05) --}}
    @if (! $hasCpl)
        <div class="alert alert-warning d-flex align-items-center gap-2 mb-4" role="alert">
            <i class="bi bi-exclamation-circle-fill flex-shrink-0 fs-5"></i>
            <div>
                <strong>Pemberitahuan:</strong> MK ini belum memiliki CPL. Tambahkan CPL pada Kelola Mata Kuliah.
            </div>
        </div>
    @endif

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white border-bottom py-3">
            <h5 class="card-title fw-bold mb-0">Formulir Tambah CPMK</h5>
        </div>
        <div class="card-body p-4">
            {{-- Alert Pesan Validasi Error (KF-CPMK-06) --}}
            @if ($errors->any())
                <div class="alert alert-danger d-flex align-items-center gap-2 mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
                    <div>{{ $errors->first() }}</div>
                </div>
            @endif

            <form wire:submit="save" novalidate>
                {{-- Mode Input CPMK --}}
                <div class="mb-4">
                    <label class="form-label fw-semibold d-block">Mode Penambahan CPMK</label>
                    <div class="btn-group w-100" role="group" aria-label="Mode Penambahan CPMK">
                        <input type="radio"
                               class="btn-check"
                               name="cpmk_mode"
                               id="mode_new"
                               value="new"
                               wire:model.live="mode"
                               @if (! $hasCpl) disabled @endif>
                        <label class="btn btn-outline-primary" for="mode_new">Buat CPMK Baru</label>

                        <input type="radio"
                               class="btn-check"
                               name="cpmk_mode"
                               id="mode_existing"
                               value="existing"
                               wire:model.live="mode"
                               @if (! $hasCpl) disabled @endif>
                        <label class="btn btn-outline-primary" for="mode_existing">Pakai CPMK yang Sudah Ada</label>
                    </div>
                </div>

                @if ($mode === 'existing')
                    {{-- Pilih CPMK yang Sudah Ada --}}
                    <div class="mb-4">
                        <label for="selectedExistingCpmk" class="form-label fw-semibold">
                            Pilih CPMK yang Sudah Ada <span class="text-danger">*</span>
                        </label>
                        <select id="selectedExistingCpmk"
                                wire:model.live="selectedExistingCpmk"
                                class="form-select @error('selectedExistingCpmk') is-invalid @enderror"
                                @if (! $hasCpl || $existingCpmkOptions->isEmpty()) disabled @endif>
                            <option value="">-- Pilih CPMK yang sesuai dengan CPL MK ini --</option>
                            @foreach ($existingCpmkOptions as $opt)
                                <option value="{{ $opt->kode_cpmk }}">
                                    {{ $opt->kode_cpmk }} ({{ $opt->kode_cpl }}) - {{ \Illuminate\Support\Str::limit($opt->deskripsi_cpmk, 90) }}
                                </option>
                            @endforeach
                        </select>
                        @if ($hasCpl && $existingCpmkOptions->isEmpty())
                            <div class="form-text text-muted">
                                Belum ada CPMK dari mata kuliah lain yang cocok dengan CPL mata kuliah ini. Silakan pilih mode "Buat CPMK Baru".
                            </div>
                        @endif
                    </div>

                    @if ($selectedExistingCpmk !== '')
                        <div class="mb-4 p-3 bg-light rounded border">
                            <div class="mb-2">
                                <span class="text-muted small d-block">CPL Terkait (Terkunci)</span>
                                <span class="fw-semibold">{{ $kode_cpl }}</span>
                            </div>
                            <div>
                                <span class="text-muted small d-block">Rumusan CPMK (Terkunci)</span>
                                <p class="mb-0 text-dark">{{ $deskripsi_cpmk }}</p>
                            </div>
                        </div>
                    @endif
                @else
                    {{-- Dropdown Pilih CPL Terkait (KF-CPMK-04) --}}
                    <div class="mb-4">
                        <label for="kode_cpl" class="form-label fw-semibold">
                            Pilih CPL Terkait <span class="text-danger">*</span>
                        </label>
                        <select id="kode_cpl"
                                wire:model="kode_cpl"
                                class="form-select @error('kode_cpl') is-invalid @enderror"
                                @if (! $hasCpl) disabled @endif>
                            <option value="">-- Pilih salah satu CPL yang dibebankan pada MK ini --</option>
                            @foreach ($cplOptions as $cpl)
                                <option value="{{ $cpl->kode_cpl }}">
                                    {{ $cpl->kode_cpl }} - {{ $cpl->deskripsi_cpl }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Textarea Rumusan CPMK --}}
                    <div class="mb-4">
                        <label for="deskripsi_cpmk" class="form-label fw-semibold">
                            Rumusan CPMK <span class="text-danger">*</span>
                        </label>
                        <textarea id="deskripsi_cpmk"
                                  wire:model="deskripsi_cpmk"
                                  rows="4"
                                  class="form-control @error('deskripsi_cpmk') is-invalid @enderror"
                                  placeholder="Tuliskan rumusan capaian mata kuliah secara jelas menggunakan kata kerja operasional Taksonomi Bloom (C3-C6)..."
                                  @if (! $hasCpl) disabled @endif></textarea>
                    </div>
                @endif

                {{-- Bagian Asesmen (KF-CPMK-18) --}}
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
                        <div class="row g-2 align-items-center mb-2">
                            <div class="{{ count($asesmens) > 1 ? 'col-12 col-md-6' : 'col-12 col-md-7' }}">
                                <select wire:model.live="asesmens.{{ $index }}.teknik_penilaian"
                                        class="form-select form-select-sm"
                                        @if (! $hasCpl) disabled @endif>
                                    <option value="">-- Pilih Teknik Penilaian --</option>
                                    <option value="tugas">Tugas</option>
                                    <option value="quiz">Quiz</option>
                                    <option value="uts">UTS</option>
                                    <option value="uas">UAS</option>
                                </select>
                            </div>
                            <div class="{{ count($asesmens) > 1 ? 'col-12 col-md-4' : 'col-12 col-md-5' }}">
                                <div class="input-group input-group-sm">
                                    <input type="number"
                                           step="1"
                                           min="1"
                                           max="100"
                                           onkeydown="if(event.key==='-'||event.key==='+'||event.key==='e'||event.key==='E'||event.key==='.')event.preventDefault();"
                                           wire:model.live="asesmens.{{ $index }}.bobot_persentase"
                                           class="form-control"
                                           placeholder="Bobot persentase"
                                           @if (! $hasCpl) disabled @endif>
                                    <span class="input-group-text">%</span>
                                </div>
                            </div>
                            @if (count($asesmens) > 1)
                                <div class="col-12 col-md-2 text-end">
                                    <button type="button"
                                            wire:click="removeAsesmenRow({{ $index }})"
                                            class="btn btn-sm btn-outline-danger w-100"
                                            title="Hapus baris asesmen">
                                        Hapus
                                    </button>
                                </div>
                            @endif
                        </div>
                    @endforeach

                    @if (count($asesmens) < 4)
                        <div class="mt-3">
                            <button type="button"
                                    wire:click="addAsesmenRow"
                                    class="btn btn-sm btn-outline-primary"
                                    @if (! $hasCpl) disabled @endif>
                                Tambah Asesmen
                            </button>
                        </div>
                    @endif
                </div>

                {{-- Tombol Aksi --}}
                <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                    <a href="{{ route('cpmk.index', ['mk' => $kode_mk]) }}" class="btn btn-secondary px-4">Batal</a>
                    <button type="submit"
                            class="btn btn-primary px-4"
                            @if (! $hasCpl) disabled @endif>
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
