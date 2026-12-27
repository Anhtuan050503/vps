import axios from 'axios'

const api = axios.create({
  baseURL: 'http://localhost:8000',
  headers: {
    Accept: 'application/json',
  },
  withCredentials: true,
  withXSRFToken: true,
})

api.interceptors.response.use(
  (response) => response,
  (error) => {
    const status = error.response?.status

    if (
      (status === 401 || status === 419) &&
      window.location.pathname !== '/login'
    ) {
      window.location.href = '/login'
    }

    return Promise.reject(error)
  },
)

export default api
