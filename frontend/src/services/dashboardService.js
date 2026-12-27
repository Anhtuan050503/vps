import api from './api'

export const dashboardService = {
  getSummary(params = {}) {
    return api.get('/api/dashboard', { params })
  },
}
