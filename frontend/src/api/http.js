import axios from 'axios'

const http = axios.create({
  baseURL: '/api',
  headers: { Accept: 'application/json' },
  timeout: 30000,
})

export function validationErrors(error) {
  return error.response?.status === 422 ? error.response.data.errors : null
}

export function errorMessage(error, fallback = 'Não foi possível concluir a operação.') {
  if (!error.response) {
    return 'Não foi possível conectar à API. Verifique se o backend está rodando.'
  }

  return error.response.data?.message || fallback
}

export default http
