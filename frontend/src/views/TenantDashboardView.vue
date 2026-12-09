<script setup>
import { onMounted, ref, computed, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useToastStore } from '../stores/toast'
import api from '../services/api'
import InvoiceModal from '../components/InvoiceModal.vue'
import ChangePasswordModal from '../components/ChangePasswordModal.vue'

const route = useRoute()
const auth = useAuthStore()
const toast = useToastStore()
const copiedAcc = ref('')

async function copyToClipboard(text, key) {
  try {
    if (navigator.clipboard && window.isSecureContext) {
      await navigator.clipboard.writeText(text)
    } else {
      const input = document.createElement('input')
      input.value = text
      document.body.appendChild(input)
      input.select()
      document.execCommand('copy')
      document.body.removeChild(input)
    }
    copiedAcc.value = key
    toast.info(`Nomor rekening ${key} (${text}) berhasil disalin!`)
    setTimeout(() => {
      if (copiedAcc.value === key) copiedAcc.value = ''
    }, 2500)
  } catch (err) {
    toast.error('Gagal menyalin nomor rekening.')
  }
}

// ── Navigation Tabs ────────────────────────────────────────────────────────
const activeTab = ref('tagihan')
const tabs = [
  { id: 'tagihan', label: 'Tagihan Saya' },
  { id: 'pembayaran', label: 'Riwayat Pembayaran' },
  { id: 'keluhan', label: 'Keluhan & Bantuan' },
  { id: 'profil', label: 'Profil Saya' },
]

// ── State ──────────────────────────────────────────────────────────────────
const summary = ref({ unpaid_invoices: 0, pending_complaints: 0 })
const invoices = ref([])
const complaints = ref([])
const announcements = ref([])
const loading = ref(true)
const error = ref('')

// ── Change Password Modal (Fitur 22) ───────────────────────────────────────
const showChangePassword = ref(false)

// ── Invoice Modal (Fitur 12) ───────────────────────────────────────────────
const showInvoiceModal = ref(false)
const selectedInvoice = ref(null)

function viewInvoice(inv) {
  selectedInvoice.value = inv
  showInvoiceModal.value = true
}

// ── Payment Upload ─────────────────────────────────────────────────────────
const payingInvoiceId = ref(null)
const paymentAmount = ref('')
const paymentProof = ref(null)
const paymentMsg = ref('')
const paymentSubmitting = ref(false)

// ── Payment History Filter (Fitur 13) ──────────────────────────────────────
const paymentFilter = ref('all')
const allPayments = computed(() => {
  const list = []
  for (const inv of invoices.value) {
    if (inv.payments && inv.payments.length) {
      for (const pay of inv.payments) {
        list.push({ ...pay, invoice: inv })
      }
    }
  }
  return list.sort((a, b) => b.id - a.id)
})

const filteredPayments = computed(() => {
  if (paymentFilter.value === 'all') return allPayments.value
  return allPayments.value.filter((p) => p.status === paymentFilter.value)
})

// ── Complaint Form ─────────────────────────────────────────────────────────
const title = ref('')
const description = ref('')
const complaintMsg = ref('')
const complaintSubmitting = ref(false)

// ── Profile Form (Fitur 10) ────────────────────────────────────────────────
const profileForm = ref({ name: '', phone: '', address: '' })
const profileSubmitting = ref(false)
const profileMsg = ref('')

function initProfileForm() {
  const u = auth.user
  if (u) {
    profileForm.value = {
      name: u.name || '',
      phone: u.tenant?.phone || '',
      address: u.tenant?.address || '',
    }
  }
}

async function updateProfile() {
  profileSubmitting.value = true
  profileMsg.value = ''
  try {
    const { data } = await api.patch('/my/profile', profileForm.value)
    if (data.user) {
      auth.user = data.user
      localStorage.setItem('kos_user', JSON.stringify(data.user))
    }
    profileMsg.value = 'Profil Anda berhasil diperbarui.'
    toast.success('Profil Anda berhasil diperbarui!')
  } catch (err) {
    const msg = err.response?.data?.message || 'Gagal memperbarui profil.'
    profileMsg.value = msg
    toast.error(msg)
  } finally {
    profileSubmitting.value = false
  }
}

