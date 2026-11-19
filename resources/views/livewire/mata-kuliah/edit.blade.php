<div>
    <div class="mb-3">
        <a href="{{ route('matakuliah.index') }}" class="text-decoration-none d-inline-flex align-items-center gap-1 text-muted small">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Daftar Mata Kuliah</span>
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white border-bottom py-3">
            <h5 class="card-title fw-bold mb-0">Formulir Perubahan Mata Kuliah</h5>
        </div>
        <div class="card-body p-4">
            {{-- Alert Pesan Validasi Error (KF-MK-06, KF-MK-08) --}}
            @if ($errors->any())
                <div class="alert alert-danger d-flex align-items-center gap-2 mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
                    <div>{{ $errors->first() }}</div>
                </div>
            @endif

            <form wire:submit="save" novalidate>
                {{-- Field 1: Kode Mata Kuliah (Read-only, KF-MK-05) --}}
                <div class="mb-3">
                    <label class="form-label fw-semibold">Kode Mata Kuliah</label>
                    <div class="d-flex align-items-center justify-content-between p-3 bg-light rounded border flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge text-bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 fw-bold fs-6">
                                {{ $kode_mk }}
                            </span>
                            <span class="text-muted small">
                                <i class="bi bi-lock-fill me-1"></i>
                                Terkunci (Kode MK permanen sistem)
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Field 2: Nama Mata Kuliah --}}
                <div class="mb-3">
                    <label for="nama_mk" class="form-label fw-semibold">
                        Nama Mata Kuliah <span class="text-danger">*</span>
                    </label>
                    <input type="text"
                           id="nama_mk"
                           wire:model="nama_mk"
                           class="form-control @error('nama_mk') is-invalid @enderror"
                           placeholder="Masukkan nama lengkap mata kuliah"
                           maxlength="100"
                           required>
                    @error('nama_mk')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Field 3: SKS --}}
                <div class="mb-3">
                    <label for="sks" class="form-label fw-semibold">
                        SKS <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <input type="number"
                               id="sks"
                               wire:model="sks"
                               min="1"
                               max="6"
                               class="form-control @error('sks') is-invalid @enderror"
                               placeholder="Masukkan bobot SKS (1 - 6)"
                               required>
                        <span class="input-group-text bg-light">SKS</span>
                        @error('sks')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                {{-- Field 4: CPL Terkait (Multi-select, KF-MK-17) --}}
                <div class="mb-3">
                    <label class="form-label fw-semibold">
                        CPL Terkait
                    </label>
                    <div class="card p-3 bg-light border mb-1" style="max-height: 220px; overflow-y: auto;">
                        @forelse ($cpls as $cpl)
                            <div class="form-check mb-2">
                                <input class="form-check-input"
                                       type="checkbox"
                                       value="{{ $cpl->kode_cpl }}"
                                       wire:model="selected_cpl"
                                       id="cpl_{{ $cpl->kode_cpl }}">
                                <label class="form-check-label small" for="cpl_{{ $cpl->kode_cpl }}">
                                    <span class="badge text-bg-primary-subtle text-primary border border-primary-subtle me-1">
                                        {{ $cpl->kode_cpl }}
                                    </span>
                                    <span>{{ $cpl->deskripsi_cpl }}</span>
                                </label>
                            </div>
                        @empty
                            <span class="text-muted small">Belum ada master CPL yang terdaftar.</span>
                        @endforelse
                    </div>
                    @error('selected_cpl')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                    <div class="form-text text-muted">
                        Pilih satu atau lebih CPL yang dibebankan pada mata kuliah ini (opsional).
                    </div>
                </div>

                {{-- Field 5: Pilih Dosen Koordinator (KF-MK-18) --}}
                <div class="mb-4">
                    <label for="id_dosen_kordinator" class="form-label fw-semibold">
                        Pilih Dosen Koordinator <span class="text-danger">*</span>
                    </label>
                    <select id="id_dosen_kordinator"
                            wire:model="id_dosen_kordinator"
                            class="form-select @error('id_dosen_kordinator') is-invalid @enderror"
                            required>
                        <option value="">-- Pilih Dosen Koordinator --</option>
                        @foreach ($dosens as $dosen)
                            <option value="{{ $dosen->id_dosen }}">
                                {{ $dosen->nama_dosen }} - NIP. {{ $dosen->nip }}{{ $dosen->pengguna && ! $dosen->pengguna->is_active ? ' (Nonaktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_dosen_kordinator')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                    <a href="{{ route('matakuliah.index') }}" class="btn btn-secondary px-4">Batal</a>
                    <button type="submit" class="btn btn-primary px-4">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
