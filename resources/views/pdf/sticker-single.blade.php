<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Stiker QR SIPANDA - {{ $phone->employee->nip }}</title>
    <style>
        @page {
            size: 64mm 38mm landscape;
            margin: 0;
        }
        * {
            box-sizing: border-box;
            -webkit-box-sizing: border-box;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            margin: 0;
            padding: 0;
            background: #ffffff;
            color: #0f172a;
        }
        .card {
            width: 100%;
            border: 1px solid #1e3a8a;
            background: #ffffff;
            overflow: hidden;
        }
        .card-header {
            background-color: #1e3a8a;
            color: #ffffff;
            padding: 1.5px 4px;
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
            font-size: 5.5pt;
            font-weight: bold;
            letter-spacing: 0.2px;
            text-transform: uppercase;
            line-height: 1;
            color: #ffffff;
        }
        .instansi-sub {
            font-size: 3.8pt;
            color: #bfdbfe;
            margin-top: 1px;
            letter-spacing: 0.1px;
            line-height: 1;
        }
        .badge-approved {
            background-color: #10b981;
            color: #ffffff;
            font-size: 3.5pt;
            font-weight: bold;
            padding: 1px 2px;
            border-radius: 2px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            display: inline-block;
            line-height: 1;
        }
        .card-body {
            padding: 2px 4px;
        }
        .body-table {
            width: 100%;
            border-collapse: collapse;
        }
        .body-table td {
            vertical-align: top;
            padding: 0;
        }
        .qr-box {
            width: 18mm;
            text-align: center;
        }
        .qr-frame {
            background: #ffffff;
            border: 0.5px solid #cbd5e1;
            border-radius: 2px;
            padding: 0.5mm;
            display: inline-block;
        }
        .qr-img {
            width: 15mm;
            height: 15mm;
            display: block;
        }
        .token-badge {
            font-family: "Courier New", Courier, monospace;
            font-size: 3.8pt;
            font-weight: bold;
            color: #1e293b;
            background: #f1f5f9;
            border: 0.5px solid #cbd5e1;
            border-radius: 2px;
            padding: 0.5px 1px;
            margin-top: 0.5mm;
            display: block;
            text-align: center;
            letter-spacing: -0.2px;
            word-break: break-all;
        }
        .info-box {
            padding-left: 2mm;
        }
        .info-row {
            margin-bottom: 0.5mm;
            line-height: 1;
        }
        .label {
            font-size: 3.5pt;
            color: #64748b;
            text-transform: uppercase;
            font-weight: bold;
            letter-spacing: 0.1px;
            display: block;
        }
        .val-nama {
            font-size: 5.5pt;
            font-weight: bold;
            color: #0f172a;
            display: block;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 40mm;
        }
        .val-nip {
            font-family: "Courier New", Courier, monospace;
            font-size: 4.8pt;
            font-weight: bold;
            color: #1e3a8a;
            display: block;
        }
        .val-text {
            font-size: 4.8pt;
            font-weight: bold;
            color: #334155;
            display: block;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 40mm;
        }
        .card-footer {
            background-color: #f8fafc;
            border-top: 0.5px solid #e2e8f0;
            padding: 1px 2px;
            text-align: center;
            font-size: 3.8pt;
            font-weight: bold;
            color: #334155;
            letter-spacing: 0.2px;
            line-height: 1;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="card-header">
            <table class="header-table">
                <tr>
                    <td>
                        <div class="instansi-title">SIPANDA &bull; TANDA IZIN BAWA HP</div>
                        <div class="instansi-sub">{{ strtoupper(\App\Models\Setting::institutionName()) }}</div>
                    </td>
                    <td style="text-align: right; width: 10mm;">
                        <span class="badge-approved">RESMI</span>
                    </td>
                </tr>
            </table>
        </div>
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
        <div class="card-footer">
            &bull; WAJIB DIPINDAI DI POS P2U SAAT KELUAR &amp; MASUK &bull;
        </div>
    </div>
</body>
</html>
