<div class="card">
    <div class="card-header">
        <table class="header-table">
            <tr>
                <td>
                    <div class="{{ $titleMainClass ?? 'instansi-title' }}">SIPANDA &bull; TANDA IZIN BAWA HP</div>
                    <div class="{{ $titleSubClass ?? 'instansi-sub' }}">{{ $institutionName }}</div>
                </td>
                <td style="text-align: right; width: {{ $badgeWidth ?? '10mm' }};">
                    <span class="{{ $badgeClass ?? 'badge-approved' }}">RESMI</span>
                </td>
            </tr>
        </table>
    </div>
    <div class="card-body">
        <table class="body-table">
            <tr>
                <td class="{{ $qrColClass ?? 'qr-box' }}">
                    <div class="qr-frame">
                        <img src="{{ $qrDataUri }}" class="qr-img" alt="QR Code">
                    </div>
                    <div class="token-badge">{{ $phone->qr_token }}</div>
                </td>
                <td class="{{ $infoColClass ?? 'info-box' }}">
                    <div class="info-row">
                        <span class="label">Nama Pegawai:</span>
                        <span class="{{ $nameClass ?? 'val-nama' }}">{{ $phone->employee->full_name }}</span>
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
                        <span class="label">{{ $deviceLabel ?? 'Perangkat Handphone:' }}</span>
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
