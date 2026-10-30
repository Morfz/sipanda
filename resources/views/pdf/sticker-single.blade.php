<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Stiker QR SPION - {{ $phone->employee->nip }}</title>
    <style>
        @page {
            margin: 3mm;
            size: 75mm 45mm landscape;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            margin: 0;
            padding: 0;
            color: #0f172a;
            font-size: 8px;
            background: #ffffff;
        }
        .sticker-card {
            border: 1.5px solid #000000;
            border-radius: 4px;
            padding: 3mm;
            height: 38mm;
            box-sizing: border-box;
            background: #ffffff;
        }
        .header-title {
            text-align: center;
            border-bottom: 1px solid #000000;
            padding-bottom: 2px;
            margin-bottom: 3px;
        }
        .header-title h1 {
            font-size: 9px;
            font-weight: bold;
            margin: 0;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .header-title p {
            font-size: 6.5px;
            margin: 0;
            color: #334155;
            font-weight: bold;
        }
        .content-table {
            width: 100%;
            border-collapse: collapse;
        }
        .qr-col {
            width: 32mm;
            vertical-align: top;
            text-align: center;
        }
        .qr-img {
            width: 28mm;
            height: 28mm;
            display: block;
            margin: 0 auto;
        }
        .token-text {
            font-family: 'Courier New', Courier, monospace;
            font-size: 6.5px;
            font-weight: bold;
            letter-spacing: -0.2px;
            margin-top: 1px;
            word-break: break-all;
        }
        .info-col {
            vertical-align: top;
            padding-left: 2mm;
        }
        .info-group {
            margin-bottom: 2px;
        }
        .info-label {
            font-size: 6px;
            color: #64748b;
            text-transform: uppercase;
            font-weight: bold;
            display: block;
        }
        .info-value {
            font-size: 7.5px;
            font-weight: bold;
            color: #000000;
            line-height: 1.1;
        }
        .info-nip {
            font-family: 'Courier New', Courier, monospace;
            font-size: 7px;
            font-weight: bold;
        }
        .footer-note {
            font-size: 5.5px;
            color: #475569;
            text-align: right;
            border-top: 0.5px dashed #cbd5e1;
            padding-top: 1px;
            margin-top: 2px;
        }
    </style>
</head>
<body>
    <div class="sticker-card">
        <div class="header-title">
            <h1>SPION &bull; TANDA IZIN BAWA HP</h1>
            <p>LAPAS NARKOTIKA KELAS IIA CIREBON</p>
        </div>

        <table class="content-table">
            <tr>
                <td class="qr-col">
                    <img src="{{ $qrDataUri }}" class="qr-img" alt="QR Code">
                    <div class="token-text">{{ $phone->qr_token }}</div>
                </td>
                <td class="info-col">
                    <div class="info-group">
                        <span class="info-label">Nama Pegawai:</span>
                        <span class="info-value">{{ Str::limit($phone->employee->full_name, 26) }}</span>
                    </div>

                    <div class="info-group">
                        <span class="info-label">NIP:</span>
                        <span class="info-nip">{{ $phone->employee->nip }}</span>
                    </div>

                    <div class="info-group">
                        <span class="info-label">Unit Kerja:</span>
                        <span class="info-value">{{ $phone->employee->unit }}</span>
                    </div>

                    <div class="info-group">
                        <span class="info-label">Perangkat Handphone:</span>
                        <span class="info-value">{{ $phone->device_name }}</span>
                    </div>

                    <div class="footer-note">
                        Wajib dipindai di Pos P2U saat keluar/masuk
                    </div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
