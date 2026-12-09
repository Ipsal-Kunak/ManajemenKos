<script setup>
import { onMounted, ref, computed, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useToastStore } from '../stores/toast'
import api from '../services/api'
import InvoiceModal from '../components/InvoiceModal.vue'
import ChangePasswordModal from '../components/ChangePasswordModal.vue'

const route = useRoute()
const toast = useToastStore()

// ── Navigation ─────────────────────────────────────────────────────────────
const activeTab = ref('kamar')
const tabs = [
  { id: 'kamar', label: 'Kamar' },
  { id: 'penghuni', label: 'Penghuni' },
  { id: 'pengumuman', label: 'Pengumuman' },
  { id: 'tagihan', label: 'Tagihan' },
  { id: 'pembayaran', label: 'Pembayaran' },
  { id: 'booking', label: 'Booking' },
  { id: 'keluhan', label: 'Keluhan' },
  { id: 'laporan', label: 'Laporan' },
]

// ── Security / Password Modal (Fitur 22) ────────────────────────────────────
const showChangePassword = ref(false)

// ── Stats ───────────────────────────────────────────────────────────────────
const stats = ref({ rooms: 0, occupied: 0, overdue: 0, pending_complaints: 0 })

// ── Kamar & CRUD Kamar & Foto (Fitur 14 & 20) ────────────────────────────────
const rooms = ref([])
const tenants = ref([])
const roomsLoading = ref(false)
const checkInForm = ref({ room_id: '', tenant_id: '', check_in_date: new Date().toISOString().slice(0, 10) })
const checkInSubmitting = ref(false)

// Room Modal (Create & Edit with Photo)
const showRoomModal = ref(false)
const isEditingRoom = ref(false)
const roomForm = ref({
  id: null,
  number: '',
  type: 'Standar',
  monthly_price: '',
  facilities: '',
  status: 'available',
  image: null,
  image_preview: null,
})
const roomSubmitting = ref(false)
const roomError = ref('')
const deletingRoomId = ref(null)

// Check-Out Modal (Fitur 17)
const showCheckOutModal = ref(false)
const checkOutTargetRoom = ref(null)
const checkOutDate = ref(new Date().toISOString().slice(0, 10))
const checkOutSubmitting = ref(false)
const checkOutError = ref('')

function handleRoomImageChange(e) {
  const file = e.target.files[0]
  if (file) {
    roomForm.value.image = file
    roomForm.value.image_preview = URL.createObjectURL(file)
  }
}

function openCreateRoom() {
  isEditingRoom.value = false
  roomForm.value = {
    id: null,
    number: '',
    type: 'Standar',
    monthly_price: '',
    facilities: '',
    status: 'available',
    image: null,
    image_preview: null,
  }
  roomError.value = ''
  showRoomModal.value = true
}

function openEditRoom(room) {
  isEditingRoom.value = true
  roomForm.value = {
    id: room.id,
    number: room.number,
    type: room.type,
    monthly_price: room.monthly_price,
    facilities: room.facilities || '',
    status: room.status,
    image: null,
    image_preview: room.image_path ? `http://localhost:8000/storage/${room.image_path}` : null,
  }
  roomError.value = ''
  showRoomModal.value = true
}

function closeRoomModal() {
  showRoomModal.value = false
}

async function saveRoom() {
  roomSubmitting.value = true
  roomError.value = ''

  const formData = new FormData()
  formData.append('number', roomForm.value.number)
  formData.append('type', roomForm.value.type)
  formData.append('monthly_price', roomForm.value.monthly_price)
  if (roomForm.value.facilities) formData.append('facilities', roomForm.value.facilities)
  formData.append('status', roomForm.value.status)
  if (roomForm.value.image) formData.append('image', roomForm.value.image)

  try {
    if (isEditingRoom.value) {
      // Laravel handles multipart PUT with _method=PUT
      formData.append('_method', 'PUT')
      await api.post(`/rooms/${roomForm.value.id}`, formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      })
    } else {
      await api.post('/rooms', formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      })
    }
    showRoomModal.value = false
    await Promise.all([loadKamar(), loadStats()])
  } catch (err) {
    roomError.value =
      Object.values(err.response?.data?.errors || {}).flat()[0] ||
      err.response?.data?.message ||
      'Gagal menyimpan data kamar.'
  } finally {
    roomSubmitting.value = false
  }
}

async function confirmDeleteRoom(room) {
  if (room.active_occupancy) {
    toast.warning('Kamar yang sedang dihuni tidak dapat dihapus. Lakukan check-out terlebih dahulu.')
    return
  }
  if (!confirm(`Apakah Anda yakin ingin menghapus Kamar ${room.number}?`)) return

  deletingRoomId.value = room.id
  try {
    await api.delete(`/rooms/${room.id}`)
    toast.success(`Kamar ${room.number} berhasil dihapus.`)
    await Promise.all([loadKamar(), loadStats()])
  } catch (err) {
    toast.error(err.response?.data?.message || 'Gagal menghapus kamar.')
  } finally {
    deletingRoomId.value = null
  }
}

function openCheckOutDialog(room) {
  checkOutTargetRoom.value = room
  checkOutDate.value = new Date().toISOString().slice(0, 10)
  checkOutError.value = ''
  showCheckOutModal.value = true
}

async function processCheckOut() {
  const occ = checkOutTargetRoom.value?.active_occupancy
  if (!occ) return

  checkOutSubmitting.value = true
  checkOutError.value = ''
  try {
    await api.patch(`/occupancies/${occ.id}/check-out`, {
      check_out_date: checkOutDate.value,
    })
    showCheckOutModal.value = false
    await Promise.all([loadKamar(), loadStats()])
  } catch (err) {
    checkOutError.value =
      Object.values(err.response?.data?.errors || {}).flat()[0] ||
      err.response?.data?.message ||
      'Gagal melakukan proses check-out.'
  } finally {
    checkOutSubmitting.value = false
  }
}

// ── CRUD Penghuni / Tenant (Fitur 18) ────────────────────────────────────────
const tenantsLoading = ref(false)
const tenantSearch = ref('')
const showTenantModal = ref(false)
const isEditingTenant = ref(false)
const tenantForm = ref({ id: null, name: '', email: '', password: '', identity_number: '', phone: '', address: '' })
const tenantSubmitting = ref(false)
const tenantError = ref('')
const deletingTenantId = ref(null)

const filteredTenants = computed(() => {
  if (!tenantSearch.value.trim()) return tenants.value
  const q = tenantSearch.value.toLowerCase()
  return tenants.value.filter(
    (t) =>
      t.user?.name?.toLowerCase().includes(q) ||
      t.user?.email?.toLowerCase().includes(q) ||
      t.identity_number?.toLowerCase().includes(q) ||
      t.phone?.includes(q)
  )
})

function openCreateTenant() {
  isEditingTenant.value = false
  tenantForm.value = { id: null, name: '', email: '', password: '', identity_number: '', phone: '', address: '' }
  tenantError.value = ''
  showTenantModal.value = true
}

function openEditTenant(t) {
  isEditingTenant.value = true
  tenantForm.value = {
    id: t.id,
    name: t.user?.name || '',
    email: t.user?.email || '',
    password: '',
    identity_number: t.identity_number || '',
    phone: t.phone || '',
    address: t.address || '',
  }
  tenantError.value = ''
  showTenantModal.value = true
}

function closeTenantModal() {
  showTenantModal.value = false
}

async function saveTenant() {
  tenantSubmitting.value = true
  tenantError.value = ''
  try {
    if (isEditingTenant.value) {
      const payload = {
        name: tenantForm.value.name,
        email: tenantForm.value.email,
        identity_number: tenantForm.value.identity_number,
        phone: tenantForm.value.phone,
        address: tenantForm.value.address,
      }
      if (tenantForm.value.password) {
        payload.password = tenantForm.value.password
      }
      await api.put(`/tenants/${tenantForm.value.id}`, payload)
    } else {
      await api.post('/tenants', tenantForm.value)
    }
    showTenantModal.value = false
    await Promise.all([loadPenghuni(), loadKamar()])
  } catch (err) {
    tenantError.value =
      Object.values(err.response?.data?.errors || {}).flat()[0] ||
      err.response?.data?.message ||
      'Gagal menyimpan data penghuni.'
  } finally {
    tenantSubmitting.value = false
  }
}

async function confirmDeleteTenant(t) {
  if (t.active_occupancy) {
    toast.warning('Penghuni ini masih menempati kamar. Lakukan check-out terlebih dahulu sebelum menghapus data penghuni.')
    return
  }
  if (!confirm(`Apakah Anda yakin ingin menghapus data penghuni "${t.user?.name}"?`)) return

  deletingTenantId.value = t.id
  try {
    await api.delete(`/tenants/${t.id}`)
    toast.success(`Data penghuni "${t.user?.name}" berhasil dihapus.`)
    await Promise.all([loadPenghuni(), loadKamar()])
  } catch (err) {
    toast.error(err.response?.data?.message || 'Gagal menghapus penghuni.')
  } finally {
    deletingTenantId.value = null
  }
}

