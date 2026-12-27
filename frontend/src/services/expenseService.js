import api from './api'

export const expenseService = {
  getAll(params = {}) {
    return api.get('/api/expenses', { params })
  },

  getById(id) {
    return api.get(`/api/expenses/${id}`)
  },

  create(data) {
    return api.post('/api/expenses', data)
  },

  update(id, data) {
    return api.put(`/api/expenses/${id}`, data)
  },

  remove(id) {
    return api.delete(`/api/expenses/${id}`)
  },
}
