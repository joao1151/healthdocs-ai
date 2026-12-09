import { describe, expect, it, vi } from 'vitest'
import type { ApiClient } from '../api/client'
import { useChat } from '../composables/useChat'

function fakeClient(ask: ApiClient['ask']): ApiClient {
  return { ask, listDocuments: vi.fn(), uploadDocument: vi.fn(), deleteDocument: vi.fn() }
}

describe('useChat', () => {
  it('adds the user question and the cited answer', async () => {
    const sources = [{ index: 1, document_id: 1, document_title: 'Guia', page: 4, excerpt: '...', score: 0.9 }]
    const chat = useChat(fakeClient(vi.fn().mockResolvedValue({ answer: 'Hydrate [1].', sources })))

    await chat.ask('  How to treat?  ', [])

    expect(chat.messages.value.map((m) => m.role)).toEqual(['user', 'assistant'])
    expect(chat.messages.value[0].content).toBe('How to treat?')
    expect(chat.messages.value[1].sources).toEqual(sources)
    expect(chat.pending.value).toBe(false)
  })

  it('ignores empty questions', async () => {
    const ask = vi.fn()
    const chat = useChat(fakeClient(ask))
    await chat.ask('   ', [])
    expect(ask).not.toHaveBeenCalled()
    expect(chat.messages.value).toHaveLength(0)
  })

  it('shows an error message when the API fails', async () => {
    const chat = useChat(fakeClient(vi.fn().mockRejectedValue(new Error('Server down'))))
    await chat.ask('Hi', [])
    expect(chat.messages.value[1]).toMatchObject({ role: 'assistant', content: 'Server down', error: true })
  })
})
