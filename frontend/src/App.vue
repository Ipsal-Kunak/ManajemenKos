<script setup>
import { computed, ref, onMounted, onUnmounted, watch } from 'vue'
import { RouterLink, RouterView, useRouter, useRoute } from 'vue-router'
import { useAuthStore } from './stores/auth'
import api from './services/api'
import ToastNotification from './components/ToastNotification.vue'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()

const dashboardPath = computed(() => (auth.user?.role === 'admin' ? '/admin' : '/tenant'))

// ── Dark / Light Mode (Fitur 15) ───────────────────────────────────────────
const isDark = ref(false)

function applyTheme(dark) {
  isDark.value = dark
  if (dark) {
    document.documentElement.classList.add('dark')
    localStorage.setItem('theme', 'dark')
  } else {
    document.documentElement.classList.remove('dark')
    localStorage.setItem('theme', 'light')
  }
}

function toggleTheme() {
  applyTheme(!isDark.value)
}

// ── Notifications (Fitur 9) ────────────────────────────────────────────────
const showNotifMenu = ref(false)
const notifItems = ref([])
const notifCount = computed(() => notifItems.value.reduce((acc, curr) => acc + curr.count, 0))
let notifTimer = null

async function fetchNotifications() {
  if (!auth.isAuthenticated) {
    notifItems.value = []
    return
  }

  try {
    const list = []
    if (auth.user?.role === 'admin') {
      const { data: stats } = await api.get('/dashboard')
      if (stats.overdue > 0) {
        list.push({
          id: 'overdue',
          title: `${stats.overdue} Tagihan Jatuh Tempo`,
          desc: 'Terdapat tagihan yang melewati batas tanggal jatuh tempo.',
          count: stats.overdue,
          type: 'warning',
          tab: 'tagihan',
        })
      }
      if (stats.pending_complaints > 0) {
        list.push({
          id: 'complaints',
          title: `${stats.pending_complaints} Keluhan Baru`,
          desc: 'Penghuni mengajukan keluhan fasilitas yang membutuhkan respons.',
          count: stats.pending_complaints,
          type: 'danger',
          tab: 'keluhan',
        })
      }

      // Check pending payments
      try {
        const { data: payments } = await api.get('/payments')
        const pendingPays = (payments.data || []).filter((p) => p.status === 'pending').length
        if (pendingPays > 0) {
          list.push({
            id: 'payments',
            title: `${pendingPays} Bukti Bayar Menunggu Review`,
            desc: 'Ada bukti transfer penghuni yang belum disetujui / ditolak.',
            count: pendingPays,
            type: 'info',
            tab: 'pembayaran',
          })
        }
      } catch {}

      // Check pending bookings
      try {
        const { data: bookings } = await api.get('/bookings')
        const pendingBooks = (bookings.data || []).filter((b) => b.status === 'pending').length
        if (pendingBooks > 0) {
          list.push({
            id: 'bookings',
            title: `${pendingBooks} Booking Kamar Baru`,
            desc: 'Pengajuan booking online dari calon penghuni butuh konfirmasi.',
            count: pendingBooks,
            type: 'success',
            tab: 'booking',
          })
        }
      } catch {}
    } else if (auth.user?.role === 'tenant') {
      const { data: dash } = await api.get('/my/dashboard')
      if (dash.unpaid_invoices > 0) {
        list.push({
          id: 'unpaid',
          title: `${dash.unpaid_invoices} Tagihan Belum Lunas`,
          desc: 'Segera lakukan pembayaran dan unggah bukti transfer.',
          count: dash.unpaid_invoices,
          type: 'warning',
          tab: 'tagihan',
        })
      }
      if (dash.pending_complaints > 0) {
        list.push({
          id: 'complaints',
          title: `${dash.pending_complaints} Keluhan Sedang Ditangani`,
          desc: 'Admin sedang memproses keluhan yang Anda sampaikan.',
          count: dash.pending_complaints,
          type: 'info',
          tab: 'keluhan',
        })
      }
    }
    notifItems.value = list
  } catch (err) {
    // Ignore network blip for background polling
  }
}

function handleNotifClick(item) {
  showNotifMenu.value = false
  if (auth.user?.role === 'admin') {
    router.push({ path: '/admin', query: { tab: item.tab } })
  } else {
    router.push({ path: '/tenant', query: { tab: item.tab } })
  }
}

function closeDropdown(e) {
  if (!e.target.closest('.notif-container')) {
    showNotifMenu.value = false
  }
}

// ── Lifecycle & Watchers ───────────────────────────────────────────────────
onMounted(() => {
  // Init Theme
  const saved = localStorage.getItem('theme')
  const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches
  applyTheme(saved === 'dark' || (!saved && prefersDark))

  // Init Notifications
  fetchNotifications()
  notifTimer = setInterval(fetchNotifications, 25000)
  window.addEventListener('click', closeDropdown)
})

onUnmounted(() => {
  if (notifTimer) clearInterval(notifTimer)
  window.removeEventListener('click', closeDropdown)
})

