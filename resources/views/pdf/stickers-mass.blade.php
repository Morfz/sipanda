<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Cetak Massal Stiker QR SIPANDA - {{ \App\Models\Setting::institutionShortName() }}</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 8mm 6mm;
        }
        * {
            box-sizing: border-box;
            -webkit-box-sizing: border-box;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            margin: 0;
            padding: 0;
            color: #0f172a;
            font-size: 7.5px;
            background: #ffffff;
        }
        .page-container {
            width: 100%;
        }
        .sticker-cell {
            float: left;
            width: 32%;
            margin-right: 2%;
            margin-bottom: 5mm;
            box-sizing: border-box;
            page-break-inside: avoid;
        }
        .sticker-cell:nth-child(3n) {
            margin-right: 0;
        }
        .clear {
            clear: both;
        }
        .card-cut-guide {
            border: 0.8px dashed #cbd5e1;
            padding: 1mm;
            border-radius: 4px;
            background: #ffffff;
        }
        .card {
            border: 1.2px solid #1e3a8a;
            border-radius: 3px;
            overflow: hidden;
            background: #ffffff;
            height: 46mm;
            max-height: 46mm;
        }
        /* Header Dinas Resmi */
        .card-header {
            background-color: #1e3a8a;
            color: #ffffff;
            padding: 1.2mm 1.5mm;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            vertical-align: middle;
            padding: 0;
        }
        .title-main {
            font-size: 6.5pt;
            font-weight: bold;
            letter-spacing: 0.2px;
            text-transform: uppercase;
            line-height: 1;
            color: #ffffff;
        }
        .title-sub {
            font-size: 4.5pt;
            color: #bfdbfe;
            margin-top: 1px;
            letter-spacing: 0.1px;
            line-height: 1;
        }
        .badge-resmi {
            background-color: #10b981;
            color: #ffffff;
            font-size: 4pt;
            font-weight: bold;
            padding: 1px 2.5px;
            border-radius: 2px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            display: inline-block;
        }
        /* Konten */
        .card-body {
            padding: 1.5mm 1.5mm;
            height: 33mm;
        }
        .body-table {
            width: 100%;
            border-collapse: collapse;
        }
        .body-table td {
            vertical-align: top;
            padding: 0;
        }
        .qr-col {
            width: 22mm;
            text-align: center;
        }
        .qr-frame {
            background: #ffffff;
            border: 0.8px solid #cbd5e1;
            border-radius: 2px;
            padding: 0.8mm;
            display: inline-block;
        }
        .qr-img {
            width: 19mm;
            height: 19mm;
            display: block;
        }
        .token-badge {
            font-family: 'Courier New', Courier, monospace;
            font-size: 4.5pt;
            font-weight: bold;
            color: #1e293b;
            background: #f1f5f9;
            border: 0.5px solid #cbd5e1;
            border-radius: 2px;
            padding: 1px;
            margin-top: 1mm;
            display: block;
            text-align: center;
            letter-spacing: -0.2px;
            word-break: break-all;
        }
        .info-col {
            padding-left: 1.5mm;
        }
        .info-row {
            margin-bottom: 1.2mm;
            line-height: 1.05;
        }
        .label {
            font-size: 4.5pt;
            color: #64748b;
            text-transform: uppercase;
            font-weight: bold;
            letter-spacing: 0.2px;
            display: block;
            margin-bottom: 0.5px;
        }
        .val-name {
            font-size: 6.2pt;
            font-weight: bold;
            color: #0f172a;
            display: block;
            line-height: 1.1;
            max-height: 5.5mm;
            overflow: hidden;
        }
        .val-nip {
            font-family: 'Courier New', Courier, monospace;
            font-size: 5.5pt;
            font-weight: bold;
            color: #1e3a8a;
            display: block;
        }
        .val-text {
            font-size: 5.5pt;
            font-weight: bold;
            color: #334155;
            display: block;
            line-height: 1.1;
            max-height: 4mm;
            overflow: hidden;
        }
        /* Footer Strip */
        .card-footer {
            background-color: #f8fafc;
            border-top: 0.8px solid #e2e8f0;
            padding: 0.8mm 1.5mm;
            text-align: center;
            font-size: 4.2pt;
            font-weight: bold;
            color: #334155;
            letter-spacing: 0.3px;
            line-height: 1;
        }
        .page-break {
            page-break-after: always;
        }
    </style>
</head>
<body>
    <div class="page-container">
        @foreach ($stickers as $item)
            <div class="sticker-cell">
                <div class="card-cut-guide">
                    <div class="card">
                        <!-- Header Dinas -->
                        <div class="card-header">
                            <table class="header-table">
                                <tr>
                                    <td>
                                        <div class="title-main">SIPANDA &bull; TANDA IZIN BAWA HP</div>
                                        <div class="title-sub">{{ strtoupper(\App\Models\Setting::institutionName()) }}</div>
                                    </td>
                                    <td style="text-align: right; width: 12mm;">
                                        <span class="badge-resmi">RESMI</span>
                                    </td>
                                </tr>
                            </table>
                        </div>

                        <!-- Body: QR & Info -->
                        <div class="card-body">
                            <table class="body-table">
                                <tr>
                                    <td class="qr-col">
                                        <div class="qr-frame">
                                            <img src="{{ $item['qrDataUri'] }}" class="qr-img" alt="QR Code">
                                        </div>
                                        <div class="token-badge">{{ $item['phone']->qr_token }}</div>
                                    </td>
                                    <td class="info-col">
                                        <div class="info-row">
                                            <span class="label">Nama Pegawai:</span>
                                            <span class="val-name">{{ $item['phone']->employee->full_name }}</span>
                                        </div>
                                        <div class="info-row">
                                            <span class="label">NIP:</span>
                                            <span class="val-nip">{{ $item['phone']->employee->nip }}</span>
                                        </div>
                                        <div class="info-row">
                                            <span class="label">Unit Kerja:</span>
                                            <span class="val-text">{{ $item['phone']->employee->unit }}</span>
                                        </div>
                                        <div class="info-row" style="margin-bottom: 0;">
                                            <span class="label">Handphone:</span>
                                            <span class="val-text">{{ $item['phone']->device_name }}</span>
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </div>

                        <!-- Footer Strip -->
                        <div class="card-footer">
                            &bull; WAJIB DIPINDAI DI POS P2U SAAT KELUAR &amp; MASUK &bull;
                        </div>
                    </div>
                </div>
            </div>

            @if ($loop->iteration % 3 == 0)
                <div class="clear"></div>
            @endif

            @if ($loop->iteration % 15 == 0 && !$loop->last)
                <div class="page-break"></div>
            @endif
        @endforeach
        <div class="clear"></div>
    </div>
</body>
</html>
