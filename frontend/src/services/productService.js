import api from './api'

export const productService = {
  getAll(params = {}) {
    return api.get('/api/products', { params })
  },
  getById(id) {
    return api.get(`/api/products/${id}`)
  },
  create(data) {
    return api.post('/api/products', data)
  },
  update(id, data) {
    return api.put(`/api/products/${id}`, data)
  },
  remove(id) {
    return api.delete(`/api/products/${id}`)
  },
  getTrash() {
    return api.get('/api/products-trash')
  },
  restore(id) {
    return api.patch(`/api/products/${id}/restore`)
  },
  forceDelete(id) {
    return api.delete(`/api/products/${id}/force`)
  },
}
