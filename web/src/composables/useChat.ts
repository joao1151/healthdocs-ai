import { ref } from 'vue'
import type { ApiClient } from '../api/client'
import type { ChatMessage } from '../types'

let counter = 0
const nextId = () => `m${Date.now()}-${counter++}`

/** Conversation state. Each question is answered independently (stateless RAG). */
export function useChat(client: ApiClient) {
  const messages = ref<ChatMessage[]>([])
  const pending = ref(false)

  async function ask(question: string, documentIds: number[]) {
    const text = question.trim()
    if (!text || pending.value) return

    messages.value.push({ id: nextId(), role: 'user', content: text })
    pending.value = true

    try {
      const { answer, sources } = await client.ask(text, documentIds)
      messages.value.push({ id: nextId(), role: 'assistant', content: answer, sources })
    } catch (e) {
      messages.value.push({
        id: nextId(),
        role: 'assistant',
        content: (e as Error).message || 'Something went wrong. Please try again.',
        error: true,
      })
    } finally {
      pending.value = false
    }
  }

  function reset() {
    messages.value = []
  }

  return { messages, pending, ask, reset }
}
