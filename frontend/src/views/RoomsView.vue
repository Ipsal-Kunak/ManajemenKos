<script setup>
import { ref, computed, onMounted } from 'vue'
import api from '../services/api'

const rooms = ref([])
const loading = ref(true)
const error = ref('')

// ── Search & Filter State (Fitur 19) ─────────────────────────────────────────
const searchQuery = ref('')
const selectedType = ref('all')
const selectedPriceRange = ref('all')
const selectedSort = ref('default')

// Dynamic list of room types
const availableTypes = computed(() => {
  const types = new Set(rooms.value.map((r) => r.type).filter(Boolean))
  return ['all', ...Array.from(types)]
})

const hasActiveFilters = computed(() => {
  return searchQuery.value.trim() !== '' || selectedType.value !== 'all' || selectedPriceRange.value !== 'all' || selectedSort.value !== 'default'
})

function resetFilters() {
  searchQuery.value = ''
  selectedType.value = 'all'
  selectedPriceRange.value = 'all'
  selectedSort.value = 'default'
}

// Filtered & Sorted Rooms
const filteredRooms = computed(() => {
  let result = rooms.value.slice()

  // 1. Text Search
  if (searchQuery.value.trim()) {
    const q = searchQuery.value.toLowerCase()
    result = result.filter(
      (r) =>
        r.number?.toLowerCase().includes(q) ||
        r.type?.toLowerCase().includes(q) ||
        r.facilities?.toLowerCase().includes(q)
    )
  }

  // 2. Type Filter
  if (selectedType.value !== 'all') {
    result = result.filter((r) => r.type?.toLowerCase() === selectedType.value.toLowerCase())
  }

  // 3. Price Range Filter
  if (selectedPriceRange.value === 'under_15') {
    result = result.filter((r) => Number(r.monthly_price) < 1500000)
  } else if (selectedPriceRange.value === '15_to_25') {
    result = result.filter((r) => Number(r.monthly_price) >= 1500000 && Number(r.monthly_price) <= 2500000)
  } else if (selectedPriceRange.value === 'above_25') {
    result = result.filter((r) => Number(r.monthly_price) > 2500000)
  }

  // 4. Sorting
  if (selectedSort.value === 'price_asc') {
    result.sort((a, b) => Number(a.monthly_price) - Number(b.monthly_price))
  } else if (selectedSort.value === 'price_desc') {
    result.sort((a, b) => Number(b.monthly_price) - Number(a.monthly_price))
  } else if (selectedSort.value === 'number') {
    result.sort((a, b) => (a.number || '').localeCompare(b.number || ''))
  }

  return result
})

// ── Image Zoom Modal (Fitur 20) ──────────────────────────────────────────────
const zoomedImage = ref(null)

function openImageZoom(imgUrl, roomNum) {
  zoomedImage.value = { url: imgUrl, title: `Kamar ${roomNum}` }
}

function closeImageZoom() {
  zoomedImage.value = null
}

// ── Booking Modal (Fitur 8) ──────────────────────────────────────────────────
const bookingRoom = ref(null)
const bookingForm = ref({ applicant_name: '', applicant_email: '', applicant_phone: '', planned_check_in: '', notes: '' })
const bookingSubmitting = ref(false)
const bookingSuccess = ref(false)
const bookingError = ref('')

async function loadRooms() {
  loading.value = true
  error.value = ''
  try {
    const res = await api.get('/rooms/available')
    rooms.value = res.data.data
  } catch {
    error.value = 'Gagal memuat data kamar. Pastikan server backend berjalan.'
  } finally {
    loading.value = false
  }
}

function openBooking(room) {
  bookingRoom.value = room
  bookingForm.value = { applicant_name: '', applicant_email: '', applicant_phone: '', planned_check_in: '', notes: '' }
  bookingSuccess.value = false
  bookingError.value = ''
}

function closeBooking() {
  bookingRoom.value = null
}

async function submitBooking() {
  bookingSubmitting.value = true
  bookingError.value = ''
  try {
    await api.post(`/rooms/${bookingRoom.value.id}/bookings`, bookingForm.value)
    bookingSuccess.value = true
  } catch (e) {
    bookingError.value =
      Object.values(e.response?.data?.errors || {}).flat()[0] ||
      e.response?.data?.message ||
      'Gagal mengajukan booking.'
  } finally {
    bookingSubmitting.value = false
  }
}

function fmt(n) {
  return Number(n || 0).toLocaleString('id-ID')
}

