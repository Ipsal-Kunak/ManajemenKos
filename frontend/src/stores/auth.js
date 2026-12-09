import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import api from '../services/api'

export const useAuthStore = defineStore('auth', () => {
  const token = ref(localStorage.getItem('kos_token'))
  const user = ref(JSON.parse(localStorage.getItem('kos_user') || 'null'))
  const loading = ref(false)

  const isAuthenticated = computed(() => Boolean(token.value && user.value))

  function setSession(payload) {
    token.value = payload.token
    user.value = payload.user
    localStorage.setItem('kos_token', payload.token)
    localStorage.setItem('kos_user', JSON.stringify(payload.user))
  }

  async function login(credentials) {
    loading.value = true
    try {
      const { data } = await api.post('/login', credentials)
      setSession(data)
      return data.user
    } finally {
      loading.value = false
    }
  }

  async function fetchUser() {
    const { data } = await api.get('/me')
    user.value = data.data
    localStorage.setItem('kos_user', JSON.stringify(data.data))
    return user.value
  }

  async function logout() {
    try {
      if (token.value) await api.post('/logout')
    } finally {
      token.value = null
      user.value = null
      localStorage.removeItem('kos_token')
      localStorage.removeItem('kos_user')
    }
  }

  return { token, user, loading, isAuthenticated, login, fetchUser, logout }
})
