/**
 * SIPANDA WhatsApp Notification Service
 * Sidecar Node.js — berkomunikasi dengan Laravel via HTTP lokal
 *
 * Cara jalankan: node server.js
 * Port default: 3721 (konfigurasi lewat env WA_PORT)
 * API key   : set env WA_API_KEY (wajib untuk produksi)
 */

'use strict';

const express = require('express');
const {
    default: makeWASocket,
    DisconnectReason,
    useMultiFileAuthState,
    fetchLatestBaileysVersion,
    isJidGroup,
} = require('@whiskeysockets/baileys');
const qrcode = require('qrcode-terminal');
const QRCodeEngine = require('qrcode-terminal/vendor/QRCode');
const QRErrorCorrectLevel = require('qrcode-terminal/vendor/QRCode/QRErrorCorrectLevel');
const pino = require('pino');
const path = require('path');
const fs = require('fs');
const crypto = require('crypto');

// Muat berkas .env lokal secara mandiri jika tersedia
(function loadLocalEnv() {
    const envPath = path.join(__dirname, '.env');
    if (!fs.existsSync(envPath)) return;
    const lines = fs.readFileSync(envPath, 'utf8').split(/\r?\n/);
    for (const raw of lines) {
        const trimmed = raw.trim();
        if (!trimmed || trimmed.startsWith('#')) continue;
        const eqIdx = trimmed.indexOf('=');
        if (eqIdx <= 0) continue;
        const key = trimmed.slice(0, eqIdx).trim();
        let val = trimmed.slice(eqIdx + 1).trim();
        if ((val.startsWith('"') && val.endsWith('"')) || (val.startsWith("'") && val.endsWith("'"))) {
            val = val.slice(1, -1);
        }
        if (process.env[key] === undefined) {
            process.env[key] = val;
        }
    }
})();

function buildQrMatrix(text) {
    const qr = new QRCodeEngine(-1, QRErrorCorrectLevel.L);
    qr.addData(text);
    qr.make();
    return qr.modules.map((row) => row.map((cell) => (cell ? '1' : '0')).join(''));
}

// ─── Konfigurasi ────────────────────────────────────────────────────────────
const PORT = parseInt(process.env.WA_PORT || '3721', 10);
const API_KEY = process.env.WA_API_KEY || '';          // kosong = tidak ada autentikasi (dev-only)
const AUTH_DIR = process.env.WA_AUTH_DIR || path.join(__dirname, 'auth_state');
const LOG_LEVEL = process.env.WA_LOG_LEVEL || 'info';

const waLogPath = path.join(__dirname, 'wa-service.log');
try {
    if (fs.existsSync(waLogPath) && fs.statSync(waLogPath).size > 5 * 1024 * 1024) {
        fs.renameSync(waLogPath, waLogPath + '.1');
    }
} catch { }
const logger = pino({ level: LOG_LEVEL }, pino.destination(waLogPath));

// ─── Status koneksi ──────────────────────────────────────────────────────────
let sock = null;
let connectionState = 'disconnected'; // 'disconnected' | 'connecting' | 'qr_pending' | 'connected'
let lastQr = null;
let reconnectTimer = null;
let isConnecting = false;
const RECONNECT_DELAY_MS = 5000;

function scheduleReconnect(delayMs = RECONNECT_DELAY_MS) {
    if (reconnectTimer) clearTimeout(reconnectTimer);
    reconnectTimer = setTimeout(() => {
        connectToWhatsApp().catch((err) => {
            logger.error({ err }, 'Gagal reconnect WhatsApp');
        });
    }, delayMs);
}