// ─────────────────────────────────────────────────────────────────────────────
// Loaders & API Actions
// ─────────────────────────────────────────────────────────────────────────────
async function load() {
  loading.value = true
  error.value = ''
  try {
    const [dashboard, invoiceList, complaintList, announcementList] = await Promise.all([
      api.get('/my/dashboard'),
      api.get('/my/invoices'),
      api.get('/my/complaints'),
      api.get('/announcements').catch(() => ({ data: { data: [] } })),
      auth.fetchUser().catch(() => null),
    ])
    summary.value = dashboard.data
    invoices.value = invoiceList.data.data
    complaints.value = complaintList.data.data
    announcements.value = announcementList.data.data || []
    initProfileForm()
  } catch (e) {
    error.value = 'Gagal memuat data. Coba muat ulang halaman.'
  } finally {
    loading.value = false
  }
}

async function submitComplaint() {
  complaintSubmitting.value = true
  complaintMsg.value = ''
  try {
    await api.post('/complaints', { title: title.value, description: description.value })
    title.value = ''
    description.value = ''
    complaintMsg.value = 'success'
    toast.success('Keluhan Anda berhasil terkirim ke pengelola kos!')
    await load()
  } catch (e) {
    const msg = e.response?.data?.message || 'Gagal mengirim keluhan.'
    complaintMsg.value = msg
    toast.error(msg)
  } finally {
    complaintSubmitting.value = false
  }
}

async function submitPayment(invoice) {
  if (!paymentProof.value || !paymentAmount.value) {
    toast.warning('Silakan isi nominal dan pilih file bukti transfer.')
    return
  }
  paymentSubmitting.value = true
  paymentMsg.value = ''
  const form = new FormData()
  form.append('amount', paymentAmount.value)
  form.append('proof', paymentProof.value)
  try {
    await api.post(`/invoices/${invoice.id}/payments`, form, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    payingInvoiceId.value = null
    paymentAmount.value = ''
    paymentProof.value = null
    paymentMsg.value = 'success'
    toast.success('Bukti transfer berhasil dikirim! Pengelola akan segera memverifikasi.')
    await load()
  } catch (e) {
    const msg =
      e.response?.data?.message ||
      Object.values(e.response?.data?.errors || {}).flat()[0] ||
      'Gagal upload bukti transfer.'
    paymentMsg.value = msg
    toast.error(msg)
  } finally {
    paymentSubmitting.value = false
  }
}

function handleFileChange(e) {
  paymentProof.value = e.target.files[0] ?? null
}

function canPay(inv) {
  return inv.status === 'unpaid' || inv.status === 'rejected'
}

function statusLabel(s) {
  return { paid: 'Lunas', unpaid: 'Belum Bayar', pending: 'Menunggu Verifikasi', rejected: 'Ditolak' }[s] ?? s
}

function statusClass(s) {
  return (
    {
      paid: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300',
      approved: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300',
      unpaid: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
      pending: 'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300',
      rejected: 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
      new: 'bg-violet-100 text-violet-800 dark:bg-violet-900/40 dark:text-violet-300',
      in_progress: 'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300',
      completed: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300',
    }[s] ?? 'bg-stone-100 text-stone-700'
  )
}

function fmt(n) {
  return Number(n || 0).toLocaleString('id-ID')
}

function fmtDate(d) {
  if (!d) return '-'
  return new Date(d).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })
}

// Deep linking tab from notifications
watch(
  () => route.query.tab,
  (newTab) => {
    if (newTab && tabs.some((t) => t.id === newTab)) {
      activeTab.value = newTab
    }
  },
  { immediate: true }
)

onMounted(load)
</script>

