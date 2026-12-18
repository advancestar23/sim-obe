<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Capaian Pembelajaran (Rapor OBE)</title>
    <style>
        @page {
            margin: 22mm 16mm 22mm 16mm;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 10px;
            color: #1e293b;
            line-height: 1.4;
        }
        h1 {
            font-size: 15px;
            margin: 0 0 8px 0;
            color: #0f172a;
        }
        h2 {
            font-size: 12px;
            margin: 16px 0 6px 0;
            padding-bottom: 3px;
            border-bottom: 1px solid #cbd5e1;
            color: #0f172a;
        }
        h3 {
            font-size: 10.5px;
            margin: 10px 0 4px 0;
            color: #1e293b;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        thead {
            display: table-header-group;
        }
        tr {
            page-break-inside: avoid;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
            vertical-align: top;
        }
        th {
            background-color: #f1f5f9;
            font-weight: bold;
            text-align: left;
            color: #0f172a;
        }
        .text-center {
            text-align: center;
        }
        .text-nowrap {
            white-space: nowrap;
        }
        .fw-bold {
            font-weight: bold;
        }
        .text-muted {
            color: #64748b;
        }
        .provisional {
            color: #b45309;
            font-weight: bold;
        }
        .identity-table td {
            border: none;
            padding: 2px 4px;
        }
        .radar-box {
            text-align: center;
            margin: 8px 0 12px 0;
            page-break-inside: avoid;
        }
        .legend {
            font-size: 9px;
            color: #475569;
            margin-top: 4px;
        }
        .mk-header {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 4px 6px;
            margin: 6px 0 4px 0;
            font-weight: bold;
        }
        .summary-row td {
            background-color: #f8fafc;
            font-weight: bold;
        }
        .notes-box {
            margin-top: 12px;
            padding: 8px 10px;
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            font-size: 9.5px;
            page-break-inside: avoid;
        }
    </style>
</head>
<body>
    {{-- 1. Identitas (KF-RPR-22) --}}
    <h1>Laporan Capaian Pembelajaran (Rapor OBE)</h1>
    <table class="identity-table">
        <tr>
            <td style="width: 110px;" class="fw-bold">Nama Mahasiswa</td>
            <td style="width: 10px;">:</td>
            <td>{{ $mahasiswa->nama_mhs }}</td>
        </tr>
        <tr>
            <td class="fw-bold">NIM</td>
            <td>:</td>
            <td>{{ $mahasiswa->nim }}</td>
        </tr>
        <tr>
            <td class="fw-bold">Tanggal Cetak</td>
            <td>:</td>
            <td>{{ $tanggalCetak }}</td>
        </tr>
    </table>

    {{-- 2. Ringkasan CPL & Grafik Radar CPL (KF-RPR-22, KF-RPR-24) --}}
    <h2>Ringkasan Capaian CPL</h2>
    <table>
        <thead>
            <tr>
                <th style="width: 80px;">Kode CPL</th>
                <th>Rumusan CPL</th>
                <th style="width: 145px;" class="text-center">Capaian Gabungan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($activeCpls as $cpl)
                @php $gabungan = $gabunganRows[$cpl->kode_cpl]; @endphp
                <tr>
                    <td class="fw-bold text-nowrap">{{ $cpl->kode_cpl }}</td>
                    <td>{{ $cpl->deskripsi_cpl }}</td>
                    <td class="text-center text-nowrap">
                        @if ($gabungan['value'] === '-')
                            -
                        @else
                            {{ $gabungan['value'] }}@if ($gabungan['is_provisional'])<span class="provisional">*</span>@endif
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="radar-box">
        @if ($radarSvgDataUri)
            <img src="{{ $radarSvgDataUri }}" width="360" height="318" style="width: 360px; height: 318px;" alt="Grafik Radar Capaian CPL">
            <div class="legend">Capaian CPL (%)</div>
        @else
            <div class="text-muted" style="padding: 12px 0;">
                Grafik tampil jika minimal 3 CPL memiliki capaian
            </div>
        @endif
    </div>

    {{-- 3. Matriks Capaian MK x CPL (KF-RPR-22, KF-RPR-23) --}}
    <h2>Matriks Capaian MK &times; CPL</h2>
    <table>
        <thead>
            <tr>
                <th>Mata Kuliah</th>
                @foreach ($activeCpls as $cpl)
                    <th class="text-center text-nowrap">{{ $cpl->kode_cpl }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($matrixRows as $row)
                <tr>
                    <td class="fw-bold">{{ $row['nama_mk'] }}</td>
                    @foreach ($activeCpls as $cpl)
                        @php $cell = $row['cpls'][$cpl->kode_cpl]; @endphp
                        <td class="text-center text-nowrap">
                            @if ($cell['value'] === '-')
                                -
                            @else
                                {{ $cell['value'] }}@if ($cell['is_provisional'])<span class="provisional">*</span>@endif
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
            <tr class="summary-row">
                <td class="text-nowrap">Capaian CPL Gabungan</td>
                @foreach ($activeCpls as $cpl)
                    @php $gabungan = $gabunganRows[$cpl->kode_cpl]; @endphp
                    <td class="text-center text-nowrap">
                        @if ($gabungan['value'] === '-')
                            -
                        @else
                            {{ $gabungan['value'] }}@if ($gabungan['is_provisional'])<span class="provisional">*</span>@endif
                        @endif
                    </td>
                @endforeach
            </tr>
        </tbody>
    </table>

    {{-- 4. Rincian per CPL (KF-RPR-22) --}}
    <h2>Rincian per CPL</h2>
    @foreach ($cplDetails as $cplDetail)
        <h3>{{ $cplDetail['kode_cpl'] }} &mdash; {{ $cplDetail['deskripsi_cpl'] }}</h3>

        @foreach ($cplDetail['matakuliahs'] as $mkDetail)
            <div class="mk-header">
                {{ $mkDetail['kode_mk'] }} - {{ $mkDetail['nama_mk'] }}
                &nbsp;|&nbsp;
                Capaian CPL: {{ $mkDetail['capaian_text'] }}@if ($mkDetail['is_provisional'])<span class="provisional">*</span>@endif
            </div>

            <table>
                <thead>
                    <tr>
                        <th style="width: 115px;">Kode CPMK</th>
                        <th>Rumusan CPMK</th>
                        <th style="width: 145px;" class="text-center">Capaian</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($mkDetail['cpmks'] as $cpmk)
                        <tr>
                            <td class="fw-bold text-nowrap">
                                {{ $cpmk['kode_cpmk'] }}@if (! $cpmk['is_active']) <span class="text-muted">(tidak aktif)</span>@endif
                            </td>
                            <td>{{ $cpmk['deskripsi_cpmk'] }}</td>
                            <td class="text-center text-nowrap">
                                {{ $cpmk['capaian_text'] }}@if ($cpmk['is_provisional'])<span class="provisional">*</span>@endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endforeach
    @endforeach

    {{-- 5. Keterangan (KF-RPR-22) --}}
    <div class="notes-box">
        <div><span class="provisional">*</span> Capaian sementara: masih ada asesmen yang belum dinilai.</div>
        <div>Cara membaca format capaian: skor diperoleh / bobot asesmen yang sudah dinilai (persentase capaian%).</div>
    </div>
</body>
</html>