// ─── Inisialisasi Baileys ─────────────────────────────────────────────────────
async function connectToWhatsApp() {
    if (isConnecting) return;
    isConnecting = true;

    try {
        if (!fs.existsSync(AUTH_DIR)) {
            fs.mkdirSync(AUTH_DIR, { recursive: true });
        }

        const { state, saveCreds } = await useMultiFileAuthState(AUTH_DIR);
        const { version } = await fetchLatestBaileysVersion();
        logger.info({ version }, 'Baileys version');

        connectionState = 'connecting';

        const currentSock = makeWASocket({
            version,
            auth: state,
            printQRInTerminal: false,
            logger: pino({ level: 'error' }),   // suppress verbose Baileys logs
            browser: ['SIPANDA', 'Desktop', '1.0.0'],
        });
        if (sock) {
            try { sock.ev.removeAllListeners(); } catch {}
        }
        sock = currentSock;

        currentSock.ev.on('connection.update', async (update) => {
            if (currentSock !== sock) return;
            const { connection, lastDisconnect, qr } = update;

            if (qr) {
                connectionState = 'qr_pending';
                lastQr = qr;
                console.log('\n[SIPANDA-WA] Scan QR Code berikut dengan WhatsApp:');
                qrcode.generate(qr, { small: true });
                logger.info('QR code tersedia — scan dengan WhatsApp');
            }

            if (connection === 'open') {
                connectionState = 'connected';
                lastQr = null;
                logger.info('WhatsApp terhubung');
                console.log('[SIPANDA-WA] ✅ WhatsApp terhubung');
            }

            if (connection === 'close') {
                const statusCode = lastDisconnect?.error?.output?.statusCode;
                const shouldReconnect = statusCode !== DisconnectReason.loggedOut;

                connectionState = 'disconnected';
                logger.warn({ statusCode, shouldReconnect }, 'Koneksi WhatsApp terputus');
                console.warn(`[SIPANDA-WA] ⚠️ Koneksi terputus (kode ${statusCode}). Reconnect: ${shouldReconnect}`);

                if (shouldReconnect) {
                    scheduleReconnect(RECONNECT_DELAY_MS);
                } else {
                    // Logout — hapus auth state agar QR muncul lagi
                    fs.rmSync(AUTH_DIR, { recursive: true, force: true });
                    connectionState = 'disconnected';
                    console.warn('[SIPANDA-WA] ❌ Sesi dicabut (logged out). Jalankan ulang service untuk scan QR baru.');
                }
            }
        });

        currentSock.ev.on('creds.update', saveCreds);
    } catch (err) {
        connectionState = 'disconnected';
        logger.warn({ err }, 'Koneksi Baileys gagal, menjadwalkan ulang...');
        scheduleReconnect(RECONNECT_DELAY_MS);
    } finally {
        isConnecting = false;
    }
}

// ─── Helpers ──────────────────────────────────────────────────────────────────
/**
 * Normalisasi nomor/group ID ke format JID Baileys:
 *   - Grup: "1234567890-1234567890" atau "1234567890-1234567890@g.us"
 *   - Individu: "628123456789" atau "628123456789@s.whatsapp.net"
 */
function normalizeJid(target) {
    if (!target || typeof target !== 'string') return null;

    const trimmed = target.trim();
    if (!trimmed) return null;

    // Sudah ada suffix — kembalikan apa adanya
    if (trimmed.includes('@')) return trimmed;

    // Format grup Baileys (mis. 1203630123-1690000000), bukan nomor HP bertanda '-'
    if (/^\d{8,}-\d{9,}$/.test(trimmed)) return trimmed + '@g.us';

    // Nomor individu
    const digits = trimmed.replace(/\D/g, '');
    return digits ? digits + '@s.whatsapp.net' : null;
}

/** Middleware autentikasi API key (konstan terhadap timing attack, header-only) */
function authMiddleware(req, res, next) {
    if (!API_KEY) return next(); // dev mode: tanpa auth
    const rawProvided = req.headers['x-api-key'];
    const provided = typeof rawProvided === 'string' ? rawProvided : '';
    const expectedBuf = Buffer.from(API_KEY, 'utf8');
    const providedBuf = Buffer.from(provided, 'utf8');
    if (expectedBuf.length !== providedBuf.length || !crypto.timingSafeEqual(expectedBuf, providedBuf)) {
        return res.status(401).json({ success: false, error: 'API key tidak valid' });
    }
    next();
}

// ─── Express server ──────────────────────────────────────────────────────────
const app = express();
app.use(express.json({ limit: '25mb' }));

/** GET /status — cek status koneksi */
app.get('/status', authMiddleware, (req, res) => {
    res.json({
        success: true,
        status: connectionState,
        has_qr: !!lastQr,
        qr: (connectionState === 'qr_pending' && req.query.include_qr === '1') ? lastQr : null,
    });
});

/** GET /qr — tampilkan QR di terminal server dan kembalikan string mentah QR */
app.get('/qr', authMiddleware, (req, res) => {
    if (connectionState === 'connected') {
        return res.json({ success: false, error: 'Sudah terhubung, tidak perlu scan QR.' });
    }
    if (!lastQr) {
        return res.json({ success: false, error: 'QR belum tersedia. Tunggu beberapa detik atau restart service.' });
    }
    qrcode.generate(lastQr, { small: true });
    res.json({
        success: true,
        qr: lastQr,
        matrix: buildQrMatrix(lastQr),
        message: 'QR tersedia untuk dipindai dengan WhatsApp.',
    });
});

