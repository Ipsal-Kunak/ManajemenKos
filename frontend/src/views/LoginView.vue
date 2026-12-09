<script setup>
import { ref } from 'vue'
import { useRoute, useRouter, RouterLink } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useToastStore } from '../stores/toast'

const auth = useAuthStore()
const toast = useToastStore()
const route = useRoute()
const router = useRouter()

const email = ref('')
const password = ref('')
const showPassword = ref(false)
const errorMessage = ref('')
const loading = ref(false)

async function submit() {
  errorMessage.value = ''
  loading.value = true
  try {
    const user = await auth.login({ email: email.value, password: password.value })
    toast.success(`Selamat datang kembali, ${user.name}!`)
    const destination = route.query.redirect || (user.role === 'admin' ? '/admin' : '/tenant')
    await router.push(destination)
  } catch (error) {
    errorMessage.value = error.response?.data?.message || 'Login gagal. Periksa kembali email dan kata sandi Anda.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="-mx-4 -my-8 sm:-mx-6 sm:-my-12 min-h-[calc(100vh-4rem)] flex flex-col lg:grid lg:grid-cols-2">
    <!-- ── LEFT COLUMN: BRANDING & HIGHLIGHTS (Split-Screen) ── -->
    <div class="relative hidden lg:flex flex-col justify-between overflow-hidden bg-gradient-to-br from-emerald-900 via-emerald-800 to-teal-950 p-12 text-white">
      <!-- Background Ambient Glow & Shapes -->
      <div class="absolute -top-24 -left-24 h-96 w-96 rounded-full bg-emerald-500/20 blur-3xl pointer-events-none"></div>
      <div class="absolute -bottom-24 -right-24 h-96 w-96 rounded-full bg-teal-400/15 blur-3xl pointer-events-none"></div>

      <!-- Top Header -->
      <div class="relative z-10">
        <RouterLink to="/" class="inline-flex items-center gap-2.5">
          <div class="flex h-10 w-10 items-center justify-center rounded-2xl bg-white text-emerald-800 font-black text-xl shadow-md">
            K
          </div>
          <span class="text-2xl font-black tracking-tight text-white">KosKita</span>
        </RouterLink>
        <span class="mt-1 block text-xs tracking-widest uppercase font-semibold text-emerald-300">
          Sistem Manajemen Hunian Kos
        </span>
      </div>

      <!-- Center Value Proposition -->
      <div class="relative z-10 max-w-lg space-y-6 my-auto py-12">
        <div class="inline-flex items-center gap-2 rounded-full bg-emerald-700/60 px-3.5 py-1 text-xs font-semibold text-emerald-200 backdrop-blur-sm border border-emerald-600/40">
          <span>✨</span> Portal Akses Pengelola & Penghuni
        </div>

        <h1 class="text-4xl font-black tracking-tight leading-tight sm:text-5xl">
          Kemudahan Hunian Nyaman & Manajemen Transparan.
        </h1>

        <p class="text-sm leading-relaxed text-emerald-100/90">
          Satu akun untuk segala kebutuhan sewa kos Anda. Pantau kamar, verifikasi tagihan bulanan, unggah bukti pembayaran, dan laporkan keluhan fasilitas secara instan.
        </p>

        <!-- Feature Points -->
        <div class="space-y-3 pt-2">
          <div class="flex items-center gap-3 text-xs font-semibold text-emerald-100">
            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-emerald-500/30 text-emerald-300">✓</span>
            Keamanan Data & Privasi Terjamin
          </div>
          <div class="flex items-center gap-3 text-xs font-semibold text-emerald-100">
            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-emerald-500/30 text-emerald-300">✓</span>
            Notifikasi Pembayaran & Pengingat Tagihan Real-time
          </div>
          <div class="flex items-center gap-3 text-xs font-semibold text-emerald-100">
            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-emerald-500/30 text-emerald-300">✓</span>
            Respon Cepat Penanganan Kendala Fasilitas Kamar
          </div>
        </div>
      </div>

      <!-- Bottom Status -->
      <div class="relative z-10 text-xs text-emerald-300/80 border-t border-emerald-700/50 pt-4">
        © {{ new Date().getFullYear() }} KosKita. Hak Cipta Dilindungi.
      </div>
    </div>

    <!-- ── RIGHT COLUMN: AUTHENTICATION FORM ── -->
    <div class="flex flex-1 items-center justify-center p-6 sm:p-12 lg:p-16 bg-stone-50 dark:bg-zinc-950 transition-colors">
      <div class="w-full max-w-md space-y-8">
        
        <!-- Mobile Logo Header -->
        <div class="lg:hidden">
          <RouterLink to="/" class="inline-flex items-center gap-2">
            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-700 text-white font-black text-lg">
              K
            </div>
            <span class="text-xl font-bold tracking-tight">KosKita</span>
          </RouterLink>
        </div>

        <div>
          <h2 class="text-2xl font-black tracking-tight sm:text-3xl text-stone-900 dark:text-zinc-100">
            Masuk ke Akun
          </h2>
          <p class="mt-2 text-xs sm:text-sm text-stone-500 dark:text-zinc-400">
            Masukkan alamat email dan kata sandi Anda untuk mengakses dashboard.
          </p>
        </div>

        <!-- Error Message -->
        <div
          v-if="errorMessage"
          class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-xs font-medium text-rose-800 dark:border-rose-900/50 dark:bg-rose-950/40 dark:text-rose-300 flex items-start gap-2.5 shadow-sm"
        >
          <span class="text-base leading-none">⚠️</span>
          <span>{{ errorMessage }}</span>
        </div>

        <!-- Form -->
        <form class="space-y-5" @submit.prevent="submit">
          <!-- Email Field -->
          <label class="block">
            <span class="mb-1.5 block text-xs font-bold text-stone-700 dark:text-zinc-300">
              Alamat Email
            </span>
            <div class="relative">
              <span class="absolute left-3.5 top-3 text-stone-400 text-sm">✉️</span>
              <input
                v-model="email"
                type="email"
                required
                autocomplete="email"
                placeholder="nama@example.com"
                class="w-full rounded-xl border border-stone-300 bg-white pl-10 pr-4 py-2.5 text-sm outline-none transition-all focus:border-emerald-700 focus:ring-2 focus:ring-emerald-200 dark:border-zinc-700 dark:bg-zinc-900 dark:focus:ring-emerald-950"
              />
            </div>
          </label>

          <!-- Password Field with Show/Hide Toggle -->
          <label class="block">
            <div class="flex items-center justify-between mb-1.5">
              <span class="block text-xs font-bold text-stone-700 dark:text-zinc-300">
                Kata Sandi
              </span>
            </div>
            <div class="relative">
              <span class="absolute left-3.5 top-3 text-stone-400 text-sm">🔒</span>
              <input
                v-model="password"
                :type="showPassword ? 'text' : 'password'"
                required
                autocomplete="current-password"
                placeholder="Masukkan kata sandi akun"
                class="w-full rounded-xl border border-stone-300 bg-white pl-10 pr-11 py-2.5 text-sm outline-none transition-all focus:border-emerald-700 focus:ring-2 focus:ring-emerald-200 dark:border-zinc-700 dark:bg-zinc-900 dark:focus:ring-emerald-950"
              />
              <!-- Eye Toggle Button -->
              <button
                type="button"
                @click="showPassword = !showPassword"
                class="absolute right-3 top-2.5 text-stone-400 hover:text-stone-700 dark:hover:text-zinc-200 p-0.5 rounded-lg text-sm transition-colors"
                :title="showPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
              >
                {{ showPassword ? '👁️' : '👁️‍🗨️' }}
              </button>
            </div>
          </label>

          <!-- Submit Button with Spinner -->
          <button
            type="submit"
            :disabled="loading"
            class="w-full flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-3 text-sm font-bold text-white shadow-md hover:bg-emerald-800 active:scale-[0.98] disabled:opacity-60 transition-all cursor-pointer"
          >
            <svg
              v-if="loading"
              class="h-4 w-4 animate-spin text-white"
              fill="none"
              viewBox="0 0 24 24"
            >
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span>{{ loading ? 'Memverifikasi...' : 'Masuk ke Akun' }}</span>
          </button>
        </form>

        <!-- Back to Home -->
        <div class="text-center pt-2">
          <RouterLink
            to="/"
            class="text-xs font-semibold text-stone-500 hover:text-emerald-700 dark:text-zinc-400 dark:hover:text-emerald-400 transition-colors"
          >
            ← Kembali ke Halaman Utama
          </RouterLink>
        </div>

      </div>
    </div>
  </div>
</template>
