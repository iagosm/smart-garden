import http from './http'

export async function createAnalysis(payload) {
  const { data } = await http.post('/analyses', payload)
  return data.data
}

export async function listAnalyses({ plantId = null, processing = null, page = 1 } = {}) {
  const { data } = await http.get('/analyses', {
    params: { plantId: plantId ?? undefined, processing: processing ?? undefined, page },
  })

  return data
}