/** GET /groups — ambil daftar grup yang diikuti nomor bot */
app.get('/groups', authMiddleware, async (req, res) => {
    if (connectionState !== 'connected' || !sock) {
        return res.status(503).json({ success: false, error: 'WhatsApp belum terhubung.' });
    }
    try {
        const groups = await sock.groupFetchAllParticipating();
        const list = Object.values(groups).map((g) => ({
            id: g.id,
            name: g.subject,
            participants_count: Array.isArray(g.participants) ? g.participants.length : 0,
        }));
        res.json({ success: true, groups: list });
    } catch (err) {
        logger.error({ err }, 'Gagal mengambil daftar grup');
        res.status(500).json({ success: false, error: err.message || 'Gagal mengambil daftar grup' });
    }
});

/**
 * POST /send — kirim pesan teks atau berkas dokumen (PDF, gambar, dll)
 * Body JSON:
 *   { 
 *     "to": "<nomor_atau_group_id>", 
 *     "message": "<teks/caption>", 
 *     "file_base64": "<base64_data>", 
 *     "file_name": "<nama_file.pdf>",
 *     "mimetype": "application/pdf"
 *   }
 */
app.post('/send', authMiddleware, async (req, res) => {
    const { to, message, file_base64, file_name, filename, mimetype } = req.body || {};

    if (!to || (!message && !file_base64)) {
        return res.status(400).json({ success: false, error: 'Parameter "to" dan ("message" atau "file_base64") wajib diisi.' });
    }

    if (connectionState !== 'connected') {
        return res.status(503).json({
            success: false,
            error: `WhatsApp belum terhubung (status: ${connectionState}). Pastikan QR sudah di-scan.`,
            status: connectionState,
        });
    }

    const jid = normalizeJid(to);
    if (!jid) {
        return res.status(400).json({ success: false, error: 'Target WhatsApp tidak valid.' });
    }

    try {
        const docName = file_name || filename || 'Laporan-SIPANDA.pdf';
        const docMime = mimetype || 'application/pdf';

        // 1. Kirim dokumen via base64 buffer
        if (file_base64) {
            const buffer = Buffer.from(file_base64, 'base64');
            await sock.sendMessage(jid, {
                document: buffer,
                mimetype: docMime,
                fileName: docName,
                caption: message || '',
            });
            logger.info({ to: jid, fileName: docName, bytes: buffer.length }, 'Dokumen terkirim (base64)');
            return res.json({ success: true, message: 'Dokumen berhasil dikirim ke WhatsApp.', to: jid, fileName: docName });
        }

        // 2. Kirim pesan teks standar
        if (typeof message !== 'string' || !message) {
            return res.status(400).json({ success: false, error: 'Parameter "message" wajib berupa teks non-kosong.' });
        }
        await sock.sendMessage(jid, { text: message });
        logger.info({ to: jid, length: message.length }, 'Pesan teks terkirim');
        res.json({ success: true, message: 'Pesan berhasil dikirim.', to: jid });
    } catch (err) {
        logger.error({ err, to: jid }, 'Gagal mengirim pesan/dokumen');
        res.status(500).json({ success: false, error: err.message || 'Gagal mengirim pesan/dokumen.' });
    }
});

/** POST /logout — hapus sesi dan logout dari WhatsApp */
app.post('/logout', authMiddleware, async (req, res) => {
    try {
        const oldSock = sock;
        sock = null;
        if (oldSock) {
            try { oldSock.ev.removeAllListeners(); } catch {}
            if (connectionState === 'connected') {
                await oldSock.logout();
            }
        }
        fs.rmSync(AUTH_DIR, { recursive: true, force: true });
        connectionState = 'disconnected';
        lastQr = null;
        sock = null;
        res.json({ success: true, message: 'Logout berhasil. Jalankan ulang service untuk scan QR baru.' });
        // Reconnect agar QR muncul kembali
        scheduleReconnect(1000);
    } catch (err) {
        logger.error({ err }, 'Gagal logout');
        res.status(500).json({ success: false, error: err.message });
    }
});

// ─── Start ────────────────────────────────────────────────────────────────────
app.listen(PORT, '127.0.0.1', () => {
    console.log(`[SIPANDA-WA] Service berjalan di http://127.0.0.1:${PORT}`);
    console.log(`[SIPANDA-WA] Log: ${path.join(__dirname, 'wa-service.log')}`);
    if (!API_KEY) {
        console.warn('[SIPANDA-WA] ⚠️  WA_API_KEY tidak diset — mode development (tanpa autentikasi HTTP)');
    }
});

connectToWhatsApp().catch((err) => {
    logger.error({ err }, 'Gagal menginisialisasi WhatsApp');
    console.error('[SIPANDA-WA] ❌ Gagal inisialisasi:', err.message);
    process.exit(1);
});