const today = new Date().toISOString().slice(0, 10)

onMounted(loadRooms)
</script>

<template>
  <section class="space-y-8">
    <!-- Hero / Title -->
    <div>
      <h1 class="text-3xl font-black tracking-tight sm:text-4xl text-stone-900 dark:text-zinc-100">
        Pilihan Kamar Kost Tersedia
      </h1>
      <p class="mt-2 text-stone-600 dark:text-zinc-400">
        Temukan kamar kos impian yang bersih, nyaman, dan berfasilitas lengkap dengan harga sewa transparan.
      </p>
    </div>

    <!-- ── SEARCH & FILTER CONTROLS (Fitur 19) ── -->
    <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 transition-colors">
      <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <!-- Search Input -->
        <div>
          <label class="mb-1 block text-xs font-semibold text-stone-500">Cari Kamar / Fasilitas</label>
          <div class="relative">
            <span class="absolute left-3 top-2.5 text-stone-400">🔍</span>
            <input
              v-model="searchQuery"
              placeholder="Contoh: A-01, AC, Wi-Fi..."
              class="w-full rounded-xl border border-stone-300 bg-stone-50 pl-9 pr-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800 focus:bg-white transition-all"
            />
          </div>
        </div>

        <!-- Tipe Kamar Filter -->
        <div>
          <label class="mb-1 block text-xs font-semibold text-stone-500">Tipe Kamar</label>
          <select
            v-model="selectedType"
            class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800 transition-all capitalize"
          >
            <option value="all">Semua Tipe</option>
            <option v-for="t in availableTypes.filter(x => x !== 'all')" :key="t" :value="t">
              {{ t }}
            </option>
          </select>
        </div>

        <!-- Rentang Harga Filter -->
        <div>
          <label class="mb-1 block text-xs font-semibold text-stone-500">Rentang Harga Sewa</label>
          <select
            v-model="selectedPriceRange"
            class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800 transition-all"
          >
            <option value="all">Semua Harga</option>
            <option value="under_15">&lt; Rp 1.500.000 / bln</option>
            <option value="15_to_25">Rp 1.500.000 - 2.500.000</option>
            <option value="above_25">&gt; Rp 2.500.000 / bln</option>
          </select>
        </div>

        <!-- Urutkan / Sort -->
        <div>
          <label class="mb-1 block text-xs font-semibold text-stone-500">Urutkan</label>
          <select
            v-model="selectedSort"
            class="w-full rounded-xl border border-stone-300 bg-stone-50 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800 transition-all"
          >
            <option value="default">Rekomendasi</option>
            <option value="price_asc">Harga Terendah</option>
            <option value="price_desc">Harga Tertinggi</option>
            <option value="number">Nomor Kamar (A-Z)</option>
          </select>
        </div>
      </div>

      <!-- Active Filters Bar -->
      <div v-if="hasActiveFilters" class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-stone-100 pt-3 dark:border-zinc-800">
        <span class="text-xs text-stone-500">
          Menampilkan <strong>{{ filteredRooms.length }}</strong> dari total {{ rooms.length }} kamar tersedia.
        </span>
        <button
          @click="resetFilters"
          class="text-xs font-semibold text-rose-600 hover:text-rose-700 dark:text-rose-400"
        >
          ✕ Reset Semua Filter
        </button>
      </div>
    </div>

    <!-- Error State -->
    <div v-if="error" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800 dark:border-red-800 dark:bg-red-950 dark:text-red-300">
      {{ error }}
    </div>

    <!-- Loading Skeleton -->
    <div v-else-if="loading" class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
      <div v-for="n in 3" :key="n" class="h-80 animate-pulse rounded-2xl bg-stone-200/60 dark:bg-zinc-800"></div>
    </div>

    <!-- Empty State -->
    <div v-else-if="filteredRooms.length === 0" class="py-16 text-center rounded-2xl border border-dashed border-stone-300 dark:border-zinc-800">
      <span class="text-4xl block mb-2">🔍</span>
      <p class="text-lg font-bold text-stone-700 dark:text-zinc-200">Tidak ada kamar yang sesuai kriteria pencarian.</p>
      <p class="mt-1 text-sm text-stone-500">Coba ubah kata kunci atau hapus filter harga dan tipe kamar.</p>
      <button
        v-if="hasActiveFilters"
        @click="resetFilters"
        class="mt-4 rounded-xl bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-800 shadow-sm transition-colors"
      >
        Tampilkan Semua Kamar
      </button>
    </div>

    <!-- ── ROOM CARDS WITH GALLERY & IMAGES (Fitur 20) ── -->
    <div v-else class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
      <article
        v-for="room in filteredRooms"
        :key="room.id"
        class="group flex flex-col overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm transition-all duration-200 hover:-translate-y-1 hover:shadow-lg dark:border-zinc-800 dark:bg-zinc-900"
      >
        <!-- Room Photo / Gallery Thumbnail (Fitur 20) -->
        <div class="relative h-48 w-full overflow-hidden bg-stone-100 dark:bg-zinc-800">
          <img
            v-if="room.image_path"
            :src="`http://localhost:8000/storage/${room.image_path}`"
            :alt="`Foto Kamar ${room.number}`"
            class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105 cursor-pointer"
            @click="openImageZoom(`http://localhost:8000/storage/${room.image_path}`, room.number)"
          />
          <!-- Elegant Fallback Gradient if no uploaded photo -->
          <div
            v-else
            class="flex h-full w-full flex-col items-center justify-center bg-gradient-to-br from-emerald-600/80 to-teal-800/90 text-white p-4 text-center"
          >
            <span class="text-4xl mb-1 drop-shadow">🛏️</span>
            <span class="font-extrabold tracking-wide text-lg drop-shadow">Kamar {{ room.number }}</span>
            <span class="text-xs text-emerald-100 uppercase tracking-widest font-semibold mt-0.5">{{ room.type }}</span>
          </div>

          <!-- Badges on Image -->
          <div class="absolute top-3 left-3 flex gap-2">
            <span class="rounded-lg bg-black/60 px-2.5 py-1 text-xs font-bold text-white backdrop-blur-md">
              Kamar {{ room.number }}
            </span>
            <span class="rounded-lg bg-emerald-700 px-2.5 py-1 text-xs font-semibold text-white shadow-sm">
              Tersedia
            </span>
          </div>

          <span class="absolute bottom-3 right-3 rounded-lg bg-white/90 px-2.5 py-0.5 text-xs font-bold text-stone-800 backdrop-blur-sm dark:bg-zinc-900/90 dark:text-zinc-100 capitalize">
            {{ room.type }}
          </span>
        </div>

        <!-- Room Details -->
        <div class="flex flex-1 flex-col p-5">
          <!-- Price -->
          <div>
            <span class="text-xs text-stone-500 uppercase font-semibold tracking-wider">Biaya Sewa</span>
            <p class="text-2xl font-black text-stone-900 dark:text-zinc-100">
              Rp {{ fmt(room.monthly_price) }}
              <span class="text-xs font-normal text-stone-500">/ bulan</span>
            </p>
          </div>

          <!-- Facilities -->
          <div class="mt-4 flex-1">
            <span class="text-xs text-stone-400 font-semibold uppercase">Fasilitas Termasuk:</span>
            <p class="mt-1 text-xs text-stone-600 dark:text-zinc-300 leading-relaxed line-clamp-3">
              {{ room.facilities || 'Kasur, Lemari, Meja, Wi-Fi' }}
            </p>
          </div>

          <!-- Action Button -->
          <button
            @click="openBooking(room)"
            class="mt-5 w-full rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-all hover:bg-emerald-800 active:scale-95"
          >
            Booking Kamar Ini
          </button>
        </div>
      </article>
    </div>

    <!-- ── MODAL: IMAGE ZOOM / GALLERY (Fitur 20) ── -->
    <Teleport to="body">
      <div
        v-if="zoomedImage"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-md"
        @click="closeImageZoom"
      >
        <div class="relative max-w-4xl max-h-[90vh] overflow-hidden rounded-2xl bg-black" @click.stop>
          <img :src="zoomedImage.url" :alt="zoomedImage.title" class="max-h-[80vh] w-auto object-contain mx-auto" />
          <div class="flex items-center justify-between p-4 bg-zinc-900 text-white">
            <span class="font-bold text-sm">{{ zoomedImage.title }}</span>
            <button @click="closeImageZoom" class="rounded-lg bg-zinc-800 px-3 py-1 text-xs hover:bg-zinc-700">
              Tutup ✕
            </button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- ── MODAL: BOOKING (Fitur 8) ── -->
    <Teleport to="body">
      <Transition name="modal">
        <div v-if="bookingRoom" class="fixed inset-0 z-50 flex items-end justify-center sm:items-center p-4">
          <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="closeBooking"></div>

          <div class="relative w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl dark:bg-zinc-900 dark:text-zinc-100 sm:p-8 z-10">
            <!-- Success State -->
            <div v-if="bookingSuccess" class="py-6 text-center">
              <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-2xl dark:bg-emerald-900/50">
                ✓
              </div>
              <h2 class="mt-4 text-xl font-bold">Booking Terkirim!</h2>
              <p class="mt-2 text-stone-500 text-sm">
                Pengajuan booking untuk <strong>Kamar {{ bookingRoom.number }}</strong> berhasil dikirim. Admin akan menghubungi Anda via WhatsApp/Email segera.
              </p>
              <button @click="closeBooking" class="mt-6 w-full rounded-xl bg-emerald-700 px-4 py-2.5 font-semibold text-white hover:bg-emerald-800">
                Tutup
              </button>
            </div>

            <!-- Form State -->
            <template v-else>
              <div class="flex items-start justify-between">
                <div>
                  <h2 class="text-xl font-bold">Ajukan Booking Kamar</h2>
                  <p class="mt-1 text-sm text-stone-500">
                    Kamar {{ bookingRoom.number }} ({{ bookingRoom.type }}) · Rp {{ fmt(bookingRoom.monthly_price) }}/bulan
                  </p>
                </div>
                <button @click="closeBooking" class="rounded-lg p-1.5 hover:bg-stone-100 dark:hover:bg-zinc-800 text-stone-500">
                  ✕
                </button>
              </div>

              <p v-if="bookingError" class="mt-3 rounded-lg bg-red-50 p-3 text-sm text-red-700 dark:bg-red-950/40 dark:text-red-300">
                {{ bookingError }}
              </p>

              <form @submit.prevent="submitBooking" class="mt-5 space-y-4">
                <label class="block">
                  <span class="mb-1 block text-xs font-semibold">Nama Lengkap <span class="text-red-500">*</span></span>
                  <input
                    v-model="bookingForm.applicant_name"
                    required
                    type="text"
                    placeholder="Nama sesuai KTP"
                    class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800"
                  />
                </label>
                <div class="grid grid-cols-2 gap-3">
                  <label class="block">
                    <span class="mb-1 block text-xs font-semibold">Email <span class="text-red-500">*</span></span>
                    <input
                      v-model="bookingForm.applicant_email"
                      required
                      type="email"
                      placeholder="email@example.com"
                      class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800"
                    />
                  </label>
                  <label class="block">
                    <span class="mb-1 block text-xs font-semibold">No. Telepon / WhatsApp <span class="text-red-500">*</span></span>
                    <input
                      v-model="bookingForm.applicant_phone"
                      required
                      type="tel"
                      placeholder="08123456789"
                      class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800"
                    />
                  </label>
                </div>
                <label class="block">
                  <span class="mb-1 block text-xs font-semibold">Rencana Tanggal Masuk <span class="text-red-500">*</span></span>
                  <input
                    v-model="bookingForm.planned_check_in"
                    required
                    type="date"
                    :min="today"
                    class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800"
                  />
                </label>
                <label class="block">
                  <span class="mb-1 block text-xs font-semibold">Catatan Tambahan <span class="text-stone-400 font-normal">(opsional)</span></span>
                  <textarea
                    v-model="bookingForm.notes"
                    rows="2"
                    placeholder="Pertanyaan khusus atau preferensi..."
                    class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800"
                  ></textarea>
                </label>
                <div class="flex gap-2 pt-1">
                  <button
                    type="submit"
                    :disabled="bookingSubmitting"
                    class="flex-1 rounded-xl bg-emerald-700 px-4 py-2.5 font-semibold text-white hover:bg-emerald-800 disabled:opacity-60 transition-colors shadow-sm"
                  >
                    {{ bookingSubmitting ? 'Mengirim...' : 'Kirim Pengajuan Booking' }}
                  </button>
                  <button
                    type="button"
                    @click="closeBooking"
                    class="rounded-xl border border-stone-300 px-4 py-2.5 font-semibold hover:bg-stone-50 dark:border-zinc-700 dark:hover:bg-zinc-800"
                  >
                    Batal
                  </button>
                </div>
              </form>
            </template>
          </div>
        </div>
      </Transition>
    </Teleport>
  </section>
</template>

<style scoped>
.modal-enter-active,
.modal-leave-active {
  transition: opacity 0.2s ease;
}
.modal-enter-from,
.modal-leave-to {
  opacity: 0;
}
</style>
