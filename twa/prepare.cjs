#!/usr/bin/env node
/*
 * Menyiapkan proyek Android TWA dari twa-manifest.template.json tanpa prompt,
 * supaya `bubblewrap build` bisa berjalan headless (GitHub Actions / server Linux).
 *
 * Lingkungan yang dipakai:
 *   TWA_HOST          domain aplikasi tanpa https:// (wajib)
 *   TWA_PACKAGE_ID    applicationId Android (wajib, mis. id.belanjakeluarga)
 *   TWA_VERSION_NAME  nama versi (default 1.0.0)
 *   TWA_VERSION_CODE  angka versi (default 1)
 */
'use strict';

const crypto = require('node:crypto');
const fs = require('node:fs');
const path = require('node:path');

let bubblewrap;
try {
    bubblewrap = require('@bubblewrap/core');
} catch (error) {
    console.error(
        'Modul @bubblewrap/core tidak ditemukan. Jalankan "npm install" di folder twa/ lebih dulu ' +
        '(di GitHub Actions langkah ini sudah disiapkan).',
    );
    throw error;
}

const { ConsoleLog, TwaGenerator, TwaManifest } = bubblewrap;

const MANIFEST = 'twa-manifest.json';
const TEMPLATE = 'twa-manifest.template.json';

function required(name) {
    const value = (process.env[name] || '').trim();

    if (!value) {
        throw new Error(name + ' belum diisi.');
    }

    return value;
}

async function main() {
    const host = required('TWA_HOST').replace(/^https?:\/\//i, '').replace(/\/+$/, '');

    if (!/^[a-z0-9.-]+(:\d+)?$/i.test(host)) {
        throw new Error('TWA_HOST tidak valid: ' + host);
    }

    const packageId = required('TWA_PACKAGE_ID');

    if (!/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*)+$/i.test(packageId)) {
        throw new Error('TWA_PACKAGE_ID tidak valid: ' + packageId);
    }

    const versionName = (process.env.TWA_VERSION_NAME || '1.0.0').trim();
    const versionCode = Number.parseInt(process.env.TWA_VERSION_CODE || '1', 10);

    if (!Number.isInteger(versionCode) || versionCode < 1) {
        throw new Error('TWA_VERSION_CODE harus bilangan bulat >= 1.');
    }

    const manifestPath = path.join(process.cwd(), MANIFEST);
    const filled = fs
        .readFileSync(path.join(process.cwd(), TEMPLATE), 'utf8')
        .replaceAll('__TWA_HOST__', host)
        .replaceAll('__TWA_PACKAGE_ID__', packageId)
        .replaceAll('__TWA_VERSION_NAME__', versionName)
        .replaceAll('__TWA_VERSION_CODE__', String(versionCode));

    fs.writeFileSync(manifestPath, filled);

    const manifest = await TwaManifest.fromFile(manifestPath);
    const generator = new TwaGenerator();
    const log = new ConsoleLog('twa');

    await generator.removeTwaProject(process.cwd());
    await generator.createTwaProject(process.cwd(), manifest, log);

    // Checksum yang sama dengan yang ditulis Bubblewrap, agar `bubblewrap build`
    // tidak menanyakan "perbarui proyek?" dan langsung memakai proyek ini.
    const checksum = crypto.createHash('sha1').update(fs.readFileSync(manifestPath)).digest('hex');
    fs.writeFileSync(path.join(process.cwd(), 'manifest-checksum.txt'), checksum);

    log.info('Proyek TWA siap: ' + packageId + ' @ ' + host + ' (versi ' + versionName + ' / ' + versionCode + ')');
}

main().catch((error) => {
    console.error(error instanceof Error ? error.message : error);
    process.exit(1);
});
