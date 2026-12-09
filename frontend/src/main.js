import { createApp } from 'vue'
import { createPinia } from 'pinia'
import { createRouter, createWebHistory } from 'vue-router'
import './style.css'
import App from './App.vue'
import { useAuthStore } from './stores/auth'
import AdminDashboardView from './views/AdminDashboardView.vue'
import LoginView from './views/LoginView.vue'
import TenantDashboardView from './views/TenantDashboardView.vue'
import RoomsView from './views/RoomsView.vue'

const Home = {
  template: `
    <section class="grid min-h-[calc(100dvh-10rem)] items-center gap-10 py-8 lg:grid-cols-[1.1fr_0.9fr]">
      <div>
        <p class="mb-4 text-sm font-semibold uppercase tracking-[0.16em] text-emerald-700">Manajemen kos lebih teratur</p>
        <h1 class="max-w-xl text-4xl font-bold tracking-tight sm:text-6xl">Semua urusan kos dalam satu tempat.</h1>
        <p class="mt-6 max-w-lg text-lg leading-8 text-stone-600 dark:text-zinc-400">Kelola kamar, penghuni, tagihan, pembayaran, dan keluhan dengan alur yang jelas.</p>
        <RouterLink class="mt-8 inline-flex rounded-lg bg-emerald-700 px-5 py-3 font-semibold text-white hover:bg-emerald-800" to="/rooms">Lihat kamar tersedia</RouterLink>
      </div>
      <div class="rounded-2xl bg-emerald-900 p-8 text-white sm:p-12">
        <p class="text-sm text-emerald-200">Ringkasan kos</p>
        <p class="mt-8 text-5xl font-bold">–</p>
        <p class="mt-2 text-emerald-100">kamar terdaftar</p>
        <div class="mt-10 grid grid-cols-2 gap-4 border-t border-emerald-700 pt-6">
          <div>
            <p class="text-2xl font-bold">–</p>
            <p class="text-sm text-emerald-200">penghuni aktif</p>
          </div>
          <div>
            <p class="text-2xl font-bold">–</p>
            <p class="text-sm text-emerald-200">kamar tersedia</p>
          </div>
        </div>
      </div>
    </section>
  `,
}

const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/', component: Home },
    { path: '/rooms', component: RoomsView },
    { path: '/login', component: LoginView },
    { path: '/admin', component: AdminDashboardView, meta: { auth: true, role: 'admin' } },
    { path: '/tenant', component: TenantDashboardView, meta: { auth: true, role: 'tenant' } },
  ],
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()
  if (to.meta.auth && !auth.isAuthenticated) return { path: '/login', query: { redirect: to.fullPath } }
  if (to.meta.role && auth.user?.role !== to.meta.role) return auth.user?.role === 'admin' ? '/admin' : '/tenant'
})

createApp(App).use(createPinia()).use(router).mount('#app')
