import { createRouter, createWebHistory } from '@ionic/vue-router';
import { punyaToken, harusGantiPassword } from '../api';

// Tiga halaman: login, ganti password, dan beranda (tugas + COD).
const routes = [
  { path: '/', redirect: '/home' },
  { path: '/login', component: () => import('../views/LoginPage.vue') },
  { path: '/ganti-password', component: () => import('../views/GantiPasswordPage.vue'), meta: { perluLogin: true } },
  { path: '/home', component: () => import('../views/HomePage.vue'), meta: { perluLogin: true } },
];

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes,
});

// Penjaga halaman: belum login -> /login; wajib ganti password -> paksa ke halaman ganti password.
router.beforeEach((to) => {
  if (to.meta.perluLogin && !punyaToken()) return '/login';
  if (to.path === '/login' && punyaToken()) return harusGantiPassword() ? '/ganti-password' : '/home';
  if (to.path === '/home' && harusGantiPassword()) return '/ganti-password';
  return true;
});

export default router;
