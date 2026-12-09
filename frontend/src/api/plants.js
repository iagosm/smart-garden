import http from './http'

export async function listPlants() {
  const { data } = await http.get('/plants')
  return data.data
}

export async function createPlant(payload) {
  const { data } = await http.post('/plants', payload)
  return data.data
}

export async function updatePlant(id, payload) {
  const { data } = await http.put(`/plants/${id}`, payload)
  return data.data
}

export function deletePlant(id) {
  return http.delete(`/plants/${id}`)
}
