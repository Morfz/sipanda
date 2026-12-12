<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $type_name }} — {{ $period_label }}</title>
    <style>
        @page {
            margin: 1.2cm 1.5cm 1.8cm 1.5cm;
            size: a4 landscape;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
            color: #1e293b;
            line-height: 1.3;
        }
        .header-kop {
            border-bottom: 3px double #0f172a;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            border: none;
            margin: 0;
            padding: 0;
        }
        .kop-table td {
            border: none;
            padding: 0;
            vertical-align: middle;
        }
        .kop-logo-td {
            width: 80px;
            text-align: left;
        }
        .kop-spacer-td {
            width: 80px;
        }
        .kop-logo {
            width: 70px;
            height: 70px;
            display: block;
        }
        .kop-text-td {
            text-align: center;
        }
        .kop-text-td h2 {
            font-size: 11pt;
            font-weight: bold;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .kop-text-td h3 {
            font-size: 10pt;
            font-weight: bold;
            margin: 2px 0;
            text-transform: uppercase;
        }
        .kop-text-td h1 {
            font-size: 12pt;
            font-weight: 800;
            margin: 2px 0;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #0f172a;
        }
        .kop-text-td p {
            font-size: 8pt;
            margin: 1px 0;
            color: #334155;
        }
        .doc-title {
            text-align: center;
            margin-bottom: 12px;
        }
        .doc-title h2 {
            font-size: 11pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 0;
            letter-spacing: 0.5px;
            text-decoration: underline;
        }
        .doc-title p {
            font-size: 8.5pt;
            margin-top: 2px;
            color: #475569;
        }
        .summary-box {
            width: 100%;
            margin-bottom: 12px;
            border-collapse: collapse;
        }
        .summary-box td {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            padding: 5px 8px;
            text-align: center;
            font-size: 8pt;
        }
        .summary-box .val {
            font-size: 11pt;
            font-weight: bold;
            color: #0f172a;
        }
        .summary-box .lbl {
            font-size: 7.5pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #64748b;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        table.data-table th {
            background-color: #0f172a;
            color: #ffffff;
            font-size: 8pt;
            font-weight: bold;
            text-transform: uppercase;
            padding: 5px 6px;
            border: 1px solid #0f172a;
            text-align: center;
        }
        table.data-table td {
            padding: 4px 6px;
            border: 1px solid #cbd5e1;
            font-size: 8pt;
            vertical-align: middle;
        }
        table.data-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .badge {
            display: inline-block;
            padding: 2px 5px;
            border-radius: 3px;
            font-size: 7.5pt;
            font-weight: bold;
        }
        .badge-in { background-color: #dcfce7; color: #166534; }
        .badge-out { background-color: #e0e7ff; color: #3730a3; }
        .badge-ok { background-color: #f0fdf4; color: #15803d; }
        .badge-flag { background-color: #ffe4e6; color: #9f1239; font-weight: bold; }
        .signature-table {
            width: 100%;
            margin-top: 15px;
            border-collapse: collapse;
            page-break-inside: avoid;
        }
        .signature-table td {
            width: 50%;
            vertical-align: top;
            text-align: center;
            font-size: 8.5pt;
            padding: 0 20px;
        }
        .signature-space {
            height: 55px;
        }
        .signatory-name {
            font-weight: bold;
            text-decoration: underline;
            font-size: 9pt;
        }
        .footer-note {
            position: fixed;
            bottom: -32px;
            left: 0;
            right: 0;
            font-size: 7.5pt;
            color: #64748b;
            border-top: 1px solid #cbd5e1;
            padding-top: 4px;
            text-align: right;
        }
    </style>
</head>
<body>
@php
    $logoSrc = $logo_base64 ?? null;
    if (!$logoSrc) {
        $logoPath = public_path('images/logo-kemenimipas.png');
        if (file_exists($logoPath)) {
            $logoSrc = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
        }
    }
@endphp

    <!-- CATATAN KAKI DI PALING BAWAH KERTAS (FIXED FOOTER) -->
    <div class="footer-note">
        Dokumen ini diterbitkan secara otomatis oleh SIPANDA &bull; Dicetak: {{ $printed_at }} &bull; Oleh: {{ $printed_by }}
    </div>

    <!-- KOP SURAT RESMI -->
    <div class="header-kop">
        <table class="kop-table">
            <tr>
                <td class="kop-logo-td">
                    @if ($logoSrc)
                        <img src="{{ $logoSrc }}" class="kop-logo" alt="Logo Kemenimipas">
                    @endif
                </td>
                <td class="kop-text-td">
                    <h2>{{ strtoupper($institution['ministry'] ?? 'KEMENTERIAN IMIGRASI DAN PEMASYARAKATAN REPUBLIK INDONESIA') }}</h2>
                    <h3>{{ strtoupper($institution['regional_office'] ?? 'KANTOR WILAYAH KALIMANTAN SELATAN') }}</h3>
                    <h1>{{ strtoupper($institution['name']) }}</h1>
                    <p>{{ $institution['address'] }}</p>
                    <p>
                        @if(!empty($institution['phone']))
                            <span>Telepon: {{ $institution['phone'] }}</span>
                        @endif
                        @if(!empty($institution['email']))
                            <span> &bull; Email: {{ $institution['email'] }}</span>
                        @endif
                        @if(!empty($institution['website']))
                            <span> &bull; Laman: {{ $institution['website'] }}</span>
                        @endif
                    </p>
                </td>
                <td class="kop-spacer-td">
                    <!-- Penyeimbang ruang kiri-kanan agar teks kop tetap presisi di tengah -->
                </td>
            </tr>
        </table>
    </div>

    <!-- JUDUL NASKAH DINAS -->
    <div class="doc-title">
        <h2>LAPORAN PENGAWASAN KELUAR-MASUK HANDPHONE PEGAWAI (SIPANDA)</h2>
        <p>
            <strong>{{ strtoupper($type_name) }}</strong> &bull; 
            Periode: <strong>{{ $period_label }}</strong> &bull; 
            Pos Pemeriksaan: <strong>{{ $institution['post_name'] }}</strong>
            @if ($filter_employee)
                &bull; Pegawai: <strong>{{ $filter_employee->name }} ({{ $filter_employee->nip }})</strong>
            @endif
            @if ($filter_unit)
                &bull; Unit Kerja: <strong>{{ $filter_unit }}</strong>
            @endif
        </p>
    </div>

    <!-- RINGKASAN EKSEKUTIF -->
    <table class="summary-box">
        <tr>
            <td>
                <div class="val">{{ $stats['total_scans'] }}</div>
                <div class="lbl">Total Pemindaian</div>
            </td>
            <td>
                <div class="val" style="color: #166534;">{{ $stats['total_in'] }}</div>
                <div class="lbl">Total Masuk (IN)</div>
            </td>
            <td>
                <div class="val" style="color: #3730a3;">{{ $stats['total_out'] }}</div>
                <div class="lbl">Total Keluar (OUT)</div>
            </td>
            <td>
                <div class="val" style="color: #9f1239;">{{ $stats['total_anomalies'] }}</div>
                <div class="lbl">Total Anomali</div>
            </td>
            <td>
                <div class="val">{{ $stats['unique_phones'] }}</div>
                <div class="lbl">HP Unik Terpantau</div>
            </td>
            @if ($stats['validation_status'])
            <td>
                <div class="val" style="color: #6b21a8; font-size: 9pt;">{{ $stats['validation_status'] }}</div>
                <div class="lbl">Validasi Kasubsi Keamanan</div>
            </td>
            @endif
        </tr>
    </table>

    <!-- TABEL DATA LOG TRANSAKSI -->
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 25px;">No</th>
                <th style="width: 105px;">Waktu ({{ \App\Models\Setting::timezoneAbbr() }})</th>
                <th>Nama Pegawai</th>
                <th style="width: 110px;">NIP</th>
                <th style="width: 80px;">Unit</th>
                <th>Merek & Model HP</th>
                <th style="width: 60px;">Arah</th>
                <th style="width: 65px;">Fisik</th>
                <th>Catatan / Anomali</th>
                <th style="width: 95px;">Petugas P2U</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($logs as $index => $log)
                <tr>
                    <td style="text-align: center;">{{ $index + 1 }}</td>
                    <td style="text-align: center; font-family: monospace;">
                        {{ $log->scanned_at ? $log->scanned_at->format('d/m/Y H:i:s') : '-' }}
                    </td>
                    <td><strong>{{ $log->phone?->employee?->name ?? 'Tidak Terdaftar' }}</strong></td>
                    <td style="text-align: center; font-family: monospace;">{{ $log->phone?->employee?->nip ?? '-' }}</td>
                    <td style="text-align: center;">{{ $log->phone?->employee?->unit ?? '-' }}</td>
                    <td>{{ $log->phone?->brand_model ?? '-' }}</td>
                    <td style="text-align: center;">
                        @if ($log->direction?->value === 'IN')
                            <span class="badge badge-in">MASUK</span>
                        @elseif ($log->direction?->value === 'OUT')
                            <span class="badge badge-out">KELUAR</span>
                        @else
                            <span style="color: #94a3b8;">-</span>
                        @endif
                    </td>
                    <td style="text-align: center;">
                        @if ($log->inspection_result?->value === 'FLAGGED')
                            <span class="badge badge-flag">FLAG</span>
                        @else
                            <span class="badge badge-ok">OK</span>
                        @endif
                    </td>
                    <td>
                        @if ($log->anomaly_type)
                            <strong style="color: #9f1239;">{{ $log->anomaly_type->label() }}</strong>
                            @if ($log->notes)
                                <br><span style="font-size: 7.5pt; color: #475569;">{{ $log->notes }}</span>
                            @endif
                        @elseif ($log->notes)
                            <span style="font-size: 7.5pt; color: #475569;">{{ $log->notes }}</span>
                        @else
                            <span style="color: #94a3b8;">-</span>
                        @endif
                    </td>
                    <td style="text-align: center;">{{ $log->scanner?->display_name ?? 'Petugas P2U' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" style="text-align: center; padding: 15px; color: #64748b;">
                        Tidak terdapat catatan riwayat pemindaian pada periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if (! empty($is_truncated))
        <p style="font-size: 8pt; color: #64748b; margin-top: 6px; margin-bottom: 10px;">
            * Catatan: Dokumen PDF ini menampilkan {{ count($logs) }} baris pertama dari total {{ $stats['total_scans'] ?? count($logs) }} data. Gunakan ekspor Excel untuk melihat seluruh baris secara penuh.
        </p>
    @endif

    <!-- BLOK TANDA TANGAN RESMI -->
    <table class="signature-table">
        <tr>
            <td>
                Mengetahui / Memeriksa,<br>
                <strong>{{ $institution['kakplp_title'] ?? 'Kasubsi Keamanan' }}</strong>
                <div class="signature-space"></div>
                <div class="signatory-name">{{ $institution['kakplp_name'] }}</div>
                <div>NIP. {{ $institution['kakplp_nip'] }}</div>
            </td>
            <td>
                {{ $institution['city'] ?? 'Banjarmasin' }}, {{ now()->translatedFormat('d F Y') }}<br>
                Mengesahkan,<br>
                <strong>{{ $institution['kalapas_title'] ?? 'Kepala Lembaga Pemasyarakatan' }}</strong>
                <div class="signature-space"></div>
                <div class="signatory-name">{{ $institution['kalapas_name'] }}</div>
                <div>NIP. {{ $institution['kalapas_nip'] }}</div>
            </td>
        </tr>
    </table>

</body>
</html>
