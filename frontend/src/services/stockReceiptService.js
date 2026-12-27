import api from './api'

export const stockReceiptService = {
  getAll(params = {}) {
    return api.get('/api/stock-receipts', { params })
  },

  getById(id) {
    return api.get(`/api/stock-receipts/${id}`)
  },

  create(data) {
    return api.post('/api/stock-receipts', data)
  },
}