// ── Papan Pengumuman Kos (Fitur 21) ─────────────────────────────────────────
const announcements = ref([])
const announcementsLoading = ref(false)
const showAnnouncementModal = ref(false)
const isEditingAnnouncement = ref(false)
const announcementForm = ref({ id: null, title: '', content: '', category: 'info', is_pinned: false })
const announcementSubmitting = ref(false)
const announcementError = ref('')
const deletingAnnouncementId = ref(null)

async function loadPengumuman() {
  announcementsLoading.value = true
  try {
    const res = await api.get('/announcements')
    announcements.value = res.data.data
  } catch {} finally {
    announcementsLoading.value = false
  }
}

function openCreateAnnouncement() {
  isEditingAnnouncement.value = false
  announcementForm.value = { id: null, title: '', content: '', category: 'info', is_pinned: false }
  announcementError.value = ''
  showAnnouncementModal.value = true
}

function openEditAnnouncement(a) {
  isEditingAnnouncement.value = true
  announcementForm.value = {
    id: a.id,
    title: a.title,
    content: a.content,
    category: a.category,
    is_pinned: Boolean(a.is_pinned),
  }
  announcementError.value = ''
  showAnnouncementModal.value = true
}

function closeAnnouncementModal() {
  showAnnouncementModal.value = false
}

async function saveAnnouncement() {
  announcementSubmitting.value = true
  announcementError.value = ''
  try {
    if (isEditingAnnouncement.value) {
      await api.put(`/announcements/${announcementForm.value.id}`, announcementForm.value)
    } else {
      await api.post('/announcements', announcementForm.value)
    }
    showAnnouncementModal.value = false
    await loadPengumuman()
  } catch (err) {
    announcementError.value =
      Object.values(err.response?.data?.errors || {}).flat()[0] ||
      err.response?.data?.message ||
      'Gagal menyimpan pengumuman.'
  } finally {
    announcementSubmitting.value = false
  }
}

async function confirmDeleteAnnouncement(a) {
  if (!confirm(`Hapus pengumuman "${a.title}"?`)) return
  deletingAnnouncementId.value = a.id
  try {
    await api.delete(`/announcements/${a.id}`)
    toast.success(`Pengumuman "${a.title}" berhasil dihapus.`)
    await loadPengumuman()
  } catch (err) {
    toast.error(err.response?.data?.message || 'Gagal menghapus pengumuman.')
  } finally {
    deletingAnnouncementId.value = null
  }
}

// ── Tagihan, Invoice Modal & WhatsApp Reminder (Fitur 16) ───────────────────
const invoices = ref([])
const invoicesLoading = ref(false)
const generatePeriod = ref(new Date().toISOString().slice(0, 7))
const generateLoading = ref(false)
const generateMsg = ref('')

// Kwitansi / Invoice Modal
const showInvoiceModal = ref(false)
const selectedInvoice = ref(null)

function viewInvoice(inv) {
  selectedInvoice.value = inv
  showInvoiceModal.value = true
}

// WhatsApp Reminder Generator (Fitur 16)
function sendWhatsAppReminder(inv) {
  const rawPhone = inv.tenant?.phone || ''
  if (!rawPhone) {
    toast.warning('Nomor telepon/WhatsApp penghuni tidak ditemukan pada tagihan ini.')
    return
  }

  let phone = rawPhone.replace(/\D/g, '')
  if (phone.startsWith('0')) {
    phone = '62' + phone.slice(1)
  } else if (phone.startsWith('8')) {
    phone = '62' + phone
  }

  const tenantName = inv.tenant?.user?.name || 'Kak'
  const roomNum = inv.tenant?.active_occupancy?.room?.number ? `Kamar ${inv.tenant.active_occupancy.room.number}` : 'Kamar Kos'
  const period = inv.billing_period || '-'
  const amount = fmt(inv.amount)
  const dueDate = inv.due_date ? fmtDate(inv.due_date) : '-'
  const invNum = inv.invoice_number || `INV-${inv.id}`

  const text = `Halo ${tenantName}, kami dari pengelola KosKita ingin mengingatkan tagihan sewa kos Anda:

📋 *No. Invoice:* ${invNum}
🚪 *Unit:* ${roomNum}
📅 *Periode:* ${period}
💰 *Total Tagihan:* Rp ${amount}
⏰ *Jatuh Tempo:* ${dueDate}

*Pembayaran dapat ditransfer melalui:*
• Bank BCA: 8290-1234-5678 (a.n. KosKita)
• Bank Mandiri: 142-00-9876543-1 (a.n. KosKita)

Setelah transfer, mohon unggah bukti pembayaran melalui website Dashboard Penghuni KosKita agar dapat diverifikasi oleh admin.

Terima kasih banyak atas kerjasamanya! 🙏`

  const url = `https://wa.me/${phone}?text=${encodeURIComponent(text)}`
  window.open(url, '_blank')
}

// ── Pembayaran ───────────────────────────────────────────────────────────────
const payments = ref([])
const paymentsLoading = ref(false)
const reviewingId = ref(null)
const rejectionReason = ref('')

// ── Booking ──────────────────────────────────────────────────────────────────
const bookings = ref([])
const bookingsLoading = ref(false)
const bookingReviewingId = ref(null)

// ── Keluhan ──────────────────────────────────────────────────────────────────
const complaints = ref([])
const complaintsLoading = ref(false)
const respondingId = ref(null)
const adminResponse = ref('')
const complaintStatus = ref('in_progress')

// ── Laporan ──────────────────────────────────────────────────────────────────
const report = ref(null)
const reportPeriod = ref(new Date().toISOString().slice(0, 7))
const reportLoading = ref(false)

// ── Error ────────────────────────────────────────────────────────────────────
const error = ref('')

// ── Export CSV Helpers (Fitur 11) ───────────────────────────────────────────
function downloadCsv(content, filename) {
  const blob = new Blob(['\uFEFF' + content], { type: 'text/csv;charset=utf-8;' })
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.setAttribute('href', url)
  link.setAttribute('download', filename)
  document.body.appendChild(link)
  link.click()
  document.body.removeChild(link)
  URL.revokeObjectURL(url)
}

function exportInvoicesCsv() {
  if (!invoices.value.length) {
    toast.warning('Tidak ada data tagihan untuk diexport.')
    return
  }
  const headers = ['No. Invoice', 'Periode', 'Nama Penghuni', 'Kamar', 'Jumlah (Rp)', 'Jatuh Tempo', 'Status']
  const rows = invoices.value.map((inv) => [
    `"${inv.invoice_number || `INV-${inv.id}`}"`,
    `"${inv.billing_period}"`,
    `"${inv.tenant?.user?.name || '-'}"`,
    `"${inv.tenant?.active_occupancy?.room?.number || '-'}"`,
    `"${inv.amount}"`,
    `"${inv.due_date || '-'}"`,
    `"${inv.status}"`,
  ])
  const csvContent = [headers.join(','), ...rows.map((r) => r.join(','))].join('\r\n')
  downloadCsv(csvContent, `rekap_tagihan_kos_${new Date().toISOString().slice(0, 10)}.csv`)
  toast.success('File rekap tagihan CSV berhasil diunduh.')
}

function exportReportCsv() {
  if (!report.value) {
    toast.warning('Silakan muat laporan terlebih dahulu.')
    return
  }
  const rows = [
    ['LAPORAN KEUANGAN & OKUPANSI KOSKITA'],
    [`Periode Laporan`, `"${report.value.period}"`],
    [`Tanggal Cetak`, `"${new Date().toLocaleString('id-ID')}"`],
    [],
    ['Indikator', 'Nilai'],
    ['Total Pendapatan Terbayar (Rp)', report.value.income],
    ['Total Tunggakan (Rp)', report.value.arrears],
    ['Tingkat Hunian (%)', `${report.value.occupancy_rate}%`],
  ]
  const csvContent = rows.map((r) => r.join(',')).join('\r\n')
  downloadCsv(csvContent, `laporan_keuangan_kos_${report.value.period}.csv`)
}

// ─────────────────────────────────────────────────────────────────────────────
// Loaders
// ─────────────────────────────────────────────────────────────────────────────
async function loadStats() {
  try {
    const res = await api.get('/dashboard')
    stats.value = res.data
  } catch {}
}

async function loadKamar() {
  roomsLoading.value = true
  try {
    const [r, t] = await Promise.all([api.get('/rooms'), api.get('/tenants')])
    rooms.value = r.data.data
    tenants.value = t.data.data
  } catch (e) {
    error.value = e.response?.data?.message || 'Gagal memuat data kamar.'
  } finally {
    roomsLoading.value = false
  }
}

