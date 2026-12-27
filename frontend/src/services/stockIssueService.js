import api from './api'

export const stockIssueService = {
  getAll(params = {}) {
    return api.get('/api/stock-issues', { params })
  },

  getById(id) {
    return api.get(`/api/stock-issues/${id}`)
  },

  create(data) {
    return api.post('/api/stock-issues', data)
  },
}
