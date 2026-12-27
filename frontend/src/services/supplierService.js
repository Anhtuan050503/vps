import api from './api'

export const supplierService = {
  getAll(params = {}) {
    return api.get('/api/suppliers', { params })
  },

  getById(id) {
    return api.get(`/api/suppliers/${id}`)
  },

  create(data) {
    return api.post('/api/suppliers', data)
  },

  update(id, data) {
    return api.put(`/api/suppliers/${id}`, data)
  },

  remove(id) {
    return api.delete(`/api/suppliers/${id}`)
  },

  getTrash() {
    return api.get('/api/suppliers-trash')
  },

  restore(id) {
    return api.patch(`/api/suppliers/${id}/restore`)
  },

  forceDelete(id) {
    return api.delete(`/api/suppliers/${id}/force`)
  },
}
