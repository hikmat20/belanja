/* Antrean belanja offline: disimpan di IndexedDB, dikirim saat kembali online. */
const DB_NAME = 'bk-offline';
const STORE = 'antrean';
const ENDPOINT = '/belanja/offline';

/** UUID v4; cadangan bila crypto.randomUUID tidak tersedia (browser lama). */
function newUuid() {
    if (crypto.randomUUID) return crypto.randomUUID();

    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
        const r = (Math.random() * 16) | 0;

        return (c === 'x' ? r : (r & 0x3) | 0x8).toString(16);
    });
}

function openDb() {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open(DB_NAME, 1);
        request.onupgradeneeded = () => request.result.createObjectStore(STORE, { keyPath: 'uuid' });
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
}

const makeStore = async (mode = 'readonly') => (await openDb()).transaction(STORE, mode).objectStore(STORE);
const result = (request) => new Promise((resolve, reject) => {
    request.onsuccess = () => resolve(request.result);
    request.onerror = () => reject(request.error);
});

/** Semua belanja yang menunggu dikirim, terlama dulu. */
export async function queued() {
    try {
        const rows = await result((await makeStore()).getAll());

        return rows.sort((a, b) => (a.dibuat || '').localeCompare(b.dibuat || ''));
    } catch (e) {
        return [];
    }
}

/** Simpan satu belanja ke antrean perangkat. */
export async function enqueue(entry) {
    const row = { ...entry, uuid: entry.uuid || newUuid(), dibuat: new Date().toISOString(), status: 'menunggu' };
    await result((await makeStore('readwrite')).put(row));
    await refreshBar();

    return row;
}

async function hapus(uuids) {
    if (!uuids.length) return;
    const store = await makeStore('readwrite');
    await Promise.all(uuids.map((uuid) => result(store.delete(uuid))));
}

async function tandaiGagal(uuid, pesan) {
    const store = await makeStore('readwrite');
    const row = await result(store.get(uuid));
    if (!row) return;
    row.status = 'gagal';
    row.pesan = pesan;
    await result(store.put(row));
}

/** Kosongkan antrean (dipakai tombol Buang). */
export async function clearQueue() {
    await result((await makeStore('readwrite')).clear());
    await refreshBar();
}

async function refreshBar() {
    const bar = document.getElementById('qbar');
    if (!bar) return;

    const rows = await queued();
    const gagal = rows.filter((r) => r.status === 'gagal');
    const menunggu = rows.length - gagal.length;
    const label = document.getElementById('qbar-t');

    if (label) {
        label.textContent = menunggu
            ? menunggu + ' belanja menunggu sinkron' + (gagal.length ? ' · ' + gagal.length + ' gagal' : '')
            : gagal.length + ' belanja gagal disinkronkan';
        label.title = gagal.length ? (gagal[0].pesan || '') : '';
    }

    bar.classList.toggle('hidden', rows.length === 0);
    document.getElementById('qbar-sync')?.classList.toggle('hidden', menunggu === 0);
}

let syncing = false;

/** Kirim antrean ke server. Aman dipanggil berkali-kali (uuid mencegah duplikat). */
export async function sync() {
    if (syncing || !navigator.onLine) return null;

    const rows = (await queued()).filter((r) => r.status !== 'gagal');
    if (!rows.length) {
        await refreshBar();

        return null;
    }

    syncing = true;

    try {
        const token = document.querySelector('meta[name=csrf-token]')?.content;
        const res = await fetch(ENDPOINT, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
            body: JSON.stringify({
                entries: rows.map(({ uuid, shopped_on, user_id, lines }) => ({ uuid, shopped_on, user_id, lines })),
            }),
        });

        if (res.status === 419) {
            window.toast?.('Sesi berakhir — muat ulang halaman lalu login agar antrean tersinkron.', true);

            return null;
        }

        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            console.error('Sinkronisasi ditolak', data);
            window.toast?.(data.message || 'Server menolak antrean offline.', true);

            return null;
        }

        const ditolak = data.rejected || [];
        await hapus(rows.map((r) => r.uuid).filter((uuid) => !ditolak.some((d) => d.uuid === uuid)));
        for (const d of ditolak) await tandaiGagal(d.uuid, d.message);
        await refreshBar();

        const berhasil = (data.saved || 0) + (data.duplicate || 0);
        if (berhasil) window.toast?.(berhasil + ' belanja offline tersinkron');

        return data;
    } catch (e) {
        return null;
    } finally {
        syncing = false;
    }
}

/** Lencana "Offline" di header; selalu ada walau IndexedDB tidak didukung. */
export function initNetworkBadge() {
    const badges = () => document.querySelectorAll('[data-net]');
    const paint = () => badges().forEach((el) => el.classList.toggle('hidden', navigator.onLine));

    paint();

    addEventListener('offline', () => {
        paint();
        window.toast?.('Koneksi terputus — belanja baru akan masuk antrean', true);
    });

    addEventListener('online', () => {
        paint();
        window.toast?.('Kembali online');
    });
}

export function initOffline() {
    if (!('indexedDB' in window)) return;

    window.bkQueue = enqueue;
    window.bkSync = sync;

    refreshBar();
    sync();

    addEventListener('online', () => sync());
    addEventListener('offline', refreshBar);

    document.getElementById('qbar-sync')?.addEventListener('click', () => {
        if (!navigator.onLine) return window.toast?.('Masih offline', true);
        sync();
    });

    document.getElementById('qbar-del')?.addEventListener('click', async () => {
        if (!confirm('Buang semua belanja yang belum terkirim? Tindakan ini tidak bisa dibatalkan.')) return;
        await clearQueue();
        window.toast?.('Antrean dibuang');
    });
}
