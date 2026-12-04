/* Antrean belanja offline: disimpan di IndexedDB, dikirim saat kembali online. */
const DB_NAME = 'bk-offline';
const STORE = 'antrean';
const ENDPOINT = '/belanja/offline';

const newUuid = () => (crypto.randomUUID
    ? crypto.randomUUID()
    : Date.now().toString(16) + '-' + Math.random().toString(16).slice(2));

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
    const row = { ...entry, uuid: entry.uuid || newUuid(), dibuat: new Date().toISOString() };
    await result((await makeStore('readwrite')).put(row));
    await refreshBar();

    return row;
}

async function hapus(uuids) {
    const store = await makeStore('readwrite');
    await Promise.all(uuids.map((uuid) => result(store.delete(uuid))));
}

async function refreshBar() {
    const bar = document.getElementById('qbar');
    if (!bar) return;
    const rows = await queued();
    document.getElementById('qbar-t').textContent = rows.length
        ? rows.length + ' belanja menunggu sinkron'
        : '';
    bar.classList.toggle('hidden', rows.length === 0);
}

let syncing = false;

/** Kirim antrean ke server. Aman dipanggil berkali-kali (uuid mencegah duplikat). */
export async function sync() {
    if (syncing || !navigator.onLine) return null;
    const rows = await queued();
    if (!rows.length) return null;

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
            window.toast?.('Sesi berakhir — muat ulang halaman agar antrean tersinkron.', true);

            return null;
        }

        if (!res.ok) return null;

        const data = await res.json();
        const ditolak = new Set((data.rejected || []).map((r) => r.uuid));
        await hapus(rows.map((r) => r.uuid).filter((uuid) => !ditolak.has(uuid)));
        await refreshBar();

        const berhasil = (data.saved || 0) + (data.duplicate || 0);
        if (berhasil) window.toast?.(berhasil + ' belanja offline tersinkron');
        if (ditolak.size) window.toast?.(ditolak.size + ' belanja gagal disinkronkan', true);

        return data;
    } catch (e) {
        return null;
    } finally {
        syncing = false;
    }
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
}
