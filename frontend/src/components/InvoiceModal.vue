<script setup>
import { computed, ref } from 'vue'
import { useToastStore } from '../stores/toast'

const toast = useToastStore()

const props = defineProps({
  invoice: {
    type: Object,
    default: null,
  },
  show: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['close'])

function fmt(n) {
  return Number(n || 0).toLocaleString('id-ID')
}

function fmtDate(d) {
  if (!d) return '-'
  return new Date(d).toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  })
}

const statusBadge = computed(() => {
  const s = props.invoice?.status
  if (s === 'paid') return { label: 'LUNAS', bg: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 border-emerald-300' }
  if (s === 'pending') return { label: 'MENUNGGU VERIFIKASI', bg: 'bg-blue-100 text-blue-800 dark:bg-blue-950/60 dark:text-blue-300 border-blue-300' }
  if (s === 'rejected') return { label: 'PEMBAYARAN DITOLAK', bg: 'bg-red-100 text-red-800 dark:bg-red-950/60 dark:text-red-300 border-red-300' }
  return { label: 'BELUM DIBAYAR', bg: 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 border-amber-300' }
})

const copiedBank = ref('')

function copyAccountNumber(accountNumber, bankName) {
  navigator.clipboard.writeText(accountNumber)
  copiedBank.value = bankName
  toast.info(`No. rekening ${bankName} (${accountNumber}) berhasil disalin!`)
  setTimeout(() => {
    copiedBank.value = ''
  }, 2000)
}

function printInvoice() {
  window.print()
}
</script>

<template>
  <Teleport to="body">
    <div v-if="show && invoice" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <!-- Backdrop -->
      <div class="fixed inset-0 bg-black/60 backdrop-blur-sm transition-opacity" @click="emit('close')"></div>

      <!-- Modal Card -->
      <div class="printable-invoice relative max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl dark:bg-zinc-900 dark:text-zinc-100 sm:p-8">
        
        <!-- Action Buttons (hidden during print) -->
        <div class="no-print mb-6 flex items-center justify-between border-b border-stone-200 pb-4 dark:border-zinc-800">
          <div class="flex items-center gap-2">
            <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">
              Kwitansi Resmi
            </span>
          </div>
          <div class="flex items-center gap-2">
            <button
              @click="printInvoice"
              class="flex items-center gap-1.5 rounded-lg bg-emerald-700 px-3.5 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-emerald-800 active:scale-95 transition-all"
            >
              <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
              </svg>
              Cetak / Simpan PDF
            </button>
            <button
              @click="emit('close')"
              class="rounded-lg p-1.5 text-stone-400 hover:bg-stone-100 hover:text-stone-700 dark:hover:bg-zinc-800 dark:hover:text-zinc-200 transition-colors"
            >
              ✕
            </button>
          </div>
        </div>

        <!-- Invoice Printable Area -->
        <div class="space-y-6">
          <!-- Header Kop Kos -->
          <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 border-b border-stone-100 pb-6 dark:border-zinc-800">
            <div>
              <div class="flex items-center gap-2">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-700 font-bold text-white">
                  K
                </div>
                <h1 class="text-2xl font-black tracking-tight text-emerald-800 dark:text-emerald-400">KosKita</h1>
              </div>
              <p class="mt-2 text-xs text-stone-500 dark:text-zinc-400">
                Sistem Manajemen Hunian Kos Modern & Nyaman<br />
                Jl. Cendrawasih No. 12, Sukolilo, Surabaya<br />
                WhatsApp: +62 812-3456-7890 · Email: info@koskita.com
              </p>
            </div>

            <div class="text-left sm:text-right">
              <span class="text-xs uppercase tracking-wider text-stone-400 font-semibold">Bukti Tagihan</span>
              <p class="text-xl font-bold font-mono tracking-tight mt-0.5">
                {{ invoice.invoice_number || `INV-${invoice.id}` }}
              </p>
              <div class="mt-2 inline-block rounded-full border px-3 py-1 text-xs font-bold" :class="statusBadge.bg">
                {{ statusBadge.label }}
              </div>
            </div>
          </div>

          <!-- Metadata Grid -->
          <div class="grid grid-cols-2 gap-4 rounded-xl bg-stone-50 p-4 text-xs dark:bg-zinc-800/60 sm:grid-cols-4">
            <div>
              <p class="text-stone-400">Periode Tagihan</p>
              <p class="mt-1 font-semibold text-sm">{{ invoice.billing_period }}</p>
            </div>
            <div>
              <p class="text-stone-400">Jatuh Tempo</p>
              <p class="mt-1 font-semibold text-sm">{{ fmtDate(invoice.due_date) }}</p>
            </div>
            <div>
              <p class="text-stone-400">Penyewa</p>
              <p class="mt-1 font-semibold text-sm">{{ invoice.tenant?.user?.name || '-' }}</p>
            </div>
            <div>
              <p class="text-stone-400">Kamar</p>
              <p class="mt-1 font-semibold text-sm text-emerald-700 dark:text-emerald-400">
                {{ invoice.tenant?.active_occupancy?.room?.number ? `Kamar ${invoice.tenant.active_occupancy.room.number}` : '-' }}
              </p>
            </div>
          </div>

          <!-- Line Items Table -->
          <div class="overflow-hidden rounded-xl border border-stone-200 dark:border-zinc-800">
            <table class="w-full text-left text-sm">
              <thead class="bg-stone-50 text-xs uppercase text-stone-500 dark:bg-zinc-800/80 dark:text-zinc-400">
                <tr>
                  <th class="px-4 py-3">Deskripsi Tagihan</th>
                  <th class="px-4 py-3 text-center">Periode</th>
                  <th class="px-4 py-3 text-right">Nominal</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-stone-100 dark:divide-zinc-800">
                <tr>
                  <td class="px-4 py-3.5">
                    <p class="font-medium">Sewa Kamar Kost</p>
                    <p class="text-xs text-stone-500 dark:text-zinc-400">
                      Termasuk fasilitas kamar, listrik, air, dan Wi-Fi
                    </p>
                  </td>
                  <td class="px-4 py-3.5 text-center font-mono text-xs">
                    {{ invoice.billing_period }}
                  </td>
                  <td class="px-4 py-3.5 text-right font-semibold">
                    Rp {{ fmt(invoice.amount) }}
                  </td>
                </tr>
              </tbody>
              <tfoot class="bg-stone-50/80 dark:bg-zinc-800/40">
                <tr class="border-t border-stone-200 dark:border-zinc-800 font-bold text-base">
                  <td colspan="2" class="px-4 py-3 text-right">TOTAL TAGIHAN:</td>
                  <td class="px-4 py-3 text-right text-emerald-700 dark:text-emerald-400">
                    Rp {{ fmt(invoice.amount) }}
                  </td>
                </tr>
              </tfoot>
            </table>
          </div>

          <!-- Payment History in Invoice -->
          <div v-if="invoice.payments && invoice.payments.length" class="space-y-2">
            <p class="text-xs font-semibold uppercase tracking-wider text-stone-400">Riwayat Pembayaran Terkait</p>
            <div class="space-y-2">
              <div
                v-for="pay in invoice.payments"
                :key="pay.id"
                class="flex items-center justify-between rounded-lg border border-stone-100 bg-stone-50/50 px-3.5 py-2 text-xs dark:border-zinc-800 dark:bg-zinc-800/40"
              >
                <div>
                  <span class="font-semibold">Rp {{ fmt(pay.amount) }}</span>
                  <span class="ml-2 text-stone-400">Status: {{ pay.status }}</span>
                  <p v-if="pay.rejection_reason" class="text-red-600 mt-0.5">Alasan tolak: {{ pay.rejection_reason }}</p>
                </div>
                <div class="text-right text-stone-500">
                  <span>{{ fmtDate(pay.reviewed_at) }}</span>
                </div>
              </div>
            </div>
          </div>

          <!-- Payment Instructions -->
          <div class="rounded-xl border border-dashed border-stone-300 p-4 text-xs text-stone-500 dark:border-zinc-700 dark:text-zinc-400">
            <p class="font-semibold text-stone-700 dark:text-zinc-200 mb-1">Informasi Rekening Pembayaran:</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 mt-2">
              <div class="rounded-lg bg-stone-100 p-2.5 dark:bg-zinc-800 flex items-center justify-between">
                <div>
                  <p class="text-[10px] text-stone-400 uppercase font-semibold">Bank BCA</p>
                  <p class="font-mono font-bold text-sm text-stone-900 dark:text-zinc-100">8290-1234-5678</p>
                  <p class="text-[11px] text-stone-500">a.n. Pengelola KosKita</p>
                </div>
                <button
                  type="button"
                  @click="copyAccountNumber('829012345678', 'bca')"
                  class="rounded-lg border px-2.5 py-1 text-[11px] font-semibold transition-all"
                  :class="copiedBank === 'bca'
                    ? 'border-emerald-500 bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                    : 'border-stone-300 text-stone-600 hover:bg-white dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-700'"
                >
                  {{ copiedBank === 'bca' ? 'Tersalin! ✓' : 'Salin' }}
                </button>
              </div>

              <div class="rounded-lg bg-stone-100 p-2.5 dark:bg-zinc-800 flex items-center justify-between">
                <div>
                  <p class="text-[10px] text-stone-400 uppercase font-semibold">Bank Mandiri</p>
                  <p class="font-mono font-bold text-sm text-stone-900 dark:text-zinc-100">142-00-9876543-1</p>
                  <p class="text-[11px] text-stone-500">a.n. Pengelola KosKita</p>
                </div>
                <button
                  type="button"
                  @click="copyAccountNumber('1420098765431', 'mandiri')"
                  class="rounded-lg border px-2.5 py-1 text-[11px] font-semibold transition-all"
                  :class="copiedBank === 'mandiri'
                    ? 'border-emerald-500 bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                    : 'border-stone-300 text-stone-600 hover:bg-white dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-700'"
                >
                  {{ copiedBank === 'mandiri' ? 'Tersalin! ✓' : 'Salin' }}
                </button>
              </div>
            </div>
            <p class="mt-3 text-[11px]">
              * Harap unggah bukti transfer melalui halaman Dashboard Penghuni setelah melakukan transaksi.
            </p>
          </div>

          <!-- Footer Stamp / Signature -->
          <div class="flex items-center justify-between border-t border-stone-100 pt-4 text-xs text-stone-400 dark:border-zinc-800">
            <p>Dokumen ini diterbitkan secara otomatis dan sah oleh sistem KosKita.</p>
            <p class="font-mono">KosKita-{{ invoice.id }}</p>
          </div>
        </div>

      </div>
    </div>
  </Teleport>
</template>

<style>
@media print {
  body * {
    visibility: hidden;
  }
  .printable-invoice,
  .printable-invoice * {
    visibility: visible;
  }
  .printable-invoice {
    position: absolute;
    left: 0;
    top: 0;
    width: 100%;
    max-width: 100% !important;
    padding: 20px !important;
    box-shadow: none !important;
    background: white !important;
    color: black !important;
  }
  .no-print {
    display: none !important;
  }
}
</style>
