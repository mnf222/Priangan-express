/*
 * Semua komunikasi dengan server Laravel ada di file ini (satu tempat, mudah dijelaskan).
 * Sesi (token, alamat server) disimpan di localStorage perangkat.
 */

const KUNCI = { server: 'server_url', token: 'token', wajib: 'wajib_ganti', kurir: 'kurir' };

const baca = (k) => { try { return localStorage.getItem(k); } catch { return null; } };
const tulis = (k, v) => { try { v === null ? localStorage.removeItem(k) : localStorage.setItem(k, v); } catch { /* abaikan */ } };

/* ---------- Sesi ---------- */
export const getServer = () => baca(KUNCI.server) || 'http://192.168.199.124:8000';
export const setServer = (url) => tulis(KUNCI.server, url.trim().replace(/\/+$/, ''));
export const punyaToken = () => !!baca(KUNCI.token);
export const harusGantiPassword = () => baca(KUNCI.wajib) === '1';
export const setWajibGanti = (nilai) => tulis(KUNCI.wajib, nilai ? '1' : '0');
export const getKurir = () => { try { return JSON.parse(baca(KUNCI.kurir) || 'null'); } catch { return null; } };

export function simpanSesi(data) {
  tulis(KUNCI.token, data.token);
  tulis(KUNCI.kurir, JSON.stringify(data.kurir));
  setWajibGanti(data.must_change_password);
}

export function hapusSesi() {
  tulis(KUNCI.token, null);
  tulis(KUNCI.kurir, null);
  tulis(KUNCI.wajib, null);
}

/* ---------- Pemanggil API ---------- */
async function panggil(path, { method = 'GET', body } = {}) {
  const token = baca(KUNCI.token);
  let res;

  try {
    res = await fetch(`${getServer()}/api/kurir${path}`, {
      method,
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
      body: body ? JSON.stringify(body) : undefined,
    });
  } catch {
    throw new Error('Tidak dapat terhubung ke server. Periksa alamat server dan jaringan Anda.');
  }

  let data = null;
  try { data = await res.json(); } catch { /* respons bukan JSON */ }

  if (!res.ok) {
    if (res.status === 401) hapusSesi(); // token tidak berlaku lagi

    // Laravel mengirim { message, errors: { kolom: [pesan] } } untuk kesalahan isian
    const pesanIsian = data?.errors ? Object.values(data.errors)[0]?.[0] : null;
    const galat = new Error(pesanIsian || data?.message || `Terjadi kesalahan (HTTP ${res.status}).`);
    galat.status = res.status;
    galat.data = data;
    throw galat;
  }

  return data;
}

/* ---------- Endpoint ---------- */
export const login = (kode_kurir, password) => panggil('/login', { method: 'POST', body: { kode_kurir, password } });

export const gantiPassword = (password_lama, password, password_confirmation) =>
  panggil('/ganti-password', { method: 'POST', body: { password_lama, password, password_confirmation } });

export const logout = () => panggil('/logout', { method: 'POST' });
export const ambilTugas = () => panggil('/tugas');
export const ambilCod = () => panggil('/cod-info');

export const ubahStatus = (id, status, catatan) =>
  panggil(`/paket/${id}/status`, { method: 'POST', body: { status, catatan } });
