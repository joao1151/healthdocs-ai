import type { ChatResponse, DocumentItem } from '../types'

export class ApiError extends Error {
  readonly status: number

  constructor(message: string, status: number) {
    super(message)
    this.name = 'ApiError'
    this.status = status
  }
}

export interface ApiClient {
  listDocuments(): Promise<DocumentItem[]>
  uploadDocument(file: File, title?: string): Promise<DocumentItem>
  deleteDocument(id: number): Promise<void>
  ask(question: string, documentIds: number[]): Promise<ChatResponse>
}

type FetchFn = typeof fetch

/**
 * Thin HTTP client for the Laravel API.
 * `fetchFn` is injected so the client can be tested without a network.
 */
export function createApiClient(baseUrl: string, fetchFn: FetchFn = fetch.bind(globalThis)): ApiClient {
  const root = baseUrl.replace(/\/+$/, '')

  async function request<T>(path: string, init: RequestInit = {}): Promise<T> {
    const response = await fetchFn(`${root}/api${path}`, {
      ...init,
      headers: { Accept: 'application/json', ...(init.headers ?? {}) },
    })

    if (!response.ok) {
      let message = `Request failed (${response.status})`
      try {
        const body = await response.json()
        if (body?.message) message = body.message
      } catch {
        // body was not JSON; keep the generic message
      }
      throw new ApiError(message, response.status)
    }

    if (response.status === 204) return undefined as T
    return (await response.json()) as T
  }

  return {
    async listDocuments() {
      const body = await request<{ data: DocumentItem[] }>('/documents')
      return body.data
    },

    async uploadDocument(file, title) {
      const form = new FormData()
      form.append('file', file)
      if (title) form.append('title', title)
      const body = await request<{ data: DocumentItem }>('/documents', { method: 'POST', body: form })
      return body.data
    },

    async deleteDocument(id) {
      await request<void>(`/documents/${id}`, { method: 'DELETE' })
    },

    ask(question, documentIds) {
      return request<ChatResponse>('/chat', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ question, document_ids: documentIds }),
      })
    },
  }
}

export const api = createApiClient(import.meta.env.VITE_API_URL ?? 'http://localhost:8000')
