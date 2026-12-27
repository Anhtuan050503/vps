import api from './api'

export const branchService = {
  getAll(params = {}) {
    return api.get('/api/branches', { params })
  },
  getTrash(params = {}) {
  return api.get('/api/branches-trash', { params })
},

restore(id) {
  return api.patch(`/api/branches/${id}/restore`)
},

forceDelete(id) {
  return api.delete(`/api/branches/${id}/force`)
},

  getById(id) {
    return api.get(`/api/branches/${id}`)
  },

  create(data) {
    return api.post('/api/branches', data)
  },

  update(id, data) {
    return api.put(`/api/branches/${id}`, data)
  },

  remove(id) {
    return api.delete(`/api/branches/${id}`)
  },
}
