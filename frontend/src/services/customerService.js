import api from './api'

export const customerService = {
  getAll(params = {}) {
    return api.get('/api/customers', { params })
  },

  getById(id) {
    return api.get(`/api/customers/${id}`)
  },

  create(data) {
    return api.post('/api/customers', data)
  },

  update(id, data) {
    return api.put(`/api/customers/${id}`, data)
  },

  remove(id) {
    return api.delete(`/api/customers/${id}`)
  },

  getTrash() {
    return api.get('/api/customers-trash')
  },

  restore(id) {
    return api.patch(`/api/customers/${id}/restore`)
  },
}
