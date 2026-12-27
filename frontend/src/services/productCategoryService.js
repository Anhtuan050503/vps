import api from './api'

export const productCategoryService = {
  getAll(params = {}) {
    return api.get('/api/product-categories', { params })
  },

  getById(id) {
    return api.get(`/api/product-categories/${id}`)
  },

  create(data) {
    return api.post('/api/product-categories', data)
  },

  update(id, data) {
    return api.put(`/api/product-categories/${id}`, data)
  },
  getTrash(params = {}) {
  return api.get('/api/product-categories-trash', { params })
},
restore(id) {
  return api.patch(`/api/product-categories/${id}/restore`)
},
forceDelete(id) {
  return api.delete(`/api/product-categories/${id}/force`)
},

  remove(id) {
    return api.delete(`/api/product-categories/${id}`)
  },
}
