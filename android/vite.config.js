import { defineConfig } from 'vite';
import vue from '@vitejs/plugin-vue';

// Konfigurasi build. "npm run dev" membuka aplikasi di browser (port 8100) untuk uji cepat.
export default defineConfig({
  plugins: [vue()],
  server: { host: true, port: 8100 },
});