watch(() => route.path, () => {
  fetchNotifications()
})

async function logout() {
  await auth.logout()
  await router.push('/')
}
</script>

<template>
  <div class="min-h-[100dvh] flex flex-col bg-stone-50 text-stone-900 transition-colors duration-200 dark:bg-zinc-950 dark:text-zinc-100">
    <header class="sticky top-0 z-40 border-b border-stone-200 bg-stone-50/95 backdrop-blur-md dark:border-zinc-800 dark:bg-zinc-950/95 transition-colors">
      <nav class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6">
        <!-- Logo -->
        <RouterLink class="flex items-center gap-2.5 text-lg font-black tracking-tight" to="/">
          <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-700 text-white font-extrabold shadow-sm">
            K
          </div>
          <span>KosKita</span>
        </RouterLink>

        <!-- Right Navigation Items -->
        <div class="flex items-center gap-2 sm:gap-3 text-sm font-medium">
          <RouterLink class="rounded-lg px-3 py-2 hover:bg-stone-200/80 dark:hover:bg-zinc-800 transition-colors" to="/rooms">
            Kamar
          </RouterLink>

          <RouterLink
            v-if="auth.isAuthenticated"
            class="rounded-lg px-3 py-2 hover:bg-stone-200/80 dark:hover:bg-zinc-800 transition-colors"
            :to="dashboardPath"
          >
            Dashboard
          </RouterLink>

          <!-- 🔔 Notifications Bell (Fitur 9) -->
          <div v-if="auth.isAuthenticated" class="relative notif-container">
            <button
              @click="showNotifMenu = !showNotifMenu"
              class="relative flex h-9 w-9 items-center justify-center rounded-lg border border-stone-200 bg-white text-stone-700 hover:bg-stone-100 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800 transition-colors"
              title="Notifikasi"
            >
              <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
              </svg>
              <!-- Badge -->
              <span
                v-if="notifCount > 0"
                class="absolute -top-1 -right-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white shadow-sm ring-2 ring-white dark:ring-zinc-950 animate-pulse"
              >
                {{ notifCount > 99 ? '99+' : notifCount }}
              </span>
            </button>

            <!-- Notifications Dropdown -->
            <div
              v-if="showNotifMenu"
              class="absolute right-0 mt-2 w-80 sm:w-96 rounded-2xl border border-stone-200 bg-white p-3 shadow-2xl dark:border-zinc-800 dark:bg-zinc-900 z-50 animate-in fade-in slide-in-from-top-2 duration-150"
            >
              <div class="flex items-center justify-between border-b border-stone-100 pb-2.5 px-2 dark:border-zinc-800">
                <div class="flex items-center gap-2">
                  <span class="font-bold text-sm">Notifikasi</span>
                  <span v-if="notifCount > 0" class="rounded-full bg-rose-100 px-2 py-0.5 text-xs font-bold text-rose-700 dark:bg-rose-950/60 dark:text-rose-300">
                    {{ notifCount }} Baru
                  </span>
                </div>
                <button @click="fetchNotifications" class="text-xs text-stone-400 hover:text-stone-700 dark:hover:text-zinc-200">
                  Segarkan
                </button>
              </div>

              <div class="mt-2 max-h-80 overflow-y-auto space-y-1.5 divide-y divide-stone-100 dark:divide-zinc-800/60">
                <div v-if="!notifItems.length" class="p-6 text-center text-xs text-stone-500">
                  <span class="block text-2xl mb-1">🎉</span>
                  Tidak ada pemberitahuan baru saat ini.
                </div>
                <div
                  v-for="item in notifItems"
                  :key="item.id"
                  @click="handleNotifClick(item)"
                  class="flex items-start gap-3 rounded-xl p-2.5 hover:bg-stone-50 dark:hover:bg-zinc-800/80 cursor-pointer transition-colors"
                >
                  <div
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-xs font-bold"
                    :class="{
                      'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300': item.type === 'danger',
                      'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300': item.type === 'warning',
                      'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300': item.type === 'success',
                      'bg-blue-100 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300': item.type === 'info',
                    }"
                  >
                    !
                  </div>
                  <div class="flex-1 min-w-0">
                    <p class="text-xs font-bold text-stone-800 dark:text-zinc-100">{{ item.title }}</p>
                    <p class="text-[11px] text-stone-500 dark:text-zinc-400 mt-0.5 line-clamp-2">{{ item.desc }}</p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- 🌓 Dark/Light Mode Switch (Fitur 15) -->
          <button
            @click="toggleTheme"
            class="flex h-9 w-9 items-center justify-center rounded-lg border border-stone-200 bg-white text-stone-700 hover:bg-stone-100 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800 transition-colors"
            :title="isDark ? 'Beralih ke Mode Terang' : 'Beralih ke Mode Gelap'"
          >
            <!-- Sun icon when dark -->
            <svg v-if="isDark" class="h-4 w-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
            </svg>
            <!-- Moon icon when light -->
            <svg v-else class="h-4 w-4 text-stone-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
            </svg>
          </button>

          <!-- Auth Actions -->
          <button
            v-if="auth.isAuthenticated"
            class="rounded-lg bg-stone-800 px-3.5 py-2 text-white shadow-sm hover:bg-stone-900 active:scale-95 dark:bg-zinc-100 dark:text-zinc-950 dark:hover:bg-white transition-all"
            @click="logout"
          >
            Keluar
          </button>
          <RouterLink
            v-else
            class="rounded-lg bg-emerald-700 px-3.5 py-2 text-white shadow-sm hover:bg-emerald-800 active:scale-95 transition-all"
            to="/login"
          >
            Masuk
          </RouterLink>
        </div>
      </nav>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-12 flex-1">
      <RouterView />
    </main>

    <!-- Global Footer -->
    <footer class="mt-auto border-t border-stone-200 bg-white/80 dark:border-zinc-800 dark:bg-zinc-900/80 backdrop-blur-md transition-colors">
      <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-8">
          <!-- Col 1: Brand Info -->
          <div class="space-y-3 md:col-span-1">
            <div class="flex items-center gap-2.5 text-base font-black tracking-tight">
              <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-700 text-white font-extrabold text-sm shadow-sm">
                K
              </div>
              <span class="text-stone-900 dark:text-white">KosKita</span>
            </div>
            <p class="text-xs leading-relaxed text-stone-500 dark:text-zinc-400">
              Sistem manajemen hunian & sewa kos modern terpadu. Memberikan kenyamanan bagi penghuni dan kemudahan kelola bagi pemilik kos.
            </p>
            <div class="flex items-center gap-2 pt-1">
              <span class="inline-flex h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
              <span class="text-[11px] font-medium text-emerald-700 dark:text-emerald-400">Semua Layanan Beroperasi Normal</span>
            </div>
          </div>

          <!-- Col 2: Navigasi Cepat -->
          <div>
            <h4 class="text-xs font-bold uppercase tracking-wider text-stone-900 dark:text-zinc-200 mb-3">Navigasi</h4>
            <ul class="space-y-2 text-xs text-stone-600 dark:text-zinc-400">
              <li>
                <RouterLink to="/" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors">Beranda</RouterLink>
              </li>
              <li>
                <RouterLink to="/rooms" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors">Katalog Kamar</RouterLink>
              </li>
              <li>
                <RouterLink to="/login" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors">Portal Masuk</RouterLink>
              </li>
              <li>
                <RouterLink v-if="auth.isAuthenticated" :to="dashboardPath" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors">Dashboard Saya</RouterLink>
              </li>
            </ul>
          </div>

          <!-- Col 3: Fasilitas & Kebijakan -->
          <div>
            <h4 class="text-xs font-bold uppercase tracking-wider text-stone-900 dark:text-zinc-200 mb-3">Fasilitas Kos</h4>
            <ul class="space-y-2 text-xs text-stone-600 dark:text-zinc-400">
              <li class="flex items-center gap-1.5">⚡ Listrik & Air Bersih 24 Jam</li>
              <li class="flex items-center gap-1.5">📶 WiFi Kecepatan Tinggi</li>
              <li class="flex items-center gap-1.5">📹 Keamanan CCTV & Parkir Luas</li>
              <li class="flex items-center gap-1.5">🧹 Kebersihan Area Bersama Rutin</li>
            </ul>
          </div>

          <!-- Col 4: Layanan Bantuan & Kontak -->
          <div>
            <h4 class="text-xs font-bold uppercase tracking-wider text-stone-900 dark:text-zinc-200 mb-3">Bantuan & CS</h4>
            <p class="text-xs text-stone-500 dark:text-zinc-400 mb-2">
              Ada pertanyaan atau kendala seputar kamar kos? Tim pengelola siap membantu.
            </p>
            <a
              href="https://wa.me/6282134567890?text=Halo%20Admin%20KosKita%2C%20saya%20ingin%20bertanya%20seputar%20sewa%20kamar"
              target="_blank"
              rel="noopener noreferrer"
              class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-bold text-white shadow-sm hover:bg-emerald-700 active:scale-95 transition-all"
            >
              <span>💬</span>
              <span>WhatsApp Admin Kos</span>
            </a>
            <p class="mt-2 text-[11px] text-stone-400 dark:text-zinc-500">
              Operasional: 08.00 - 21.00 WIB
            </p>
          </div>
        </div>

        <div class="border-t border-stone-100 pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-[11px] text-stone-400 dark:border-zinc-800 dark:text-zinc-500">
          <p>© 2026 KosKita. Hak Cipta Dilindungi Undang-Undang.</p>
          <p class="flex items-center gap-2">
            <span>Dikelola dengan profesional dan penuh perhatian ❤️</span>
          </p>
        </div>
      </div>
    </footer>

    <!-- Global Floating Toast Stack (Fitur Rekomendasi 3) -->
    <ToastNotification />
  </div>
</template>
