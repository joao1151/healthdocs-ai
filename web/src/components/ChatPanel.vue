<script setup lang="ts">
import { nextTick, ref, watch } from 'vue'
import type { ChatMessage } from '../types'
import ChatMessageItem from './ChatMessageItem.vue'

const props = defineProps<{
  messages: ChatMessage[]
  pending: boolean
  disabled: boolean
  scopeLabel: string
}>()

const emit = defineEmits<{ ask: [question: string] }>()

const question = ref('')
const scroller = ref<HTMLElement | null>(null)

const suggestions = [
  'Quais são os sinais de alarme da dengue?',
  'Como deve ser feita a hidratação de um paciente com dengue?',
  'What are the warning signs of dengue?',
]

function submit(text = question.value) {
  if (!text.trim() || props.pending || props.disabled) return
  emit('ask', text)
  question.value = ''
}

watch(
  () => [props.messages.length, props.pending],
  async () => {
    await nextTick()
    scroller.value?.scrollTo({ top: scroller.value.scrollHeight, behavior: 'smooth' })
  },
)
</script>

<template>
  <section class="flex h-full min-h-0 min-w-0 flex-col">
    <div ref="scroller" class="flex-1 space-y-4 overflow-x-hidden overflow-y-auto p-4 md:p-6">
      <div v-if="!messages.length" class="mx-auto mt-8 max-w-xl text-center">
        <h2 class="text-xl font-semibold text-slate-900">Ask your documents</h2>
        <p class="mt-2 text-sm text-slate-600">
          Answers come only from the uploaded documents, with numbered citations pointing to the exact page.
          Ask in Portuguese or English.
        </p>
        <div class="mt-6 flex flex-col gap-2">
          <button
            v-for="s in suggestions"
            :key="s"
            type="button"
            class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-left text-sm text-slate-700 shadow-sm hover:border-teal-300 hover:bg-teal-50 disabled:opacity-50"
            :disabled="disabled"
            @click="submit(s)"
          >
            {{ s }}
          </button>
        </div>
      </div>

      <ChatMessageItem v-for="m in messages" :key="m.id" :message="m" />

      <div v-if="pending" class="flex items-center gap-2 text-sm text-slate-500" aria-live="polite">
        <span class="inline-flex gap-1">
          <span class="h-2 w-2 animate-bounce rounded-full bg-teal-600" />
          <span class="h-2 w-2 animate-bounce rounded-full bg-teal-600 [animation-delay:150ms]" />
          <span class="h-2 w-2 animate-bounce rounded-full bg-teal-600 [animation-delay:300ms]" />
        </span>
        Searching documents and writing the answer…
      </div>
    </div>

    <form class="border-t border-slate-200 bg-white p-3 md:p-4" @submit.prevent="submit()">
      <p class="mb-2 text-xs text-slate-500">Searching: {{ scopeLabel }}</p>
      <div class="flex gap-2">
        <input
          v-model="question"
          type="text"
          maxlength="500"
          class="flex-1 rounded-xl border border-slate-300 px-4 py-2.5 text-[15px] outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-100"
          :placeholder="disabled ? 'Upload or wait for a document to be ready…' : 'Ask a question about the documents…'"
          :disabled="disabled"
          aria-label="Question"
        />
        <button
          type="submit"
          class="rounded-xl bg-teal-700 px-5 text-sm font-semibold text-white hover:bg-teal-800 disabled:opacity-50"
          :disabled="pending || disabled || !question.trim()"
        >
          Ask
        </button>
      </div>
    </form>
  </section>
</template>
