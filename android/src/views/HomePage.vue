<template>
  <ion-page>
    <ion-header>
      <ion-toolbar>
        <ion-title>{{ kurir?.kode }} · {{ kurir?.nama }}</ion-title>
        <ion-buttons slot="end">
          <ion-button @click="router.push('/ganti-password')"><ion-icon slot="icon-only" :icon="keyOutline" /></ion-button>
          <ion-button @click="keluar"><ion-icon slot="icon-only" :icon="logOutOutline" /></ion-button>
        </ion-buttons>
      </ion-toolbar>
      <ion-toolbar>
        <ion-segment :value="tab" @ionChange="tab = $event.detail.value">
          <ion-segment-button value="tugas"><ion-label>Tugas ({{ tugas.length }})</ion-label></ion-segment-button>
          <ion-segment-button value="cod"><ion-label>COD</ion-label></ion-segment-button>
        </ion-segment>
      </ion-toolbar>
    </ion-header>

    <ion-content class="ion-padding">
      <ion-refresher slot="fixed" @ionRefresh="segarkan">
        <ion-refresher-content />
      </ion-refresher>

      <p v-if="pesan" class="galat">{{ pesan }}</p>

      <!-- TAB 1: paket berstatus Dikirim milik kurir ini -->
      <div v-if="tab === 'tugas'">
        <p v-if="!tugas.length && !memuat" class="kosong">Tidak ada paket yang harus diantar.</p>

        <ion-card v-for="p in tugas" :key="p.id">
          <ion-card-header>
            <ion-card-subtitle>{{ p.no_resi }} · {{ p.jenis_layanan }}</ion-card-subtitle>
            <ion-card-title>{{ p.nama_penerima }}</ion-card-title>
          </ion-card-header>
          <ion-card-content>
            <p>{{ p.alamat_penerima }}<span v-if="p.kota_tujuan">, {{ p.kota_tujuan }}</span></p>
            <p><a :href="'tel:' + p.telepon_penerima">{{ p.telepon_penerima }}</a></p>
            <p v-if="p.is_cod" class="cod">Tagih COD: {{ rupiah(p.nilai_cod) }}</p>
            <p v-if="p.jumlah_gagal > 0" class="gagal">Pernah gagal kirim {{ p.jumlah_gagal }}x</p>

            <div class="aksi">
              <ion-button color="success" @click="tandaiTerkirim(p)">Terkirim</ion-button>
              <ion-button color="warning" @click="tandaiGagal(p)">Gagal Kirim</ion-button>
            </div>
          </ion-card-content>
        </ion-card>
      </div>

      <!-- TAB 2: COD Terkirim yang belum disetor ke loket -->
      <div v-else>
        <ion-card>
          <ion-card-content class="total">
            <span>Total COD belum disetor ke loket</span>
            <strong>{{ rupiah(cod.total_belum_disetor) }}</strong>
          </ion-card-content>
        </ion-card>

        <p v-if="!cod.data.length && !memuat" class="kosong">Belum ada paket COD yang terkirim.</p>

        <ion-card v-for="c in cod.data" :key="c.no_resi">
          <ion-card-content class="baris">
            <div>
              <strong>{{ c.no_resi }}</strong>
              <div class="kecil">{{ c.nama_penerima }}</div>
            </div>
            <div class="kanan">
              <div>{{ rupiah(c.nilai_cod) }}</div>
              <ion-badge :color="c.sudah_disetor ? 'success' : 'warning'">{{ c.sudah_disetor ? 'Sudah disetor' : 'Belum disetor' }}</ion-badge>
            </div>
          </ion-card-content>
        </ion-card>
      </div>
    </ion-content>
  </ion-page>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import {
  IonPage, IonHeader, IonToolbar, IonTitle, IonButtons, IonButton, IonIcon, IonContent,
  IonSegment, IonSegmentButton, IonLabel, IonRefresher, IonRefresherContent,
  IonCard, IonCardHeader, IonCardTitle, IonCardSubtitle, IonCardContent, IonBadge,
  alertController, toastController,
} from '@ionic/vue';
import { keyOutline, logOutOutline } from 'ionicons/icons';
import { ambilTugas, ambilCod, ubahStatus, logout, hapusSesi, getKurir, setWajibGanti } from '../api';

const router = useRouter();
const kurir = getKurir();
const tab = ref('tugas');
const tugas = ref([]);
const cod = ref({ total_belum_disetor: 0, data: [] });
const memuat = ref(true);
const pesan = ref('');

const rupiah = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');

async function toast(message, color = 'success') {
  (await toastController.create({ message, duration: 2500, color })).present();
}

async function muat() {
  pesan.value = '';
  memuat.value = true;
  try {
    const [t, c] = await Promise.all([ambilTugas(), ambilCod()]);
    tugas.value = t.data;
    cod.value = c;
  } catch (e) {
    if (e.status === 401) return router.replace('/login'); // token tidak berlaku
    if (e.data?.must_change_password) { setWajibGanti(true); return router.replace('/ganti-password'); }
    pesan.value = e.message;
  } finally {
    memuat.value = false;
  }
}

async function segarkan(event) {
  await muat();
  event.target.complete();
}

async function kirimStatus(paket, status, catatan) {
  try {
    const hasil = await ubahStatus(paket.id, status, catatan);
    await toast(hasil.message);
  } catch (e) {
    await toast(e.message, 'danger');
  }
  await muat(); // selalu muat ulang agar daftar sesuai keadaan server
}

async function tandaiTerkirim(paket) {
  const alert = await alertController.create({
    header: 'Paket terkirim',
    message: `Tandai ${paket.no_resi} sebagai Terkirim?`,
    inputs: [{ name: 'catatan', type: 'text', placeholder: 'Diterima oleh... (opsional)' }],
    buttons: [
      { text: 'Batal', role: 'cancel' },
      { text: 'Ya, terkirim', handler: (d) => { kirimStatus(paket, 'Terkirim', d.catatan?.trim() || null); } },
    ],
  });
  await alert.present();
}

async function tandaiGagal(paket) {
  const alert = await alertController.create({
    header: 'Gagal kirim',
    message: `Alasan gagal mengantar ${paket.no_resi}:`,
    inputs: [{ name: 'catatan', type: 'textarea', placeholder: 'Contoh: penerima tidak di tempat' }],
    buttons: [
      { text: 'Batal', role: 'cancel' },
      {
        text: 'Simpan',
        handler: (d) => {
          if (!d.catatan?.trim()) {
            toast('Alasan gagal kirim wajib diisi.', 'danger');
            return false; // biarkan dialog tetap terbuka
          }
          kirimStatus(paket, 'Gagal Kirim', d.catatan.trim());
        },
      },
    ],
  });
  await alert.present();
}

async function keluar() {
  try { await logout(); } catch { /* tetap keluar walau server tidak terjangkau */ }
  hapusSesi();
  router.replace('/login');
}

onMounted(muat);
</script>

<style scoped>
.kosong { text-align: center; color: #777; margin-top: 40px; }
.galat { color: #c0392b; font-size: 14px; }
.cod { color: #b45f06; font-weight: 600; margin: 6px 0 0; }
.gagal { color: #c0392b; font-size: 13px; margin: 4px 0 0; }
.aksi { display: flex; gap: 8px; margin-top: 12px; }
.total { display: flex; flex-direction: column; gap: 4px; }
.total strong { font-size: 26px; color: #b45f06; }
.baris { display: flex; justify-content: space-between; align-items: center; gap: 12px; }
.kecil { font-size: 13px; color: #777; }
.kanan { text-align: right; }
</style>
