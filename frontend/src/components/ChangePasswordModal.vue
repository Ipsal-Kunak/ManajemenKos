<script setup>
import { ref } from 'vue'
import api from '../services/api'

const props = defineProps({
  show: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['close'])

const currentPassword = ref('')
const password = ref('')
const passwordConfirmation = ref('')
const submitting = ref(false)
const errorMsg = ref('')
const successMsg = ref('')

function resetForm() {
  currentPassword.value = ''
  password.value = ''
  passwordConfirmation.value = ''
  errorMsg.value = ''
  successMsg.value = ''
}

function close() {
  resetForm()
  emit('close')
}

async function submitChangePassword() {
  if (password.value !== passwordConfirmation.value) {
    errorMsg.value = 'Konfirmasi kata sandi baru tidak cocok.'
    return
  }
  submitting.value = true
  errorMsg.value = ''
  successMsg.value = ''

  try {
    const res = await api.patch('/change-password', {
      current_password: currentPassword.value,
      password: password.value,
      password_confirmation: passwordConfirmation.value,
    })
    successMsg.value = res.data?.message || 'Kata sandi berhasil diperbarui.'
    setTimeout(() => {
      close()
    }, 1500)
  } catch (err) {
    errorMsg.value =
      Object.values(err.response?.data?.errors || {}).flat()[0] ||
      err.response?.data?.message ||
      'Gagal mengubah kata sandi.'
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <Teleport to="body">
    <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="close"></div>
      <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl dark:bg-zinc-900 dark:text-zinc-100 sm:p-7">
        <div class="flex items-center justify-between border-b border-stone-100 pb-3.5 dark:border-zinc-800">
          <div class="flex items-center gap-2">
            <span class="rounded-lg bg-emerald-100 p-1.5 text-xs text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">🔐</span>
            <h2 class="text-xl font-bold">Ubah Kata Sandi</h2>
          </div>
          <button @click="close" class="rounded-lg p-1.5 text-stone-400 hover:bg-stone-100 dark:hover:bg-zinc-800">✕</button>
        </div>

        <p v-if="successMsg" class="mt-4 rounded-xl bg-emerald-50 p-3 text-sm font-semibold text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
          ✓ {{ successMsg }}
        </p>

        <p v-if="errorMsg" class="mt-4 rounded-xl bg-red-50 p-3 text-sm text-red-700 dark:bg-red-950/40 dark:text-red-300">
          {{ errorMsg }}
        </p>

        <form @submit.prevent="submitChangePassword" class="mt-5 space-y-4">
          <label class="block">
            <span class="mb-1 block text-xs font-semibold">Kata Sandi Saat Ini <span class="text-red-500">*</span></span>
            <input
              v-model="currentPassword"
              required
              type="password"
              placeholder="Masukkan kata sandi lama"
              class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800"
            />
          </label>

          <label class="block">
            <span class="mb-1 block text-xs font-semibold">Kata Sandi Baru <span class="text-red-500">*</span></span>
            <input
              v-model="password"
              required
              type="password"
              minlength="8"
              placeholder="Minimal 8 karakter"
              class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800"
            />
          </label>

          <label class="block">
            <span class="mb-1 block text-xs font-semibold">Konfirmasi Kata Sandi Baru <span class="text-red-500">*</span></span>
            <input
              v-model="passwordConfirmation"
              required
              type="password"
              minlength="8"
              placeholder="Ketik ulang kata sandi baru"
              class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-800"
            />
          </label>

          <div class="flex gap-2 pt-2">
            <button
              type="submit"
              :disabled="submitting"
              class="flex-1 rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800 disabled:opacity-60 transition-colors shadow-sm"
            >
              {{ submitting ? 'Menyimpan...' : 'Perbarui Kata Sandi' }}
            </button>
            <button
              type="button"
              @click="close"
              class="rounded-xl border border-stone-300 px-4 py-2.5 text-sm font-semibold hover:bg-stone-50 dark:border-zinc-700 dark:hover:bg-zinc-800"
            >
              Batal
            </button>
          </div>
        </form>
      </div>
    </div>
  </Teleport>
</template>
