import api from './api'

export const vehicleService = {
  getAll(params = {}) {
    return api.get('/api/vehicles', { params })
  },

  getById(id) {
    return api.get(`/api/vehicles/${id}`)
  },

  create(data) {
    return api.post('/api/vehicles', data)
  },

  update(id, data) {
    return api.put(`/api/vehicles/${id}`, data)
  },

  remove(id) {
    return api.delete(`/api/vehicles/${id}`)
  },

  getTrash() {
    return api.get('/api/vehicles-trash')
  },

  restore(id) {
    return api.patch(`/api/vehicles/${id}/restore`)
  },
}
