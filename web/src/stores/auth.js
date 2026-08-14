import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '../lib/api'

export const useAuthStore = defineStore('auth', () => {
  const user = ref(null)
  const token = ref(localStorage.getItem('token') || null)
  const loading = ref(false)

  const isAuthenticated = computed(() => !!token.value)

  function setToken(value) {
    token.value = value
    if (value) {
      localStorage.setItem('token', value)
    } else {
      localStorage.removeItem('token')
    }
  }

  async function register(payload) {
    const { data } = await api.post('/register', payload)
    setToken(data.token)
    user.value = data.user
    return data.user
  }

  async function login(payload) {
    const { data } = await api.post('/login', payload)
    setToken(data.token)
    user.value = data.user
    return data.user
  }

  // Load the current user from the API (used on app boot / refresh).
  async function fetchUser() {
    if (!token.value) return null
    loading.value = true
    try {
      const { data } = await api.get('/me')
      user.value = data
      return data
    } catch (e) {
      setToken(null)
      user.value = null
      return null
    } finally {
      loading.value = false
    }
  }

  async function logout() {
    try {
      await api.post('/logout')
    } catch (e) {
      // ignore network errors on logout
    }
    setToken(null)
    user.value = null
  }

  return {
    user,
    token,
    loading,
    isAuthenticated,
    register,
    login,
    fetchUser,
    logout,
  }
})
