<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Stiker QR SPION - {{ $phone->employee->nip }}</title>
    <style>
        @page {
            size: 75mm 45mm landscape;
            margin: 0;
        }
        * {
            box-sizing: border-box;
            -webkit-box-sizing: border-box;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            margin: 0;
            padding: 2mm;
            background: #ffffff;
            color: #0f172a;
            width: 75mm;
            height: 45mm;
            overflow: hidden;
        }
        .card {
            width: 71mm;
            height: 41mm;
            max-height: 41mm;
            border: 1.5px solid #1e3a8a;
            border-radius: 4px;
            overflow: hidden;
            background: #ffffff;
            page-break-inside: avoid;
        }
        /* Header Dinas Resmi */
        .card-header {
            background-color: #1e3a8a;
            color: #ffffff;
            padding: 1.5mm 2mm;
            border-bottom: 1px solid #172554;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            vertical-align: middle;
            padding: 0;
        }
        .instansi-title {
            font-size: 7.5pt;
            font-weight: bold;
            letter-spacing: 0.3px;
            text-transform: uppercase;
            line-height: 1;
            color: #ffffff;
        }
        .instansi-sub {
            font-size: 5pt;
            color: #bfdbfe;
            margin-top: 1px;
            letter-spacing: 0.2px;
            font-weight: normal;
            line-height: 1;
        }
        .badge-approved {
            background-color: #10b981;
            color: #ffffff;
            font-size: 4.5pt;
            font-weight: bold;
            padding: 1.5px 3px;
            border-radius: 2px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            display: inline-block;
            text-align: center;
        }
        /* Konten Utama */
        .card-body {
            padding: 1.5mm 2mm;
            height: 28.5mm;
        }
        .body-table {
            width: 100%;
            border-collapse: collapse;
        }
        .body-table td {
            vertical-align: top;
            padding: 0;
        }
        /* Kolom QR Code */
        .qr-box {
            width: 24mm;
            text-align: center;
        }
        .qr-frame {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 3px;
            padding: 1mm;
            display: inline-block;
        }
        .qr-img {
            width: 21mm;
            height: 21mm;
            display: block;
        }
        .token-badge {
            font-family: 'Courier New', Courier, monospace;
            font-size: 5pt;
            font-weight: bold;
            color: #1e293b;
            background: #f1f5f9;
            border: 0.5px solid #cbd5e1;
            border-radius: 2px;
            padding: 1px 2px;
            margin-top: 1mm;
            display: block;
            text-align: center;
            letter-spacing: -0.2px;
        }
        /* Kolom Data Pegawai & HP */
        .info-box {
            padding-left: 2mm;
        }
        .info-row {
            margin-bottom: 1.2mm;
            line-height: 1;
        }
        .label {
            font-size: 4.8pt;
            color: #64748b;
            text-transform: uppercase;
            font-weight: bold;
            letter-spacing: 0.2px;
            display: block;
            margin-bottom: 0.5px;
        }
        .val-nama {
            font-size: 6.8pt;
            font-weight: bold;
            color: #0f172a;
            display: block;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 44mm;
        }
        .val-nip {
            font-family: 'Courier New', Courier, monospace;
            font-size: 6.2pt;
            font-weight: bold;
            color: #1e3a8a;
            display: block;
        }
        .val-text {
            font-size: 6.2pt;
            font-weight: bold;
            color: #334155;
            display: block;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 44mm;
        }
        /* Footer Strip Pengamanan */
        .card-footer {
            background-color: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: 1mm 2mm;
            text-align: center;
            font-size: 4.5pt;
            font-weight: bold;
            color: #334155;
            letter-spacing: 0.3px;
            line-height: 1;
        }
    </style>
</head>
<body>
    <div class="card">
        <!-- Header Dinas Kemenkumham / Lapas -->
        <div class="card-header">
            <table class="header-table">
                <tr>
                    <td>
                        <div class="instansi-title">SPION &bull; TANDA IZIN BAWA HP</div>
                        <div class="instansi-sub">LAPAS NARKOTIKA KELAS IIA CIREBON</div>
                    </td>
                    <td style="text-align: right; width: 15mm;">
                        <span class="badge-approved">RESMI</span>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Body: QR Code & Data -->
        <div class="card-body">
            <table class="body-table">
                <tr>
                    <td class="qr-box">
                        <div class="qr-frame">
                            <img src="{{ $qrDataUri }}" class="qr-img" alt="QR Code">
                        </div>
                        <div class="token-badge">{{ $phone->qr_token }}</div>
                    </td>
                    <td class="info-box">
                        <div class="info-row">
                            <span class="label">Nama Pegawai:</span>
                            <span class="val-nama">{{ $phone->employee->full_name }}</span>
                        </div>
                        <div class="info-row">
                            <span class="label">NIP:</span>
                            <span class="val-nip">{{ $phone->employee->nip }}</span>
                        </div>
                        <div class="info-row">
                            <span class="label">Unit Kerja:</span>
                            <span class="val-text">{{ $phone->employee->unit }}</span>
                        </div>
                        <div class="info-row" style="margin-bottom: 0;">
                            <span class="label">Perangkat Handphone:</span>
                            <span class="val-text">{{ $phone->device_name }}</span>
                        </div>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Footer Strip Pengamanan -->
        <div class="card-footer">
            &#9733; WAJIB DIPINDAI DI POS P2U SAAT KELUAR &amp; MASUK &#9733;
        </div>
    </div>
</body>
</html>
