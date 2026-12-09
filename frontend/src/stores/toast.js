import { ref } from 'vue'
import { defineStore } from 'pinia'

export const useToastStore = defineStore('toast', () => {
  const toasts = ref([])
  let nextId = 1

  function add({ message, type = 'success', duration = 3500 }) {
    const id = nextId++
    const toast = { id, message, type }
    toasts.value.push(toast)

    if (duration > 0) {
      setTimeout(() => {
        remove(id)
      }, duration)
    }
    return id
  }

  function remove(id) {
    const idx = toasts.value.findIndex((t) => t.id === id)
    if (idx !== -1) {
      toasts.value.splice(idx, 1)
    }
  }

  function success(message, duration) {
    return add({ message, type: 'success', duration })
  }

  function error(message, duration) {
    return add({ message, type: 'error', duration })
  }

  function warning(message, duration) {
    return add({ message, type: 'warning', duration })
  }

  function info(message, duration) {
    return add({ message, type: 'info', duration })
  }

  return { toasts, add, remove, success, error, warning, info }
})
