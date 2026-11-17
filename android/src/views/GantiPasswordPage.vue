<template>
  <ion-page>
    <ion-header>
      <ion-toolbar>
        <ion-title>Ganti Password</ion-title>
      </ion-toolbar>
    </ion-header>

    <ion-content class="ion-padding">
      <div class="kotak">
        <p v-if="wajib" class="info">Anda wajib mengganti password sementara sebelum memakai aplikasi.</p>

        <ion-input v-model="lama" type="password" label="Password Lama" label-placement="floating" fill="outline" />
        <ion-input v-model="baru" type="password" label="Password Baru (min. 8 karakter)" label-placement="floating" fill="outline" class="jarak" />
        <ion-input v-model="konfirmasi" type="password" label="Ulangi Password Baru" label-placement="floating" fill="outline" class="jarak" />

        <p v-if="pesan" class="galat">{{ pesan }}</p>

        <ion-button expand="block" class="jarak" :disabled="sibuk" @click="simpan">
          {{ sibuk ? 'Menyimpan...' : 'Simpan Password' }}
        </ion-button>
        <ion-button v-if="!wajib" expand="block" fill="clear" @click="router.replace('/home')">Batal</ion-button>
      </div>
    </ion-content>
  </ion-page>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { IonPage, IonHeader, IonToolbar, IonTitle, IonContent, IonInput, IonButton, toastController } from '@ionic/vue';
import { gantiPassword, harusGantiPassword, setWajibGanti } from '../api';

const router = useRouter();
const wajib = harusGantiPassword();
const lama = ref('');
const baru = ref('');
const konfirmasi = ref('');
const pesan = ref('');
const sibuk = ref(false);

async function simpan() {
  pesan.value = '';

  if (!lama.value || !baru.value) {
    pesan.value = 'Semua kolom wajib diisi.';
    return;
  }
  if (baru.value.length < 8) {
    pesan.value = 'Password baru minimal 8 karakter.';
    return;
  }
  if (baru.value !== konfirmasi.value) {
    pesan.value = 'Konfirmasi password tidak sama.';
    return;
  }

  sibuk.value = true;
  try {
    await gantiPassword(lama.value, baru.value, konfirmasi.value);
    setWajibGanti(false);
    (await toastController.create({ message: 'Password berhasil diganti.', duration: 2000, color: 'success' })).present();
    router.replace('/home');
  } catch (e) {
    pesan.value = e.message;
  } finally {
    sibuk.value = false;
  }
}
</script>

<style scoped>
.kotak { max-width: 420px; margin: 4vh auto 0; }
.jarak { margin-top: 14px; }
.info { background: #fff6e0; padding: 10px 12px; border-radius: 8px; font-size: 14px; margin: 0 0 16px; }
.galat { color: #c0392b; font-size: 14px; margin: 12px 0 0; }
</style>
