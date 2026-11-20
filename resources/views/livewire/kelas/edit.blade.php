<div>
    {{-- Tautan Kembali (KF-KLS-13) --}}
    <div class="mb-2">
        <a href="{{ route('kelas.index', ['mk' => $kode_mk]) }}" class="text-secondary text-decoration-none small">
            &larr; Kembali ke Daftar Kelas
        </a>
    </div>

    {{-- Card Formulir Perubahan Data Kelas (KF-KLS-13) --}}
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h6 class="fw-bold text-dark mb-0">Formulir Perubahan Data Kelas</h6>
            <div class="ms-auto text-end d-flex flex-wrap justify-content-end align-items-center gap-2">
                <span class="badge bg-light text-dark border px-3 py-2 fw-normal">
                    Mata Kuliah Induk: {{ $matakuliah?->kode_mk }} - {{ $matakuliah?->nama_mk }}
                </span>
            </div>
        </div>

        <div class="card-body p-4">
            <form wire:submit="save">
                {{-- Nama Kelas (KF-KLS-15) --}}
                <div class="mb-3">
                    <label for="nama_kls" class="form-label fw-semibold text-dark">
                        Nama Kelas <span class="text-danger">*</span>
                    </label>
                    <input type="text"
                           id="nama_kls"
                           wire:model="nama_kls"
                           maxlength="15"
                           class="form-control @error('nama_kls') is-invalid @enderror"
                           placeholder="Contoh: Kelas A, Kelas B">
                    @error('nama_kls')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Pilih Dosen Pengampu (KF-KLS-17) --}}
                <div class="mb-3">
                    <label for="id_dosen" class="form-label fw-semibold text-dark">
                        Pilih Dosen Pengampu <span class="text-danger">*</span>
                    </label>
                    <select id="id_dosen"
                            wire:model="id_dosen"
                            class="form-select @error('id_dosen') is-invalid @enderror">
                        <option value="">-- Pilih salah satu dosen pengampu --</option>
                        @foreach ($dosenList as $dosen)
                            <option value="{{ $dosen->id_dosen }}">
                                {{ $dosen->nama_dosen }} - NIP. {{ $dosen->nip }}{{ !$dosen->pengguna?->is_active ? ' (Nonaktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_dosen')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Ruangan Perkuliahan (KF-KLS-15) --}}
                <div class="mb-3">
                    <label for="ruangan" class="form-label fw-semibold text-dark">
                        Ruangan Perkuliahan
                    </label>
                    <input type="text"
                           id="ruangan"
                           wire:model="ruangan"
                           maxlength="15"
                           class="form-control @error('ruangan') is-invalid @enderror"
                           placeholder="Contoh: Lab Kom A-201">
                    @error('ruangan')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Hari Perkuliahan (KF-KLS-15) --}}
                <div class="mb-3">
                    <label for="hari" class="form-label fw-semibold text-dark">
                        Hari Perkuliahan <span class="text-danger">*</span>
                    </label>
                    <select id="hari"
                            wire:model="hari"
                            class="form-select @error('hari') is-invalid @enderror">
                        <option value="">-- Pilih Hari --</option>
                        <option value="Senin">Senin</option>
                        <option value="Selasa">Selasa</option>
                        <option value="Rabu">Rabu</option>
                        <option value="Kamis">Kamis</option>
                        <option value="Jumat">Jumat</option>
                        <option value="Sabtu">Sabtu</option>
                    </select>
                    @error('hari')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Jam Mulai & Jam Selesai (KF-KLS-15) --}}
                <div class="row g-3 mb-4">
                    <div class="col-12 col-md-6">
                        <label for="jam_mulai" class="form-label fw-semibold text-dark">
                            Jam Mulai <span class="text-danger">*</span>
                        </label>
                        <input type="time"
                               id="jam_mulai"
                               wire:model="jam_mulai"
                               class="form-control @error('jam_mulai') is-invalid @enderror">
                        @error('jam_mulai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="jam_selesai" class="form-label fw-semibold text-dark">
                            Jam Selesai <span class="text-danger">*</span>
                        </label>
                        <input type="time"
                               id="jam_selesai"
                               wire:model="jam_selesai"
                               class="form-control @error('jam_selesai') is-invalid @enderror">
                        @error('jam_selesai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                {{-- Tombol Aksi --}}
                <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                    <a href="{{ route('kelas.index', ['mk' => $kode_mk]) }}"
                       class="btn btn-light border px-4">
                        Batal
                    </a>
                    <button type="submit" class="btn btn-primary px-4">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
