import { describe, expect, it, vi } from 'vitest'
import { ApiError, createApiClient } from '../api/client'

const json = (body: unknown, status = 200) =>
  new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } })

describe('createApiClient', () => {
  it('posts the question and selected documents to /api/chat', async () => {
    const fetchFn = vi.fn().mockResolvedValue(json({ answer: 'ok', sources: [] }))
    const client = createApiClient('https://api.test/', fetchFn)

    const result = await client.ask('What is dengue?', [3])

    expect(result.answer).toBe('ok')
    const [url, init] = fetchFn.mock.calls[0]
    expect(url).toBe('https://api.test/api/chat')
    expect(init.method).toBe('POST')
    expect(JSON.parse(init.body)).toEqual({ question: 'What is dengue?', document_ids: [3] })
  })

  it('unwraps the data envelope when listing documents', async () => {
    const fetchFn = vi.fn().mockResolvedValue(json({ data: [{ id: 1, title: 'Doc' }] }))
    const docs = await createApiClient('https://api.test', fetchFn).listDocuments()
    expect(docs).toEqual([{ id: 1, title: 'Doc' }])
  })

  it('throws ApiError with the server message on failure', async () => {
    const fetchFn = vi.fn().mockResolvedValue(json({ message: 'Too many requests' }, 429))
    const promise = createApiClient('https://api.test', fetchFn).ask('x', [])
    await expect(promise).rejects.toBeInstanceOf(ApiError)
    await expect(createApiClient('https://api.test', vi.fn().mockResolvedValue(json({ message: 'Too many requests' }, 429))).ask('x', [])).rejects.toThrow('Too many requests')
  })
})
