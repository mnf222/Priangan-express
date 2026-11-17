<template>
  <ion-page>
    <ion-content class="ion-padding">
      <div class="kotak">
        <h1>Priangan Kilat</h1>
        <p class="sub">Aplikasi Kurir</p>

        <ion-input v-model="kode" label="Kode Kurir" label-placement="floating" fill="outline" placeholder="KUR-01" />
        <ion-input v-model="password" type="password" label="Password" label-placement="floating" fill="outline" class="jarak" />
        <ion-input
          v-model="server"
          label="Alamat Server"
          label-placement="floating"
          fill="outline"
          placeholder="http://192.168.1.10:8000"
          class="jarak"
        />

        <p v-if="pesan" class="galat">{{ pesan }}</p>

        <ion-button expand="block" class="jarak" :disabled="sibuk" @click="masuk">
          {{ sibuk ? 'Memproses...' : 'Masuk' }}
        </ion-button>
      </div>
    </ion-content>
  </ion-page>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { IonPage, IonContent, IonInput, IonButton } from '@ionic/vue';
import { login, simpanSesi, getServer, setServer } from '../api';

const router = useRouter();
const kode = ref('');
const password = ref('');
const server = ref(getServer()); // alamat server bisa diganti tanpa membangun ulang APK
const pesan = ref('');
const sibuk = ref(false);

async function masuk() {
  pesan.value = '';

  if (!kode.value.trim() || !password.value || !server.value.trim()) {
    pesan.value = 'Kode kurir, password, dan alamat server wajib diisi.';
    return;
  }

  sibuk.value = true;
  try {
    setServer(server.value);
    const data = await login(kode.value.trim(), password.value);
    simpanSesi(data);
    // Login pertama / setelah reset: kurir dipaksa mengganti password sementara
    router.replace(data.must_change_password ? '/ganti-password' : '/home');
  } catch (e) {
    pesan.value = e.message;
  } finally {
    sibuk.value = false;
  }
}
</script>

<style scoped>
.kotak { max-width: 420px; margin: 8vh auto 0; }
h1 { margin: 0; font-size: 28px; font-weight: 700; }
.sub { margin: 4px 0 24px; color: #666; }
.jarak { margin-top: 14px; }
.galat { color: #c0392b; font-size: 14px; margin: 12px 0 0; }
</style>
