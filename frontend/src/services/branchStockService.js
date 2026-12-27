import api from './api'

export const branchStockService = {
  getAll(params = {}) {
    return api.get('/api/branch-stocks', { params })
  },
}
