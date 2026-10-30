<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Cetak Massal Stiker QR SPION - Lapas Cirebon</title>
    <style>
        @page {
            margin: 8mm 6mm;
            size: a4 portrait;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            margin: 0;
            padding: 0;
            color: #0f172a;
            font-size: 7.5px;
            background: #ffffff;
        }
        .grid-container {
            width: 100%;
        }
        .sticker-wrapper {
            float: left;
            width: 32%;
            margin-right: 1.33%;
            margin-bottom: 4mm;
            box-sizing: border-box;
        }
        .sticker-wrapper:nth-child(3n) {
            margin-right: 0;
        }
        .clear {
            clear: both;
        }
        .sticker-box {
            border: 1px dashed #000000;
            border-radius: 4px;
            padding: 2.5mm;
            height: 38mm;
            box-sizing: border-box;
            background: #ffffff;
            position: relative;
        }
        .header-title {
            text-align: center;
            border-bottom: 0.8px solid #000000;
            padding-bottom: 1.5px;
            margin-bottom: 2.5px;
        }
        .header-title h1 {
            font-size: 8px;
            font-weight: bold;
            margin: 0;
            text-transform: uppercase;
        }
        .header-title p {
            font-size: 6px;
            margin: 0;
            color: #334155;
            font-weight: bold;
        }
        .content-table {
            width: 100%;
            border-collapse: collapse;
        }
        .qr-col {
            width: 24mm;
            vertical-align: top;
            text-align: center;
        }
        .qr-img {
            width: 21mm;
            height: 21mm;
            display: block;
            margin: 0 auto;
        }
        .token-text {
            font-family: 'Courier New', Courier, monospace;
            font-size: 5.5px;
            font-weight: bold;
            letter-spacing: -0.2px;
            margin-top: 1px;
            word-break: break-all;
        }
        .info-col {
            vertical-align: top;
            padding-left: 1.5mm;
        }
        .info-group {
            margin-bottom: 1.5px;
        }
        .info-label {
            font-size: 5.5px;
            color: #64748b;
            text-transform: uppercase;
            font-weight: bold;
            display: block;
        }
        .info-value {
            font-size: 6.8px;
            font-weight: bold;
            color: #000000;
            line-height: 1.1;
        }
        .info-nip {
            font-family: 'Courier New', Courier, monospace;
            font-size: 6.5px;
            font-weight: bold;
        }
        .footer-note {
            font-size: 5px;
            color: #475569;
            text-align: right;
            border-top: 0.5px dotted #94a3b8;
            padding-top: 1px;
            margin-top: 2px;
        }
    </style>
</head>
<body>
    <div class="grid-container">
        @foreach ($stickers as $item)
            <div class="sticker-wrapper">
                <div class="sticker-box">
                    <div class="header-title">
                        <h1>SPION &bull; TANDA IZIN HP</h1>
                        <p>LAPAS NARKOTIKA CIREBON</p>
                    </div>

                    <table class="content-table">
                        <tr>
                            <td class="qr-col">
                                <img src="{{ $item['qrDataUri'] }}" class="qr-img" alt="QR Code">
                                <div class="token-text">{{ $item['phone']->qr_token }}</div>
                            </td>
                            <td class="info-col">
                                <div class="info-group">
                                    <span class="info-label">Pegawai:</span>
                                    <span class="info-value">{{ Str::limit($item['phone']->employee->full_name, 22) }}</span>
                                </div>

                                <div class="info-group">
                                    <span class="info-label">NIP:</span>
                                    <span class="info-nip">{{ $item['phone']->employee->nip }}</span>
                                </div>

                                <div class="info-group">
                                    <span class="info-label">Unit:</span>
                                    <span class="info-value">{{ $item['phone']->employee->unit }}</span>
                                </div>

                                <div class="info-group">
                                    <span class="info-label">HP:</span>
                                    <span class="info-value">{{ Str::limit($item['phone']->device_name, 22) }}</span>
                                </div>

                                <div class="footer-note">
                                    Scan Pos P2U
                                </div>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            @if ($loop->iteration % 3 == 0)
                <div class="clear"></div>
            @endif

            @if ($loop->iteration % 21 == 0 && !$loop->last)
                <div style="page-break-after: always;"></div>
            @endif
        @endforeach
        <div class="clear"></div>
    </div>
</body>
</html>