async function loadPenghuni() {
  tenantsLoading.value = true
  try {
    const res = await api.get('/tenants')
    tenants.value = res.data.data
  } catch {} finally {
    tenantsLoading.value = false
  }
}

async function loadTagihan() {
  invoicesLoading.value = true
  try {
    const res = await api.get('/invoices')
    invoices.value = res.data.data
  } catch {} finally {
    invoicesLoading.value = false
  }
}

async function loadPembayaran() {
  paymentsLoading.value = true
  try {
    const res = await api.get('/payments')
    payments.value = res.data.data
  } catch {} finally {
    paymentsLoading.value = false
  }
}

async function loadBooking() {
  bookingsLoading.value = true
  try {
    const res = await api.get('/bookings')
    bookings.value = res.data.data
  } catch {} finally {
    bookingsLoading.value = false
  }
}

async function loadKeluhan() {
  complaintsLoading.value = true
  try {
    const res = await api.get('/complaints')
    complaints.value = res.data.data
  } catch {} finally {
    complaintsLoading.value = false
  }
}

async function loadLaporan() {
  reportLoading.value = true
  try {
    const res = await api.get('/reports/summary', { params: { period: reportPeriod.value } })
    report.value = res.data
  } catch {} finally {
    reportLoading.value = false
  }
}

async function switchTab(id) {
  activeTab.value = id
  error.value = ''
  if (id === 'kamar' && !rooms.value.length) await loadKamar()
  if (id === 'penghuni') await loadPenghuni()
  if (id === 'pengumuman') await loadPengumuman()
  if (id === 'tagihan') await loadTagihan()
  if (id === 'pembayaran') await loadPembayaran()
  if (id === 'booking') await loadBooking()
  if (id === 'keluhan') await loadKeluhan()
  if (id === 'laporan') await loadLaporan()
}

// ─────────────────────────────────────────────────────────────────────────────
// Actions
// ─────────────────────────────────────────────────────────────────────────────
async function checkIn() {
  checkInSubmitting.value = true
  error.value = ''
  try {
    await api.post('/occupancies/check-in', checkInForm.value)
    checkInForm.value = { room_id: '', tenant_id: '', check_in_date: new Date().toISOString().slice(0, 10) }
    await Promise.all([loadKamar(), loadStats()])
  } catch (e) {
    error.value =
      Object.values(e.response?.data?.errors || {}).flat()[0] ||
      e.response?.data?.message ||
      'Check-in gagal.'
  } finally {
    checkInSubmitting.value = false
  }
}

async function generateTagihan() {
  generateLoading.value = true
  generateMsg.value = ''
  try {
    const res = await api.post('/invoices/generate', { period: generatePeriod.value })
    generateMsg.value = res.data.message || 'Tagihan berhasil diproses.'
    await Promise.all([loadTagihan(), loadStats()])
  } catch (e) {
    generateMsg.value = e.response?.data?.message || 'Gagal generate tagihan.'
  } finally {
    generateLoading.value = false
  }
}

async function reviewPayment(payment, status) {
  reviewingId.value = payment.id
  try {
    await api.patch(`/payments/${payment.id}/review`, {
      status,
      rejection_reason: status === 'rejected' ? rejectionReason.value || 'Bukti transfer tidak valid' : null,
    })
    reviewingId.value = null
    rejectionReason.value = ''
    toast.success(status === 'approved' ? 'Pembayaran berhasil disetujui!' : 'Pembayaran telah ditolak.')
    await Promise.all([loadPembayaran(), loadTagihan(), loadStats()])
  } catch (e) {
    toast.error(e.response?.data?.message || 'Gagal review pembayaran.')
  } finally {
    reviewingId.value = null
  }
}

async function reviewBooking(booking, status) {
  bookingReviewingId.value = booking.id
  try {
    await api.patch(`/bookings/${booking.id}/review`, { status })
    toast.success(status === 'approved' ? 'Booking kamar berhasil disetujui!' : 'Booking kamar telah ditolak.')
    await Promise.all([loadBooking(), loadStats()])
  } catch (e) {
    toast.error(e.response?.data?.message || 'Gagal update status booking.')
  } finally {
    bookingReviewingId.value = null
  }
}

async function respondComplaint(complaint) {
  try {
    await api.patch(`/complaints/${complaint.id}`, {
      status: complaintStatus.value,
      admin_response: adminResponse.value,
    })
    respondingId.value = null
    adminResponse.value = ''
    toast.success('Tanggapan keluhan berhasil dikirim ke penghuni.')
    await Promise.all([loadKeluhan(), loadStats()])
  } catch (e) {
    toast.error(e.response?.data?.message || 'Gagal membalas keluhan.')
  }
}

// Formatters
function fmt(n) {
  return Number(n || 0).toLocaleString('id-ID')
}

function fmtDate(d) {
  if (!d) return '-'
  return new Date(d).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })
}

// Watch query param tab for deep links
watch(
  () => route.query.tab,
  (newTab) => {
    if (newTab && tabs.some((t) => t.id === newTab)) {
      switchTab(newTab)
    }
  },
  { immediate: true }
)

onMounted(async () => {
  await Promise.all([loadStats(), loadKamar()])
})
</script>

