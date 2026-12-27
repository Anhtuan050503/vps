import api from './api'

export const invoiceService = {
  getAll(params = {}) {
    return api.get('/api/invoices', { params })
  },

  getById(id) {
    return api.get(`/api/invoices/${id}`)
  },

  create(data) {
    return api.post('/api/invoices', data)
  },

  updateDraft(id, data) {
    return api.put(`/api/invoices/${id}/draft`, data)
  },

  confirm(id, data = {}) {
    return api.post(`/api/invoices/${id}/confirm`, data)
  },

  deleteDraft(id) {
    return api.delete(`/api/invoices/${id}/draft`)
  },

  addPayment(id, data) {
    return api.post(`/api/invoices/${id}/payments`, data)
  },
}
