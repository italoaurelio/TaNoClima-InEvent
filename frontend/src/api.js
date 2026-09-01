const BASE = '/api'

async function request(path, options = {}) { // Esse arquivo serve para interpretar a resposta do back
  const response = await fetch(BASE + path, {
    credentials: 'include',
    headers: { 'Content-Type': 'application/json' },
    ...options,
  })

  const data = response.status === 204 ? null : await response.json()

  if (!response.ok) {
    throw { status: response.status, data }
  }

  return data
}

export const api = {
  get:  (path)       => request(path),
  post: (path, body) => request(path, { method: 'POST',   body: JSON.stringify(body) }),
  put:  (path, body) => request(path, { method: 'PUT',    body: JSON.stringify(body) }),
  del:  (path)       => request(path, { method: 'DELETE' }),
}