<template>
  <section class="space-y-8">
    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Admin Dashboard</h1>
        <p class="mt-1 text-sm text-stone-600 dark:text-zinc-400">
          Kelola operasional kamar, data penghuni, pengumuman, tagihan, dan keluhan secara terpadu.
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <!-- 🔐 Ganti Password (Fitur 22) -->
        <button
          @click="showChangePassword = true"
          class="flex items-center gap-1.5 rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-xs font-semibold text-stone-700 shadow-sm hover:bg-stone-50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700 transition-colors"
        >
          <span>🔐</span> Ubah Password
        </button>

        <button
          v-if="activeTab === 'kamar'"
          @click="openCreateRoom"
          class="flex items-center gap-2 rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-800 active:scale-95 transition-all"
        >
          <span>+</span> Tambah Kamar
        </button>
        <button
          v-if="activeTab === 'penghuni'"
          @click="openCreateTenant"
          class="flex items-center gap-2 rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-800 active:scale-95 transition-all"
        >
          <span>+</span> Tambah Penghuni
        </button>
        <button
          v-if="activeTab === 'pengumuman'"
          @click="openCreateAnnouncement"
          class="flex items-center gap-2 rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-800 active:scale-95 transition-all"
        >
          <span>+</span> Buat Pengumuman
        </button>
        <button
          v-if="activeTab === 'tagihan'"
          @click="exportInvoicesCsv"
          class="flex items-center gap-2 rounded-xl border border-stone-300 bg-white px-4 py-2 text-sm font-semibold text-stone-700 shadow-sm hover:bg-stone-50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700 active:scale-95 transition-all"
        >
          <span>📥</span> Export (.CSV)
        </button>
        <button
          v-if="activeTab === 'laporan' && report"
          @click="exportReportCsv"
          class="flex items-center gap-2 rounded-xl border border-stone-300 bg-white px-4 py-2 text-sm font-semibold text-stone-700 shadow-sm hover:bg-stone-50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700 active:scale-95 transition-all"
        >
          <span>📥</span> Export Laporan (.CSV)
        </button>
      </div>
    </div>

    <!-- Error Banner -->
    <div v-if="error" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-900/50 dark:bg-red-950/40 dark:text-red-300">
      {{ error }}
    </div>

    <!-- ── STATS CARDS (Fitur 1) ── -->
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
      <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 transition-colors">
        <div class="flex items-center justify-between">
          <p class="text-xs font-semibold text-stone-500 uppercase tracking-wide">Total Kamar</p>
          <span class="rounded-full bg-blue-100 p-2 text-xs text-blue-800 dark:bg-blue-950/60 dark:text-blue-300">🚪</span>
        </div>
        <p class="mt-3 text-3xl font-extrabold tracking-tight">{{ stats.rooms }}</p>
      </div>

      <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 transition-colors">
        <div class="flex items-center justify-between">
          <p class="text-xs font-semibold text-stone-500 uppercase tracking-wide">Kamar Terisi</p>
          <span class="rounded-full bg-emerald-100 p-2 text-xs text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">👤</span>
        </div>
        <p class="mt-3 text-3xl font-extrabold tracking-tight text-emerald-700 dark:text-emerald-400">{{ stats.occupied }}</p>
      </div>

      <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 transition-colors">
        <div class="flex items-center justify-between">
          <p class="text-xs font-semibold text-stone-500 uppercase tracking-wide">Jatuh Tempo</p>
          <span class="rounded-full bg-amber-100 p-2 text-xs text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">⚠️</span>
        </div>
        <p class="mt-3 text-3xl font-extrabold tracking-tight text-amber-600 dark:text-amber-400">{{ stats.overdue }}</p>
      </div>

      <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 transition-colors">
        <div class="flex items-center justify-between">
          <p class="text-xs font-semibold text-stone-500 uppercase tracking-wide">Keluhan Aktif</p>
          <span class="rounded-full bg-rose-100 p-2 text-xs text-rose-800 dark:bg-rose-950/60 dark:text-rose-300">🛠️</span>
        </div>
        <p class="mt-3 text-3xl font-extrabold tracking-tight text-rose-600 dark:text-rose-400">{{ stats.pending_complaints }}</p>
      </div>
    </div>

    <!-- ── TAB BAR ── -->
    <div class="flex gap-2 overflow-x-auto border-b border-stone-200 pb-2 dark:border-zinc-800">
      <button
        v-for="t in tabs"
        :key="t.id"
        @click="switchTab(t.id)"
        class="whitespace-nowrap rounded-xl px-4 py-2 text-sm font-semibold transition-all"
        :class="activeTab === t.id
          ? 'bg-emerald-700 text-white shadow-sm'
          : 'text-stone-600 hover:bg-stone-200/60 dark:text-zinc-400 dark:hover:bg-zinc-800'"
      >
        {{ t.label }}
      </button>
    </div>

    <!-- ─────── TAB: KAMAR & CRUD & FOTO (Fitur 14, 17, 20) ─────── -->
    <div v-if="activeTab === 'kamar'" class="space-y-6">
      <!-- Check-In Form -->
      <form class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900" @submit.prevent="checkIn">
        <h2 class="text-lg font-bold">Check-in Penghuni ke Kamar</h2>
        <p class="text-xs text-stone-500 mt-0.5">Tugaskan penyewa terdaftar ke unit kamar yang masih berstatus tersedia.</p>
        <div class="mt-4 grid gap-4 sm:grid-cols-3">
          <select v-model="checkInForm.room_id" required class="rounded-lg border border-stone-300 bg-white px-3 py-2.5 text-sm dark:border-zinc-700 dark:bg-zinc-900">
            <option value="">Pilih Kamar (Tersedia)</option>
            <option v-for="room in rooms.filter(r => r.status === 'available')" :key="room.id" :value="room.id">
              {{ room.number }} - {{ room.type }} (Rp {{ fmt(room.monthly_price) }})
            </option>
          </select>

          <select v-model="checkInForm.tenant_id" required class="rounded-lg border border-stone-300 bg-white px-3 py-2.5 text-sm dark:border-zinc-700 dark:bg-zinc-900">
            <option value="">Pilih Penghuni</option>
            <option v-for="tenant in tenants" :key="tenant.id" :value="tenant.id">
              {{ tenant.user?.name }} ({{ tenant.phone }})
            </option>
          </select>

          <input v-model="checkInForm.check_in_date" required type="date" class="rounded-lg border border-stone-300 bg-white px-3 py-2.5 text-sm dark:border-zinc-700 dark:bg-zinc-900" />
        </div>
        <button :disabled="checkInSubmitting" class="mt-4 rounded-lg bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800 disabled:opacity-60 transition-colors">
          {{ checkInSubmitting ? 'Memproses...' : 'Proses Check-in' }}
        </button>
      </form>

      <!-- Room Table -->
      <div class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <div class="flex items-center justify-between border-b border-stone-200 p-5 dark:border-zinc-800">
          <h2 class="text-lg font-bold">Daftar Kamar & Foto Unit</h2>
          <span class="text-xs text-stone-500">Total: {{ rooms.length }} kamar</span>
        </div>
        <div v-if="roomsLoading" class="p-8 text-center text-sm text-stone-500">Memuat data kamar...</div>
        <div v-else class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead class="bg-stone-50 text-xs uppercase text-stone-500 dark:bg-zinc-800/60 dark:text-zinc-400">
              <tr>
                <th class="px-5 py-3">Unit & Foto</th>
                <th class="px-5 py-3">Tipe</th>
                <th class="px-5 py-3">Harga/Bulan</th>
                <th class="px-5 py-3">Fasilitas</th>
                <th class="px-5 py-3">Status</th>
                <th class="px-5 py-3">Penghuni Aktif</th>
                <th class="px-5 py-3 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-stone-100 dark:divide-zinc-800">
              <tr v-for="room in rooms" :key="room.id" class="hover:bg-stone-50/50 dark:hover:bg-zinc-800/40">
                <td class="px-5 py-4">
                  <div class="flex items-center gap-3">
                    <img
                      v-if="room.image_path"
                      :src="`http://localhost:8000/storage/${room.image_path}`"
                      alt="Room"
                      class="h-10 w-12 rounded-lg object-cover border border-stone-200 dark:border-zinc-700 shrink-0"
                    />
                    <div v-else class="flex h-10 w-12 items-center justify-center rounded-lg bg-stone-100 dark:bg-zinc-800 text-xs text-stone-400 shrink-0">
                      🚪
                    </div>
                    <div>
                      <p class="font-bold text-base leading-tight">{{ room.number }}</p>
                    </div>
                  </div>
                </td>
                <td class="px-5 py-4">{{ room.type }}</td>
                <td class="px-5 py-4 font-semibold">Rp {{ fmt(room.monthly_price) }}</td>
                <td class="px-5 py-4 text-xs text-stone-500 dark:text-zinc-400 max-w-xs truncate">{{ room.facilities || '-' }}</td>
                <td class="px-5 py-4">
                  <span
                    class="rounded-full px-2.5 py-1 text-xs font-semibold"
                    :class="{
                      'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300': room.status === 'available',
                      'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300': room.status === 'occupied',
                      'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300': room.status === 'maintenance',
                    }"
                  >
                    {{ room.status }}
                  </span>
                </td>
                <td class="px-5 py-4 text-xs">
                  <div v-if="room.active_occupancy">
                    <p class="font-bold text-stone-900 dark:text-zinc-100">
                      {{ room.active_occupancy.tenant?.user?.name || '-' }}
                    </p>
                    <p class="text-[11px] text-stone-500">
                      Check-in: {{ fmtDate(room.active_occupancy.check_in_date) }}
                    </p>
                  </div>
                  <span v-else class="text-stone-400">-</span>
                </td>
                <td class="px-5 py-4 text-right space-x-1.5 whitespace-nowrap">
                  <button
                    v-if="room.active_occupancy"
                    @click="openCheckOutDialog(room)"
                    class="rounded-lg bg-amber-600 px-2.5 py-1 text-xs font-semibold text-white shadow-sm hover:bg-amber-700 active:scale-95 transition-all"
                    title="Selesaikan masa sewa dan kosongkan kamar"
                  >
                    🚪 Check-Out
                  </button>

                  <button
                    @click="openEditRoom(room)"
                    class="rounded-lg border border-stone-300 px-2.5 py-1 text-xs font-semibold hover:bg-stone-100 dark:border-zinc-700 dark:hover:bg-zinc-800"
                  >
                    Edit
                  </button>
                  <button
                    @click="confirmDeleteRoom(room)"
                    :disabled="deletingRoomId === room.id"
                    class="rounded-lg border border-red-200 px-2.5 py-1 text-xs font-semibold text-red-600 hover:bg-red-50 dark:border-red-900/50 dark:text-red-400 dark:hover:bg-red-950/40"
                  >
                    {{ deletingRoomId === room.id ? 'Menghapus...' : 'Hapus' }}
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ─────── TAB: PENGHUNI (Fitur 18) ─────── -->
    <div v-if="activeTab === 'penghuni'" class="space-y-6">
      <div class="rounded-2xl border border-stone-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-stone-200 p-5 dark:border-zinc-800">
          <div>
            <h2 class="text-lg font-bold">Data Seluruh Penghuni Kos</h2>
            <p class="text-xs text-stone-500">Kelola informasi identitas, nomor kontak WhatsApp, dan kamar sewa penghuni.</p>
          </div>
          <div class="flex items-center gap-3">
            <input
              v-model="tenantSearch"
              placeholder="Cari nama, email, NIK, atau HP..."
              class="rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-xs dark:border-zinc-700 dark:bg-zinc-800 w-64"
            />
            <button
              @click="openCreateTenant"
              class="flex items-center gap-1.5 rounded-lg bg-emerald-700 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800 shadow-sm transition-colors"
            >
              <span>+</span> Tambah
            </button>
          </div>
        </div>

        <div v-if="tenantsLoading" class="p-8 text-center text-sm text-stone-500">Memuat data penghuni...</div>
        <div v-else-if="!filteredTenants.length" class="p-8 text-center text-sm text-stone-500">
          {{ tenantSearch ? 'Tidak ada penghuni yang sesuai pencarian.' : 'Belum ada data penghuni terdaftar.' }}
        </div>
        <div v-else class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead class="bg-stone-50 text-xs uppercase text-stone-500 dark:bg-zinc-800/60 dark:text-zinc-400">
              <tr>
                <th class="px-5 py-3">Nama & Email</th>
                <th class="px-5 py-3">No. KTP / NIK</th>
                <th class="px-5 py-3">No. Telepon / WA</th>
                <th class="px-5 py-3">Alamat Asal</th>
                <th class="px-5 py-3">Kamar Aktif</th>
                <th class="px-5 py-3 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-stone-100 dark:divide-zinc-800">
              <tr v-for="t in filteredTenants" :key="t.id" class="hover:bg-stone-50/50 dark:hover:bg-zinc-800/40">
                <td class="px-5 py-4">
                  <p class="font-bold text-stone-900 dark:text-zinc-100">{{ t.user?.name }}</p>
                  <p class="text-xs text-stone-500">{{ t.user?.email }}</p>
                </td>
                <td class="px-5 py-4 font-mono text-xs">{{ t.identity_number || '-' }}</td>
                <td class="px-5 py-4 text-xs">
                  <div class="flex items-center gap-1.5">
                    <span>{{ t.phone || '-' }}</span>
                    <a
                      v-if="t.phone"
                      :href="`https://wa.me/${t.phone.replace(/\D/g, '').startsWith('0') ? '62' + t.phone.replace(/\D/g, '').slice(1) : t.phone.replace(/\D/g, '')}`"
                      target="_blank"
                      class="text-emerald-600 hover:text-emerald-700 font-bold"
                      title="Chat WhatsApp"
                    >
                      💬
                    </a>
                  </div>
                </td>
                <td class="px-5 py-4 text-xs text-stone-500 dark:text-zinc-400 max-w-xs truncate">{{ t.address || '-' }}</td>
                <td class="px-5 py-4">
                  <span
                    v-if="t.active_occupancy?.room"
                    class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300"
                  >
                    Kamar {{ t.active_occupancy.room.number }}
                  </span>
                  <span v-else class="text-xs text-stone-400">Belum ada kamar</span>
                </td>
                <td class="px-5 py-4 text-right space-x-2 whitespace-nowrap">
                  <button
                    @click="openEditTenant(t)"
                    class="rounded-lg border border-stone-300 px-2.5 py-1 text-xs font-semibold hover:bg-stone-100 dark:border-zinc-700 dark:hover:bg-zinc-800"
                  >
                    Edit
                  </button>
                  <button
                    @click="confirmDeleteTenant(t)"
                    :disabled="deletingTenantId === t.id"
                    class="rounded-lg border border-red-200 px-2.5 py-1 text-xs font-semibold text-red-600 hover:bg-red-50 dark:border-red-900/50 dark:text-red-400 dark:hover:bg-red-950/40"
                  >
                    {{ deletingTenantId === t.id ? '...' : 'Hapus' }}
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ─────── TAB: PENGUMUMAN KOS (Fitur 21) ─────── -->
    <div v-if="activeTab === 'pengumuman'" class="space-y-6">
      <div class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <div class="flex items-center justify-between border-b border-stone-100 pb-4 dark:border-zinc-800">
          <div>
            <h2 class="text-lg font-bold">Papan Pengumuman Digital</h2>
            <p class="text-xs text-stone-500">Buat informasi, agenda, atau peringatan yang akan tampil langsung di Dashboard Penghuni.</p>
          </div>
          <button
            @click="openCreateAnnouncement"
            class="flex items-center gap-1.5 rounded-xl bg-emerald-700 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-emerald-800 transition-colors"
          >
            <span>+</span> Buat Pengumuman
          </button>
        </div>

        <div v-if="announcementsLoading" class="p-8 text-center text-sm text-stone-500">Memuat pengumuman...</div>
        <div v-else-if="!announcements.length" class="py-12 text-center text-sm text-stone-500">
          Belum ada pengumuman yang diterbitkan. Klik tombol "+ Buat Pengumuman" untuk membuat baru.
        </div>
        <div v-else class="mt-4 space-y-4">
          <div
            v-for="a in announcements"
            :key="a.id"
            class="rounded-2xl border p-5 transition-all shadow-sm"
            :class="a.is_pinned
              ? 'border-emerald-300 bg-emerald-50/40 dark:border-emerald-800 dark:bg-emerald-950/20'
              : 'border-stone-200 bg-white dark:border-zinc-800 dark:bg-zinc-900'"
          >
            <div class="flex items-start justify-between gap-4">
              <div class="space-y-1">
                <div class="flex items-center gap-2">
                  <span v-if="a.is_pinned" class="rounded-md bg-emerald-700 px-2 py-0.5 text-[10px] font-bold text-white uppercase tracking-wider">
                    📌 Tersemat
                  </span>
                  <span
                    class="rounded-md px-2 py-0.5 text-[11px] font-bold uppercase tracking-wider"
                    :class="{
                      'bg-blue-100 text-blue-800 dark:bg-blue-950/60 dark:text-blue-300': a.category === 'info',
                      'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300': a.category === 'warning',
                      'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300': a.category === 'event',
                    }"
                  >
                    {{ a.category }}
                  </span>
                  <span class="text-xs text-stone-400">{{ fmtDate(a.created_at) }}</span>
                </div>

                <h3 class="text-base font-bold text-stone-900 dark:text-zinc-100 pt-1">{{ a.title }}</h3>
                <p class="text-sm text-stone-600 dark:text-zinc-300 whitespace-pre-line leading-relaxed">{{ a.content }}</p>
              </div>

              <div class="flex items-center gap-1.5 shrink-0">
                <button
                  @click="openEditAnnouncement(a)"
                  class="rounded-lg border border-stone-300 px-2.5 py-1 text-xs font-semibold hover:bg-stone-100 dark:border-zinc-700 dark:hover:bg-zinc-800"
                >
                  Edit
                </button>
                <button
                  @click="confirmDeleteAnnouncement(a)"
                  :disabled="deletingAnnouncementId === a.id"
                  class="rounded-lg border border-red-200 px-2.5 py-1 text-xs font-semibold text-red-600 hover:bg-red-50 dark:border-red-900/50 dark:text-red-400 dark:hover:bg-red-950/40"
                >
                  {{ deletingAnnouncementId === a.id ? '...' : 'Hapus' }}
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ─────── TAB: TAGIHAN (Fitur 2, 12 & 16) ─────── -->
    <div v-if="activeTab === 'tagihan'" class="space-y-6">
      <div class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <h2 class="text-lg font-bold">Generate Tagihan Bulanan</h2>
        <p class="mt-1 text-xs text-stone-500">Otomatis buat tagihan untuk semua kamar yang sedang aktif dihuni.</p>
        <div class="mt-4 flex flex-wrap items-center gap-3">
          <input v-model="generatePeriod" type="month" class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-900" />
          <button @click="generateTagihan" :disabled="generateLoading" class="rounded-lg bg-emerald-700 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-800 disabled:opacity-60 transition-colors">
            {{ generateLoading ? 'Memproses...' : 'Generate Tagihan' }}
          </button>
          <span v-if="generateMsg" class="text-sm font-medium" :class="generateMsg.includes('berhasil') ? 'text-emerald-600' : 'text-red-600'">
            {{ generateMsg }}
          </span>
        </div>
      </div>

      <div class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <div class="flex items-center justify-between border-b border-stone-200 p-5 dark:border-zinc-800">
          <div>
            <h2 class="text-lg font-bold">Daftar Tagihan</h2>
            <p class="text-xs text-stone-500">Kirim pengingat WhatsApp atau cetak kwitansi pembayaran.</p>
          </div>
          <button @click="exportInvoicesCsv" class="text-xs text-emerald-700 hover:underline dark:text-emerald-400">
            Export CSV
          </button>
        </div>
        <div v-if="invoicesLoading" class="p-8 text-center text-sm text-stone-500">Memuat tagihan...</div>
        <div v-else-if="!invoices.length" class="p-8 text-center text-sm text-stone-500">Belum ada tagihan dibuat.</div>
        <div v-else class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead class="bg-stone-50 text-xs uppercase text-stone-500 dark:bg-zinc-800/60 dark:text-zinc-400">
              <tr>
                <th class="px-5 py-3">No. Invoice</th>
                <th class="px-5 py-3">Periode</th>
                <th class="px-5 py-3">Penghuni</th>
                <th class="px-5 py-3">Jumlah</th>
                <th class="px-5 py-3">Jatuh Tempo</th>
                <th class="px-5 py-3">Status</th>
                <th class="px-5 py-3 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-stone-100 dark:divide-zinc-800">
              <tr v-for="inv in invoices" :key="inv.id" class="hover:bg-stone-50/50 dark:hover:bg-zinc-800/40">
                <td class="px-5 py-4 font-mono font-bold">{{ inv.invoice_number || `INV-${inv.id}` }}</td>
                <td class="px-5 py-4">{{ inv.billing_period }}</td>
                <td class="px-5 py-4">
                  <p class="font-semibold">{{ inv.tenant?.user?.name || '-' }}</p>
                  <p class="text-[11px] text-stone-400">{{ inv.tenant?.phone || '' }}</p>
                </td>
                <td class="px-5 py-4 font-semibold">Rp {{ fmt(inv.amount) }}</td>
                <td class="px-5 py-4 text-xs">{{ fmtDate(inv.due_date) }}</td>
                <td class="px-5 py-4">
                  <span
                    class="rounded-full px-2.5 py-1 text-xs font-semibold"
                    :class="{
                      'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300': inv.status === 'paid',
                      'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300': inv.status === 'unpaid',
                      'bg-blue-100 text-blue-800 dark:bg-blue-950/60 dark:text-blue-300': inv.status === 'pending',
                      'bg-red-100 text-red-800 dark:bg-red-950/60 dark:text-red-300': inv.status === 'rejected',
                    }"
                  >
                    {{ inv.status }}
                  </span>
                </td>
                <td class="px-5 py-4 text-right space-x-2 whitespace-nowrap">
                  <button
                    @click="sendWhatsAppReminder(inv)"
                    class="rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-emerald-700 active:scale-95 transition-all"
                    title="Kirim Pesan Pengingat Tagihan via WhatsApp"
                  >
                    💬 Kirim WA
                  </button>

                  <button
                    @click="viewInvoice(inv)"
                    class="rounded-lg border border-stone-300 px-2.5 py-1.5 text-xs font-semibold text-stone-700 hover:bg-stone-100 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800 transition-colors"
                  >
                    🧾 Kwitansi
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ─────── TAB: PEMBAYARAN (Fitur 3) ─────── -->
    <div v-if="activeTab === 'pembayaran'" class="space-y-6">
      <div class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <div class="border-b border-stone-200 p-5 dark:border-zinc-800">
          <h2 class="text-lg font-bold">Verifikasi Pembayaran Penghuni</h2>
          <p class="mt-1 text-xs text-stone-500">Tinjau bukti pembayaran yang diunggah oleh penghuni.</p>
        </div>
        <div v-if="paymentsLoading" class="p-8 text-center text-sm text-stone-500">Memuat pembayaran...</div>
        <div v-else-if="!payments.length" class="p-8 text-center text-sm text-stone-500">Belum ada pembayaran yang diajukan.</div>
        <div v-else class="divide-y divide-stone-100 dark:divide-zinc-800">
          <div v-for="p in payments" :key="p.id" class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
              <p class="font-bold">Rp {{ fmt(p.amount) }}</p>
              <p class="text-xs text-stone-500 mt-1">Invoice ID: #{{ p.invoice_id }}</p>
              <a
                v-if="p.proof_path"
                :href="`http://localhost:8000/storage/${p.proof_path}`"
                target="_blank"
                class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 underline dark:text-emerald-400"
              >
                📎 Buka File Bukti Transfer
              </a>
              <span v-else class="text-xs text-stone-400">Tidak ada file</span>
            </div>

            <div class="flex items-center gap-2">
              <span
                class="rounded-full px-2.5 py-1 text-xs font-semibold"
                :class="{
                  'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300': p.status === 'approved',
                  'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300': p.status === 'pending',
                  'bg-red-100 text-red-800 dark:bg-red-950/60 dark:text-red-300': p.status === 'rejected',
                }"
              >
                {{ p.status }}
              </span>

              <template v-if="p.status === 'pending'">
                <button
                  @click="reviewPayment(p, 'approved')"
                  :disabled="reviewingId === p.id"
                  class="rounded-lg bg-emerald-700 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800 disabled:opacity-60 transition-colors"
                >
                  Setujui
                </button>
                <button
                  @click="reviewingId = p.id; rejectionReason = ''"
                  class="rounded-lg border border-red-300 px-3.5 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50 dark:border-red-800 dark:hover:bg-red-950/30"
                >
                  Tolak
                </button>
              </template>
            </div>

            <!-- Rejection Modal/Form -->
            <div v-if="reviewingId === p.id && p.status === 'pending'" class="w-full mt-3 rounded-xl bg-stone-50 p-4 dark:bg-zinc-800">
              <p class="text-xs font-semibold">Alasan Penolakan</p>
              <input v-model="rejectionReason" class="mt-2 w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-900" placeholder="Contoh: Bukti transfer buram / nominal tidak sesuai" />
              <div class="mt-3 flex gap-2">
                <button @click="reviewPayment(p, 'rejected')" class="rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white hover:bg-red-700">Kirim Penolakan</button>
                <button @click="reviewingId = null" class="rounded-lg border border-stone-300 px-4 py-2 text-xs font-semibold hover:bg-stone-100 dark:border-zinc-700">Batal</button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ─────── TAB: BOOKING (Fitur 5) ─────── -->
    <div v-if="activeTab === 'booking'" class="space-y-6">
      <div class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <div class="border-b border-stone-200 p-5 dark:border-zinc-800">
          <h2 class="text-lg font-bold">Daftar Pengajuan Booking</h2>
          <p class="mt-1 text-xs text-stone-500">Booking masuk dari publik yang memesan kamar online.</p>
        </div>
        <div v-if="bookingsLoading" class="p-8 text-center text-sm text-stone-500">Memuat booking...</div>
        <div v-else-if="!bookings.length" class="p-8 text-center text-sm text-stone-500">Belum ada booking kamar masuk.</div>
        <div v-else class="divide-y divide-stone-100 dark:divide-zinc-800">
          <div v-for="b in bookings" :key="b.id" class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
              <div class="flex items-center gap-2">
                <p class="font-bold text-base">{{ b.applicant_name }}</p>
                <span class="rounded-lg bg-emerald-50 px-2 py-0.5 text-xs font-bold text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                  Kamar {{ b.room?.number || '-' }}
                </span>
              </div>
              <p class="text-xs text-stone-500 mt-1">
                📞 {{ b.applicant_phone }} · ✉️ {{ b.applicant_email }}
              </p>
              <p class="text-xs text-stone-500 mt-0.5">
                Rencana Masuk: <strong>{{ fmtDate(b.planned_check_in) }}</strong>
              </p>
            </div>

            <div class="flex items-center gap-2">
              <span
                class="rounded-full px-2.5 py-1 text-xs font-semibold"
                :class="{
                  'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300': b.status === 'confirmed',
                  'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300': b.status === 'pending',
                  'bg-red-100 text-red-800 dark:bg-red-950/60 dark:text-red-300': b.status === 'cancelled' || b.status === 'rejected',
                }"
              >
                {{ b.status }}
              </span>

              <template v-if="b.status === 'pending'">
                <button
                  @click="reviewBooking(b, 'confirmed')"
                  :disabled="bookingReviewingId === b.id"
                  class="rounded-lg bg-emerald-700 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800 disabled:opacity-60 transition-colors"
                >
                  Konfirmasi
                </button>
                <button
                  @click="reviewBooking(b, 'cancelled')"
                  :disabled="bookingReviewingId === b.id"
                  class="rounded-lg border border-red-300 px-3.5 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50 dark:border-red-800 dark:hover:bg-red-950/30"
                >
                  Tolak
                </button>
              </template>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ─────── TAB: KELUHAN (Fitur 7) ─────── -->
    <div v-if="activeTab === 'keluhan'" class="space-y-6">
      <div class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <div class="border-b border-stone-200 p-5 dark:border-zinc-800">
          <h2 class="text-lg font-bold">Keluhan Penghuni</h2>
          <p class="mt-1 text-xs text-stone-500">Tanggapi komplain dan perbaikan fasilitas dari para penghuni.</p>
        </div>
        <div v-if="complaintsLoading" class="p-8 text-center text-sm text-stone-500">Memuat keluhan...</div>
        <div v-else-if="!complaints.length" class="p-8 text-center text-sm text-stone-500">Belum ada keluhan masuk.</div>
        <div v-else class="divide-y divide-stone-100 dark:divide-zinc-800">
          <div v-for="c in complaints" :key="c.id" class="p-5 space-y-3">
            <div class="flex items-start justify-between gap-4">
              <div>
                <p class="font-bold text-base">{{ c.title }}</p>
                <p class="text-sm text-stone-600 dark:text-zinc-300 mt-1">{{ c.description }}</p>
                <p class="text-xs text-stone-400 mt-2">{{ fmtDate(c.created_at) }}</p>
              </div>
              <span
                class="rounded-full px-2.5 py-1 text-xs font-semibold shrink-0"
                :class="{
                  'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300': c.status === 'completed',
                  'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300': c.status === 'in_progress',
                  'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300': c.status === 'new',
                }"
              >
                {{ c.status }}
              </span>
            </div>

            <div v-if="c.admin_response" class="rounded-xl bg-stone-50 p-3 text-xs dark:bg-zinc-800">
              <span class="font-bold text-emerald-700 dark:text-emerald-400">Respons Admin:</span> {{ c.admin_response }}
            </div>

            <button
              v-if="respondingId !== c.id"
              @click="respondingId = c.id; adminResponse = c.admin_response || ''; complaintStatus = c.status === 'new' ? 'in_progress' : c.status"
              class="rounded-lg border border-stone-300 px-3.5 py-1.5 text-xs font-semibold hover:bg-stone-100 dark:border-zinc-700 dark:hover:bg-zinc-800"
            >
              {{ c.admin_response ? 'Ubah Tanggapan' : 'Tanggapi Keluhan' }}
            </button>

            <!-- Response Form -->
            <div v-if="respondingId === c.id" class="space-y-3 rounded-xl bg-stone-50 p-4 dark:bg-zinc-800">
              <textarea v-model="adminResponse" rows="3" class="w-full rounded-lg border border-stone-300 bg-white p-3 text-sm dark:border-zinc-700 dark:bg-zinc-900" placeholder="Tuliskan respons atau solusi perbaikan untuk penghuni..."></textarea>
              <div class="flex flex-wrap gap-2 items-center">
                <select v-model="complaintStatus" class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-900">
                  <option value="in_progress">Dalam Proses (In Progress)</option>
                  <option value="completed">Selesai (Completed)</option>
                </select>
                <button @click="respondComplaint(c)" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Kirim</button>
                <button @click="respondingId = null" class="rounded-lg border border-stone-300 px-4 py-2 text-sm font-semibold hover:bg-stone-100 dark:border-zinc-700 dark:hover:bg-zinc-700">Batal</button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ─────── TAB: LAPORAN (Fitur 6 & 11) ─────── -->
    <div v-if="activeTab === 'laporan'" class="space-y-6">
      <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="flex flex-wrap items-end gap-3">
          <label class="block">
            <span class="mb-1 block text-sm font-semibold">Periode Laporan</span>
            <input v-model="reportPeriod" type="month" class="rounded-lg border border-stone-300 bg-white px-3 py-2.5 text-sm dark:border-zinc-700 dark:bg-zinc-900" />
          </label>
          <button @click="loadLaporan" :disabled="reportLoading" class="rounded-lg bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800 disabled:opacity-60 transition-colors">
            {{ reportLoading ? 'Memuat...' : 'Lihat Laporan' }}
          </button>
        </div>

        <button
          v-if="report"
          @click="exportReportCsv"
          class="flex items-center gap-2 rounded-xl border border-stone-300 bg-white px-4 py-2.5 text-sm font-semibold text-stone-700 hover:bg-stone-50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700 transition-colors"
        >
          <span>📥</span> Export Laporan CSV
        </button>
      </div>

      <div v-if="report" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
          <p class="text-sm text-stone-500">Periode</p>
          <p class="mt-2 text-2xl font-bold">{{ report.period }}</p>
        </div>
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 dark:border-emerald-800 dark:bg-emerald-950/30">
          <p class="text-sm text-emerald-600 dark:text-emerald-400 font-medium">Total Pendapatan Terbayar</p>
          <p class="mt-2 text-2xl font-extrabold text-emerald-700 dark:text-emerald-300">Rp {{ fmt(report.income) }}</p>
          <p class="mt-1 text-xs text-emerald-600">Tagihan berstatus lunas</p>
        </div>
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 dark:border-amber-800 dark:bg-amber-950/30">
          <p class="text-sm text-amber-600 dark:text-amber-400 font-medium">Total Tunggakan</p>
          <p class="mt-2 text-2xl font-extrabold text-amber-700 dark:text-amber-300">Rp {{ fmt(report.arrears) }}</p>
          <p class="mt-1 text-xs text-amber-600">Tagihan belum / ditolak</p>
        </div>
        <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 sm:col-span-2 lg:col-span-3">
          <p class="text-sm text-stone-500">Tingkat Okupansi Hunian</p>
          <p class="mt-2 text-4xl font-black text-emerald-700 dark:text-emerald-400">{{ report.occupancy_rate }}%</p>
          <div class="mt-4 h-3 w-full overflow-hidden rounded-full bg-stone-100 dark:bg-zinc-800">
            <div class="h-3 rounded-full bg-emerald-500 transition-all duration-700" :style="`width:${report.occupancy_rate}%`"></div>
          </div>
        </div>
      </div>
      <div v-else-if="!reportLoading" class="rounded-2xl border border-dashed border-stone-300 p-10 text-center text-stone-500 dark:border-zinc-700">
        Pilih periode lalu klik "Lihat Laporan"
      </div>
    </div>

    <!-- ── MODAL: TAMBAH & EDIT KAMAR & FOTO (Fitur 14 & 20) ── -->
    <Teleport to="body">
      <div v-if="showRoomModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="closeRoomModal"></div>
        <div class="relative w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl dark:bg-zinc-900 dark:text-zinc-100 sm:p-8">
          <div class="flex items-center justify-between border-b border-stone-100 pb-4 dark:border-zinc-800">
            <h2 class="text-xl font-bold">{{ isEditingRoom ? 'Edit Data Kamar' : 'Tambah Kamar Baru' }}</h2>
            <button @click="closeRoomModal" class="rounded-lg p-1.5 text-stone-400 hover:bg-stone-100 dark:hover:bg-zinc-800">✕</button>
          </div>

          <p v-if="roomError" class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-700 dark:bg-red-950/40 dark:text-red-300">
            {{ roomError }}
          </p>

          <form @submit.prevent="saveRoom" class="mt-5 space-y-4">
            <!-- Room Image Upload & Preview (Fitur 20) -->
            <div>
              <span class="mb-1 block text-xs font-semibold">Foto Kamar (JPG / PNG / WebP, maks 2MB)</span>
              <div class="flex items-center gap-4">
                <div class="h-20 w-28 shrink-0 overflow-hidden rounded-xl border border-dashed border-stone-300 dark:border-zinc-700 bg-stone-50 dark:bg-zinc-800 flex items-center justify-center">
                  <img v-if="roomForm.image_preview" :src="roomForm.image_preview" alt="Preview" class="h-full w-full object-cover" />
                  <span v-else class="text-xs text-stone-400">Belum ada foto</span>
                </div>
                <input
                  type="file"
                  accept="image/*"
                  @change="handleRoomImageChange"
                  class="w-full text-xs text-stone-500 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 dark:file:bg-emerald-950/60 dark:file:text-emerald-300"
                />
              </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
              <label class="block">
                <span class="mb-1 block text-xs font-semibold">Nomor Kamar <span class="text-red-500">*</span></span>
                <input v-model="roomForm.number" required placeholder="Contoh: B-01" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800" />
              </label>

              <label class="block">
                <span class="mb-1 block text-xs font-semibold">Tipe Kamar <span class="text-red-500">*</span></span>
                <input v-model="roomForm.type" required placeholder="Contoh: Deluxe" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800" />
              </label>
            </div>

            <div class="grid grid-cols-2 gap-3">
              <label class="block">
                <span class="mb-1 block text-xs font-semibold">Harga Sewa / Bulan (Rp) <span class="text-red-500">*</span></span>
                <input v-model="roomForm.monthly_price" type="number" min="0" required placeholder="1500000" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800" />
              </label>

              <label class="block">
                <span class="mb-1 block text-xs font-semibold">Status Kamar <span class="text-red-500">*</span></span>
                <select v-model="roomForm.status" required class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                  <option value="available">available (Tersedia)</option>
                  <option value="occupied">occupied (Terisi)</option>
                  <option value="maintenance">maintenance (Perbaikan)</option>
                </select>
              </label>
            </div>

            <label class="block">
              <span class="mb-1 block text-xs font-semibold">Fasilitas Kamar</span>
              <textarea v-model="roomForm.facilities" rows="3" placeholder="Kasur Springbed, AC, Kamar Mandi Dalam, Wi-Fi, Lemari..." class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800"></textarea>
            </label>

            <div class="flex gap-2 pt-2">
              <button type="submit" :disabled="roomSubmitting" class="flex-1 rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800 disabled:opacity-60 transition-colors">
                {{ roomSubmitting ? 'Menyimpan...' : (isEditingRoom ? 'Simpan Perubahan' : 'Tambah Kamar') }}
              </button>
              <button type="button" @click="closeRoomModal" class="rounded-xl border border-stone-300 px-4 py-2.5 text-sm font-semibold hover:bg-stone-50 dark:border-zinc-700 dark:hover:bg-zinc-800">
                Batal
              </button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>

    <!-- ── MODAL: CHECK-OUT PENGHUNI (Fitur 17) ── -->
    <Teleport to="body">
      <div v-if="showCheckOutModal && checkOutTargetRoom" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="showCheckOutModal = false"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl dark:bg-zinc-900 dark:text-zinc-100 sm:p-7">
          <div class="flex items-center justify-between border-b border-stone-100 pb-3.5 dark:border-zinc-800">
            <h2 class="text-xl font-bold">Proses Check-out Kamar</h2>
            <button @click="showCheckOutModal = false" class="rounded-lg p-1.5 text-stone-400 hover:bg-stone-100 dark:hover:bg-zinc-800">✕</button>
          </div>

          <p v-if="checkOutError" class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-700 dark:bg-red-950/40 dark:text-red-300">
            {{ checkOutError }}
          </p>

          <div class="mt-4 rounded-xl bg-stone-50 p-4 text-xs dark:bg-zinc-800/60 space-y-2">
            <div class="flex justify-between">
              <span class="text-stone-500">Kamar:</span>
              <span class="font-bold text-stone-800 dark:text-zinc-200">Kamar {{ checkOutTargetRoom.number }} ({{ checkOutTargetRoom.type }})</span>
            </div>
            <div class="flex justify-between">
              <span class="text-stone-500">Penghuni:</span>
              <span class="font-bold text-emerald-700 dark:text-emerald-400">{{ checkOutTargetRoom.active_occupancy?.tenant?.user?.name }}</span>
            </div>
            <div class="flex justify-between">
              <span class="text-stone-500">Tanggal Check-in:</span>
              <span class="font-semibold">{{ fmtDate(checkOutTargetRoom.active_occupancy?.check_in_date) }}</span>
            </div>
          </div>

          <form @submit.prevent="processCheckOut" class="mt-5 space-y-4">
            <label class="block">
              <span class="mb-1 block text-xs font-semibold">Tanggal Selesai Sewa / Check-out</span>
              <input v-model="checkOutDate" required type="date" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800" />
            </label>

            <p class="text-xs text-stone-500 dark:text-zinc-400 leading-relaxed">
              * Setelah check-out diproses, riwayat sewa penghuni akan ditandai selesai dan status Kamar {{ checkOutTargetRoom.number }} akan otomatis kembali menjadi <strong>Tersedia (available)</strong>.
            </p>

            <div class="flex gap-2 pt-2">
              <button
                type="submit"
                :disabled="checkOutSubmitting"
                class="flex-1 rounded-xl bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-amber-700 disabled:opacity-60 transition-colors shadow-sm"
              >
                {{ checkOutSubmitting ? 'Memproses...' : 'Konfirmasi Check-out' }}
              </button>
              <button
                type="button"
                @click="showCheckOutModal = false"
                class="rounded-xl border border-stone-300 px-4 py-2.5 text-sm font-semibold hover:bg-stone-50 dark:border-zinc-700 dark:hover:bg-zinc-800"
              >
                Batal
              </button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>

    <!-- ── MODAL: TAMBAH & EDIT PENGHUNI (Fitur 18) ── -->
    <Teleport to="body">
      <div v-if="showTenantModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="closeTenantModal"></div>
        <div class="relative w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl dark:bg-zinc-900 dark:text-zinc-100 sm:p-8">
          <div class="flex items-center justify-between border-b border-stone-100 pb-4 dark:border-zinc-800">
            <h2 class="text-xl font-bold">{{ isEditingTenant ? 'Edit Data Penghuni' : 'Tambah Penghuni Baru' }}</h2>
            <button @click="closeTenantModal" class="rounded-lg p-1.5 text-stone-400 hover:bg-stone-100 dark:hover:bg-zinc-800">✕</button>
          </div>

          <p v-if="tenantError" class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-700 dark:bg-red-950/40 dark:text-red-300">
            {{ tenantError }}
          </p>

          <form @submit.prevent="saveTenant" class="mt-5 space-y-4">
            <div class="grid grid-cols-2 gap-3">
              <label class="block">
                <span class="mb-1 block text-xs font-semibold">Nama Lengkap <span class="text-red-500">*</span></span>
                <input v-model="tenantForm.name" required placeholder="Nama sesuai KTP" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800" />
              </label>

              <label class="block">
                <span class="mb-1 block text-xs font-semibold">Email Login <span class="text-red-500">*</span></span>
                <input v-model="tenantForm.email" type="email" required placeholder="penghuni@example.com" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800" />
              </label>
            </div>

            <div class="grid grid-cols-2 gap-3">
              <label class="block">
                <span class="mb-1 block text-xs font-semibold">
                  Kata Sandi Akun
                  <span v-if="isEditingTenant" class="text-stone-400 font-normal">(opsional)</span>
                  <span v-else class="text-red-500">*</span>
                </span>
                <input
                  v-model="tenantForm.password"
                  :required="!isEditingTenant"
                  type="password"
                  placeholder="Min. 8 karakter"
                  class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800"
                />
              </label>

              <label class="block">
                <span class="mb-1 block text-xs font-semibold">No. Telepon / WhatsApp <span class="text-red-500">*</span></span>
                <input v-model="tenantForm.phone" required placeholder="08123456789" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800" />
              </label>
            </div>

            <label class="block">
              <span class="mb-1 block text-xs font-semibold">Nomor KTP / NIK <span class="text-red-500">*</span></span>
              <input v-model="tenantForm.identity_number" required placeholder="16 digit NIK sesuai KTP" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800" />
            </label>

            <label class="block">
              <span class="mb-1 block text-xs font-semibold">Alamat Asal Sesuai KTP</span>
              <textarea v-model="tenantForm.address" rows="2" placeholder="Kota / Kabupaten asal penyewa..." class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800"></textarea>
            </label>

            <div class="flex gap-2 pt-2">
              <button type="submit" :disabled="tenantSubmitting" class="flex-1 rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800 disabled:opacity-60 transition-colors">
                {{ tenantSubmitting ? 'Menyimpan...' : (isEditingTenant ? 'Simpan Perubahan' : 'Daftarkan Penghuni') }}
              </button>
              <button type="button" @click="closeTenantModal" class="rounded-xl border border-stone-300 px-4 py-2.5 text-sm font-semibold hover:bg-stone-50 dark:border-zinc-700 dark:hover:bg-zinc-800">
                Batal
              </button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>

    <!-- ── MODAL: TAMBAH & EDIT PENGUMUMAN (Fitur 21) ── -->
    <Teleport to="body">
      <div v-if="showAnnouncementModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="closeAnnouncementModal"></div>
        <div class="relative w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl dark:bg-zinc-900 dark:text-zinc-100 sm:p-8">
          <div class="flex items-center justify-between border-b border-stone-100 pb-4 dark:border-zinc-800">
            <h2 class="text-xl font-bold">{{ isEditingAnnouncement ? 'Edit Pengumuman' : 'Buat Pengumuman Baru' }}</h2>
            <button @click="closeAnnouncementModal" class="rounded-lg p-1.5 text-stone-400 hover:bg-stone-100 dark:hover:bg-zinc-800">✕</button>
          </div>

          <p v-if="announcementError" class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-700 dark:bg-red-950/40 dark:text-red-300">
            {{ announcementError }}
          </p>

          <form @submit.prevent="saveAnnouncement" class="mt-5 space-y-4">
            <label class="block">
              <span class="mb-1 block text-xs font-semibold">Judul Pengumuman <span class="text-red-500">*</span></span>
              <input v-model="announcementForm.title" required placeholder="Contoh: Pemeliharaan Tandon Air Sabtu Depan" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800" />
            </label>

            <div class="grid grid-cols-2 gap-3">
              <label class="block">
                <span class="mb-1 block text-xs font-semibold">Kategori Pengumuman</span>
                <select v-model="announcementForm.category" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800">
                  <option value="info">Info Umum</option>
                  <option value="warning">Peringatan / Penting</option>
                  <option value="event">Agenda / Kegiatan</option>
                </select>
              </label>

              <div class="flex items-center pt-5">
                <label class="flex items-center gap-2 cursor-pointer">
                  <input v-model="announcementForm.is_pinned" type="checkbox" class="h-4 w-4 rounded text-emerald-600 focus:ring-emerald-500" />
                  <span class="text-xs font-semibold">📌 Sematkan di Atas</span>
                </label>
              </div>
            </div>

            <label class="block">
              <span class="mb-1 block text-xs font-semibold">Isi Pesan Pengumuman <span class="text-red-500">*</span></span>
              <textarea v-model="announcementForm.content" required rows="4" placeholder="Tuliskan isi pengumuman lengkap kepada para penghuni kos..." class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800"></textarea>
            </label>

            <div class="flex gap-2 pt-2">
              <button type="submit" :disabled="announcementSubmitting" class="flex-1 rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800 disabled:opacity-60 transition-colors">
                {{ announcementSubmitting ? 'Menerbitkan...' : (isEditingAnnouncement ? 'Simpan Perubahan' : 'Terbitkan Pengumuman') }}
              </button>
              <button type="button" @click="closeAnnouncementModal" class="rounded-xl border border-stone-300 px-4 py-2.5 text-sm font-semibold hover:bg-stone-50 dark:border-zinc-700 dark:hover:bg-zinc-800">
                Batal
              </button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>

    <!-- ── MODAL: CETAK / KWITANSI INVOICE (Fitur 12) ── -->
    <InvoiceModal :invoice="selectedInvoice" :show="showInvoiceModal" @close="showInvoiceModal = false" />

    <!-- ── MODAL: UBAH KATA SANDI (Fitur 22) ── -->
    <ChangePasswordModal :show="showChangePassword" @close="showChangePassword = false" />
  </section>
</template>
