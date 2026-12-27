import { defineStore } from 'pinia'
import api from '@/services/api'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    loading: false,
    initialized: false,
  }),

  getters: {
    isAuthenticated: (state) => Boolean(state.user),
  },

  actions: {
    async login(credentials) {
      this.loading = true

      try {
        await api.get('/sanctum/csrf-cookie')
        const response = await api.post('/login', credentials)
        this.user = response.data.user
        this.initialized = true
      } finally {
        this.loading = false
      }
    },

    async fetchUser() {
      try {
        const response = await api.get('/user')
        this.user = response.data
      } catch {
        this.user = null
      } finally {
        this.initialized = true
      }
    },

    async logout() {
  this.loading = true

  try {
    await api.post('/logout')
  } finally {
    this.user = null
    this.initialized = true
    this.loading = false
  }
},

  },
})