<template>
  <section class="space-y-8">
    <!-- Header -->
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Dashboard Penghuni</h1>
        <p class="mt-1 text-sm text-stone-600 dark:text-zinc-400">
          Selamat datang, <strong>{{ auth.user?.name }}</strong>! Pantau tagihan kamar, pembayaran, dan informasi kos Anda.
        </p>
      </div>

      <!-- Quick Action: Ganti Password (Fitur 22) -->
      <button
        @click="showChangePassword = true"
        class="flex items-center gap-1.5 rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-xs font-semibold text-stone-700 shadow-sm hover:bg-stone-50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700 transition-colors self-start sm:self-auto"
      >
        <span>🔐</span> Ganti Password
      </button>
    </div>

    <!-- Error Banner -->
    <div v-if="error" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-900/50 dark:bg-red-950/40 dark:text-red-300">
      {{ error }}
    </div>

    <!-- ── PAPAN PENGUMUMAN PENGELOLA (Fitur 21) ── -->
    <div v-if="announcements.length" class="space-y-3">
      <div class="flex items-center justify-between">
        <h2 class="text-sm font-bold text-stone-700 dark:text-zinc-300 flex items-center gap-2">
          <span>📢</span> Pengumuman dari Pengelola Kos
        </h2>
      </div>

      <div class="grid gap-3 sm:grid-cols-2">
        <div
          v-for="a in announcements.slice(0, 4)"
          :key="a.id"
          class="rounded-2xl border p-4 shadow-sm transition-colors"
          :class="a.is_pinned
            ? 'border-emerald-300 bg-emerald-50/50 dark:border-emerald-900/60 dark:bg-emerald-950/20'
            : 'border-stone-200 bg-white dark:border-zinc-800 dark:bg-zinc-900'"
        >
          <div class="flex items-center gap-2">
            <span v-if="a.is_pinned" class="rounded bg-emerald-700 px-1.5 py-0.5 text-[9px] font-bold text-white uppercase">
              📌 Sematan
            </span>
            <span
              class="rounded px-2 py-0.5 text-[10px] font-bold uppercase"
              :class="{
                'bg-blue-100 text-blue-800 dark:bg-blue-950/60 dark:text-blue-300': a.category === 'info',
                'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300': a.category === 'warning',
                'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300': a.category === 'event',
              }"
            >
              {{ a.category }}
            </span>
            <span class="text-[11px] text-stone-400">{{ fmtDate(a.created_at) }}</span>
          </div>

          <h3 class="mt-2 text-sm font-bold text-stone-900 dark:text-zinc-100">{{ a.title }}</h3>
          <p class="mt-1 text-xs text-stone-600 dark:text-zinc-300 whitespace-pre-line leading-relaxed line-clamp-3">
            {{ a.content }}
          </p>
        </div>
      </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid gap-4 sm:grid-cols-2">
      <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 transition-colors">
        <div class="flex items-center justify-between">
          <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Tagihan Belum Lunas</p>
          <span class="rounded-full bg-amber-100 p-2 text-xs text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">💳</span>
        </div>
        <p class="mt-3 text-3xl font-extrabold tracking-tight" :class="summary.unpaid_invoices > 0 ? 'text-amber-600 dark:text-amber-400' : ''">
          {{ summary.unpaid_invoices }}
        </p>
      </div>

      <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 transition-colors">
        <div class="flex items-center justify-between">
          <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Keluhan Aktif</p>
          <span class="rounded-full bg-blue-100 p-2 text-xs text-blue-800 dark:bg-blue-950/60 dark:text-blue-300">🛠️</span>
        </div>
        <p class="mt-3 text-3xl font-extrabold tracking-tight text-blue-600 dark:text-blue-400">
          {{ summary.pending_complaints }}
        </p>
      </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="flex gap-2 overflow-x-auto border-b border-stone-200 pb-2 dark:border-zinc-800">
      <button
        v-for="t in tabs"
        :key="t.id"
        @click="activeTab = t.id"
        class="whitespace-nowrap rounded-xl px-4 py-2 text-sm font-semibold transition-all"
        :class="activeTab === t.id
          ? 'bg-emerald-700 text-white shadow-sm'
          : 'text-stone-600 hover:bg-stone-200/60 dark:text-zinc-400 dark:hover:bg-zinc-800'"
      >
        {{ t.label }}
      </button>
    </div>

    <!-- ─────── TAB 1: TAGIHAN SAYA (Fitur 4 & 12) ─────── -->
    <div v-if="activeTab === 'tagihan'" class="space-y-6">
      <div class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <div class="flex items-center justify-between border-b border-stone-100 pb-4 dark:border-zinc-800">
          <div>
            <h2 class="text-lg font-bold">Daftar Tagihan Sewa</h2>
            <p class="text-xs text-stone-500">Klik "Bayar" untuk mengunggah bukti transfer, atau "Lihat Kwitansi" untuk mencetak bukti invoice.</p>
          </div>
          <span class="text-xs text-stone-400">Total: {{ invoices.length }} tagihan</span>
        </div>

        <div v-if="!invoices.length" class="py-10 text-center text-sm text-stone-500">
          Belum ada tagihan sewa yang diterbitkan.
        </div>
        <div v-else class="mt-4 space-y-4">
          <div
            v-for="inv in invoices"
            :key="inv.id"
            class="rounded-2xl border border-stone-200/80 p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900/50"
          >
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
              <div class="space-y-1">
                <div class="flex items-center gap-2">
                  <span class="font-mono font-bold text-sm text-stone-800 dark:text-zinc-100">
                    {{ inv.invoice_number || `INV-${inv.id}` }}
                  </span>
                  <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="statusClass(inv.status)">
                    {{ statusLabel(inv.status) }}
                  </span>
                </div>
                <p class="text-base font-bold text-emerald-700 dark:text-emerald-400">
                  Rp {{ fmt(inv.amount) }}
                </p>
                <p class="text-xs text-stone-500">
                  Periode: <strong>{{ inv.billing_period }}</strong> · Jatuh tempo: <strong>{{ fmtDate(inv.due_date) }}</strong>
                </p>
              </div>

              <div class="flex flex-wrap items-center gap-2">
                <button
                  @click="viewInvoice(inv)"
                  class="flex items-center gap-1 rounded-xl border border-stone-300 px-3.5 py-2 text-xs font-semibold text-stone-700 hover:bg-stone-50 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800 transition-colors"
                >
                  🧾 Lihat Kwitansi
                </button>
                <button
                  v-if="canPay(inv)"
                  @click="payingInvoiceId = inv.id; paymentAmount = inv.amount; paymentMsg = ''"
                  class="flex items-center gap-1 rounded-xl bg-emerald-700 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-emerald-800 active:scale-95 transition-all"
                >
                  💳 Upload Bukti Bayar
                </button>
              </div>
            </div>

            <!-- Upload Panel -->
            <div v-if="payingInvoiceId === inv.id" class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50/60 p-5 dark:border-emerald-900/50 dark:bg-emerald-950/20">
              <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 mb-3">
                <h3 class="text-sm font-bold text-emerald-950 dark:text-emerald-300">Formulir Konfirmasi Pembayaran</h3>
                <span class="text-xs font-semibold text-emerald-700 dark:text-emerald-400">Total Tagihan: Rp {{ fmt(inv.amount) }}</span>
              </div>
              <p class="text-xs text-stone-600 dark:text-zinc-400 mb-3">
                Silakan transfer ke salah satu rekening resmi KosKita di bawah ini, lalu unggah bukti transfer Anda:
              </p>

              <!-- Bank Account Cards with 1-Click Copy -->
              <div class="mb-4 grid gap-2.5 sm:grid-cols-2">
                <!-- BCA Card -->
                <div class="flex items-center justify-between rounded-xl border border-emerald-200/80 bg-white p-3 dark:border-zinc-800 dark:bg-zinc-900 shadow-xs">
                  <div>
                    <div class="flex items-center gap-1.5">
                      <span class="rounded bg-blue-100 px-1.5 py-0.5 text-[10px] font-extrabold text-blue-700 dark:bg-blue-950 dark:text-blue-300">BCA</span>
                      <span class="text-xs font-bold text-stone-800 dark:text-zinc-200 font-mono tracking-wider">8290 1234 5678</span>
                    </div>
                    <p class="text-[11px] text-stone-500 dark:text-zinc-400 mt-0.5">a.n. KosKita Management</p>
                  </div>
                  <button
                    type="button"
                    @click="copyToClipboard('829012345678', 'BCA')"
                    class="rounded-lg border px-2.5 py-1 text-xs font-medium transition-all"
                    :class="copiedAcc === 'BCA' ? 'border-emerald-600 bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300' : 'border-stone-300 hover:bg-stone-100 text-stone-700 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800'"
                  >
                    {{ copiedAcc === 'BCA' ? 'Tersalin! ✓' : 'Salin' }}
                  </button>
                </div>

                <!-- Mandiri Card -->
                <div class="flex items-center justify-between rounded-xl border border-emerald-200/80 bg-white p-3 dark:border-zinc-800 dark:bg-zinc-900 shadow-xs">
                  <div>
                    <div class="flex items-center gap-1.5">
                      <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-extrabold text-amber-700 dark:bg-amber-950 dark:text-amber-300">MANDIRI</span>
                      <span class="text-xs font-bold text-stone-800 dark:text-zinc-200 font-mono tracking-wider">142 0098 7654 31</span>
                    </div>
                    <p class="text-[11px] text-stone-500 dark:text-zinc-400 mt-0.5">a.n. KosKita Management</p>
                  </div>
                  <button
                    type="button"
                    @click="copyToClipboard('1420098765431', 'Mandiri')"
                    class="rounded-lg border px-2.5 py-1 text-xs font-medium transition-all"
                    :class="copiedAcc === 'Mandiri' ? 'border-emerald-600 bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300' : 'border-stone-300 hover:bg-stone-100 text-stone-700 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800'"
                  >
                    {{ copiedAcc === 'Mandiri' ? 'Tersalin! ✓' : 'Salin' }}
                  </button>
                </div>
              </div>

              <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <label class="block">
                  <span class="mb-1 block text-xs font-semibold text-stone-700 dark:text-zinc-300">Nominal yang Ditransfer (Rp)</span>
                  <input v-model="paymentAmount" type="number" min="1" required class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800" />
                </label>
                <label class="block">
                  <span class="mb-1 block text-xs font-semibold text-stone-700 dark:text-zinc-300">File Bukti (JPG, PNG, atau PDF - maks 2MB)</span>
                  <input type="file" accept=".jpg,.jpeg,.png,.pdf" @change="handleFileChange" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800" />
                </label>
              </div>

              <div class="mt-4 flex gap-2">
                <button
                  @click="submitPayment(inv)"
                  :disabled="paymentSubmitting || !paymentProof"
                  class="rounded-xl bg-emerald-700 px-5 py-2 text-xs font-semibold text-white hover:bg-emerald-800 disabled:opacity-60 transition-colors"
                >
                  {{ paymentSubmitting ? 'Mengunggah...' : 'Kirim Bukti Pembayaran' }}
                </button>
                <button
                  @click="payingInvoiceId = null"
                  class="rounded-xl border border-stone-300 px-4 py-2 text-xs font-semibold hover:bg-stone-100 dark:border-zinc-700 dark:hover:bg-zinc-800"
                >
                  Batal
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ─────── TAB 2: RIWAYAT PEMBAYARAN KOMPREHENSIF (Fitur 13) ─────── -->
    <div v-if="activeTab === 'pembayaran'" class="space-y-6">
      <div class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-stone-100 pb-4 dark:border-zinc-800">
          <div>
            <h2 class="text-lg font-bold">Riwayat Transaksi Pembayaran</h2>
            <p class="text-xs text-stone-500">Histori seluruh pengajuan pembayaran dan status verifikasi oleh pengelola kos.</p>
          </div>

          <!-- Status Filters -->
          <div class="flex flex-wrap gap-1.5">
            <button
              v-for="flt in [
                { id: 'all', label: 'Semua' },
                { id: 'pending', label: 'Menunggu' },
                { id: 'approved', label: 'Disetujui' },
                { id: 'rejected', label: 'Ditolak' }
              ]"
              :key="flt.id"
              @click="paymentFilter = flt.id"
              class="rounded-lg px-3 py-1.5 text-xs font-semibold transition-all"
              :class="paymentFilter === flt.id
                ? 'bg-emerald-700 text-white'
                : 'border border-stone-200 text-stone-600 hover:bg-stone-50 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800'"
            >
              {{ flt.label }}
            </button>
          </div>
        </div>

        <div v-if="!filteredPayments.length" class="py-12 text-center text-sm text-stone-500">
          Tidak ada riwayat pembayaran yang sesuai.
        </div>
        <div v-else class="mt-4 divide-y divide-stone-100 dark:divide-zinc-800">
          <div
            v-for="pay in filteredPayments"
            :key="pay.id"
            class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
          >
            <div class="space-y-1">
              <div class="flex items-center gap-2">
                <span class="font-bold text-base text-stone-900 dark:text-zinc-100">
                  Rp {{ fmt(pay.amount) }}
                </span>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="statusClass(pay.status)">
                  {{ pay.status === 'approved' ? 'Disetujui' : (pay.status === 'pending' ? 'Menunggu Review' : 'Ditolak') }}
                </span>
              </div>
              <p class="text-xs text-stone-500">
                Untuk Periode: <strong>{{ pay.invoice?.billing_period || '-' }}</strong> · Invoice: #{{ pay.invoice_id }}
              </p>
              <p v-if="pay.rejection_reason" class="text-xs text-red-600 font-medium">
                Alasan Penolakan: {{ pay.rejection_reason }}
              </p>
              <p v-if="pay.reviewed_at" class="text-[11px] text-stone-400">
                Diverifikasi pada: {{ fmtDate(pay.reviewed_at) }}
              </p>
            </div>

            <div class="flex items-center gap-3">
              <a
                v-if="pay.proof_path"
                :href="`http://localhost:8000/storage/${pay.proof_path}`"
                target="_blank"
                class="flex items-center gap-1.5 rounded-lg border border-stone-300 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-stone-50 dark:border-zinc-700 dark:text-emerald-400 dark:hover:bg-zinc-800"
              >
                📎 Lihat Bukti Transfer
              </a>
              <button
                @click="viewInvoice(pay.invoice)"
                class="rounded-lg border border-stone-200 px-3 py-1.5 text-xs font-semibold hover:bg-stone-50 dark:border-zinc-800 dark:hover:bg-zinc-800"
              >
                🧾 Resi
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ─────── TAB 3: KELUHAN & BANTUAN (Fitur 7) ─────── -->
    <div v-if="activeTab === 'keluhan'" class="space-y-6">
      <div class="grid gap-6 lg:grid-cols-2">
        <!-- Complaint Form -->
        <form class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900" @submit.prevent="submitComplaint">
          <h2 class="text-lg font-bold">Ajukan Keluhan Baru</h2>
          <p class="mt-1 text-xs text-stone-500">Sampaikan kendala fasilitas seperti AC, air, listrik, atau Wi-Fi kepada pengelola kos.</p>

          <p v-if="complaintMsg === 'success'" class="mt-4 rounded-xl bg-emerald-50 p-3 text-sm font-semibold text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
            ✓ Keluhan berhasil dikirim. Pengelola akan segera menindaklanjutinya.
          </p>
          <p v-else-if="complaintMsg" class="mt-4 text-sm text-red-600">{{ complaintMsg }}</p>

          <div class="mt-4 space-y-4">
            <label class="block">
              <span class="mb-1 block text-xs font-semibold">Judul Keluhan</span>
              <input v-model="title" required class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2.5 text-sm dark:border-zinc-700 dark:bg-zinc-800" placeholder="Contoh: AC Kamar Meneteskan Air" />
            </label>
            <label class="block">
              <span class="mb-1 block text-xs font-semibold">Deskripsi Masalah</span>
              <textarea v-model="description" required rows="4" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2.5 text-sm dark:border-zinc-700 dark:bg-zinc-800" placeholder="Jelaskan detail kendala yang dialami..."></textarea>
            </label>
            <button :disabled="complaintSubmitting" class="w-full rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800 disabled:opacity-60 transition-colors">
              {{ complaintSubmitting ? 'Mengirim...' : 'Kirim Keluhan' }}
            </button>
          </div>
        </form>

        <!-- Complaint List -->
        <div class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
          <h2 class="text-lg font-bold">Riwayat Keluhan Saya</h2>
          <p class="mt-1 text-xs text-stone-500">Pantau proses penanganan keluhan Anda.</p>

          <div v-if="!complaints.length" class="py-10 text-center text-sm text-stone-500">
            Belum ada keluhan yang diajukan.
          </div>
          <div v-else class="mt-4 space-y-3 max-h-[500px] overflow-y-auto">
            <div v-for="c in complaints" :key="c.id" class="rounded-xl border border-stone-100 p-4 dark:border-zinc-800">
              <div class="flex items-start justify-between gap-2">
                <div>
                  <p class="font-bold text-sm">{{ c.title }}</p>
                  <p class="mt-1 text-xs text-stone-600 dark:text-zinc-300">{{ c.description }}</p>
                  <p class="mt-2 text-[11px] text-stone-400">{{ fmtDate(c.created_at) }}</p>
                </div>
                <span class="rounded-full px-2.5 py-1 text-xs font-semibold shrink-0" :class="statusClass(c.status)">
                  {{ c.status }}
                </span>
              </div>

              <!-- Admin response -->
              <div v-if="c.admin_response" class="mt-3 rounded-lg bg-emerald-50/60 p-3 text-xs dark:bg-zinc-800">
                <span class="font-bold text-emerald-800 dark:text-emerald-400">Tanggapan Admin:</span>
                <p class="mt-0.5 text-stone-700 dark:text-zinc-200">{{ c.admin_response }}</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ─────── TAB 4: PROFIL PENGHUNI & KEAMANAN (Fitur 10 & 22) ─────── -->
    <div v-if="activeTab === 'profil'" class="space-y-6">
      <div class="grid gap-6 lg:grid-cols-3">
        <!-- Active Room Info Card -->
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-6 shadow-sm dark:border-emerald-950 dark:bg-emerald-950/20 lg:col-span-1">
          <div class="flex items-center gap-3">
            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-700 text-xl font-bold text-white shadow-sm">
              🚪
            </div>
            <div>
              <span class="text-xs font-bold text-emerald-800 dark:text-emerald-300 uppercase tracking-wider">Kamar Anda</span>
              <h3 class="text-2xl font-black text-stone-900 dark:text-zinc-100">
                {{ auth.user?.tenant?.active_occupancy?.room?.number || 'Belum Ditugaskan' }}
              </h3>
            </div>
          </div>

          <div class="mt-6 space-y-3 text-xs">
            <div class="flex justify-between border-b border-emerald-200/60 pb-2 dark:border-emerald-900/50">
              <span class="text-stone-500 dark:text-zinc-400">Tipe Kamar:</span>
              <span class="font-bold text-stone-800 dark:text-zinc-200">
                {{ auth.user?.tenant?.active_occupancy?.room?.type || '-' }}
              </span>
            </div>
            <div class="flex justify-between border-b border-emerald-200/60 pb-2 dark:border-emerald-900/50">
              <span class="text-stone-500 dark:text-zinc-400">Biaya Sewa / Bulan:</span>
              <span class="font-bold text-emerald-700 dark:text-emerald-400">
                Rp {{ fmt(auth.user?.tenant?.active_occupancy?.room?.monthly_price) }}
              </span>
            </div>
            <div class="flex justify-between border-b border-emerald-200/60 pb-2 dark:border-emerald-900/50">
              <span class="text-stone-500 dark:text-zinc-400">Mulai Check-in:</span>
              <span class="font-bold text-stone-800 dark:text-zinc-200">
                {{ fmtDate(auth.user?.tenant?.active_occupancy?.check_in_date) }}
              </span>
            </div>
            <div class="pt-2">
              <span class="text-stone-500 dark:text-zinc-400 block mb-1">Fasilitas Kamar:</span>
              <p class="font-medium text-stone-700 dark:text-zinc-300">
                {{ auth.user?.tenant?.active_occupancy?.room?.facilities || 'Kasur, Lemari, Wi-Fi' }}
              </p>
            </div>
          </div>
        </div>

        <!-- Personal Details & Security Form -->
        <div class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 lg:col-span-2 space-y-6">
          <div>
            <h2 class="text-lg font-bold">Informasi Akun & Kontak Penghuni</h2>
            <p class="mt-1 text-xs text-stone-500">Perbarui data kontak agar pengelola kos dapat menghubungi Anda dengan mudah.</p>

            <p v-if="profileMsg" class="mt-4 rounded-xl p-3 text-sm font-semibold" :class="profileMsg.includes('berhasil') ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300' : 'bg-red-50 text-red-700'">
              {{ profileMsg }}
            </p>

            <form @submit.prevent="updateProfile" class="mt-5 space-y-4">
              <div class="grid gap-4 sm:grid-cols-2">
                <label class="block">
                  <span class="mb-1 block text-xs font-semibold">Nama Lengkap</span>
                  <input v-model="profileForm.name" required class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2.5 text-sm dark:border-zinc-700 dark:bg-zinc-800" />
                </label>

                <label class="block">
                  <span class="mb-1 block text-xs font-semibold">Email Akun</span>
                  <input :value="auth.user?.email" disabled class="w-full rounded-lg border border-stone-200 bg-stone-100 px-3 py-2.5 text-sm text-stone-500 dark:border-zinc-800 dark:bg-zinc-800/50" />
                </label>
              </div>

              <div class="grid gap-4 sm:grid-cols-2">
                <label class="block">
                  <span class="mb-1 block text-xs font-semibold">No. KTP / NIK</span>
                  <input :value="auth.user?.tenant?.identity_number || '-'" disabled class="w-full rounded-lg border border-stone-200 bg-stone-100 px-3 py-2.5 text-sm text-stone-500 dark:border-zinc-800 dark:bg-zinc-800/50" />
                </label>

                <label class="block">
                  <span class="mb-1 block text-xs font-semibold">No. Telepon / WhatsApp</span>
                  <input v-model="profileForm.phone" placeholder="Contoh: 08123456789" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2.5 text-sm dark:border-zinc-700 dark:bg-zinc-800" />
                </label>
              </div>

              <label class="block">
                <span class="mb-1 block text-xs font-semibold">Alamat Asal Sesuai KTP</span>
                <textarea v-model="profileForm.address" rows="3" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2.5 text-sm dark:border-zinc-700 dark:bg-zinc-800" placeholder="Alamat asal penghuni..."></textarea>
              </label>

              <button :disabled="profileSubmitting" class="rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800 disabled:opacity-60 transition-colors">
                {{ profileSubmitting ? 'Menyimpan...' : 'Simpan Perubahan Profil' }}
              </button>
            </form>
          </div>

          <!-- 🔐 Security / Password Card (Fitur 22) -->
          <div class="border-t border-stone-100 pt-6 dark:border-zinc-800">
            <h3 class="text-sm font-bold">Keamanan Akun</h3>
            <p class="mt-0.5 text-xs text-stone-500">Perbarui kata sandi secara berkala untuk menjaga keamanan akun Anda.</p>
            <button
              @click="showChangePassword = true"
              class="mt-3 flex items-center gap-1.5 rounded-xl border border-stone-300 px-4 py-2 text-xs font-semibold text-stone-700 hover:bg-stone-50 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800 transition-colors"
            >
              <span>🔑</span> Ubah Kata Sandi Akun
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- ── INVOICE MODAL (Fitur 12) ── -->
    <InvoiceModal :invoice="selectedInvoice" :show="showInvoiceModal" @close="showInvoiceModal = false" />

    <!-- ── CHANGE PASSWORD MODAL (Fitur 22) ── -->
    <ChangePasswordModal :show="showChangePassword" @close="showChangePassword = false" />
  </section>
</template>
