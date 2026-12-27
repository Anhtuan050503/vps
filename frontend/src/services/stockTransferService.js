import api from './api'

export const stockTransferService = {
  getAll(params = {}) {
    return api.get('/api/stock-transfers', { params })
  },

  getById(id) {
    return api.get(`/api/stock-transfers/${id}`)
  },

  create(data) {
    return api.post('/api/stock-transfers', data)
  },
}
