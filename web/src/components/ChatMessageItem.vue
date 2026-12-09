<script setup lang="ts">
import { computed, ref } from 'vue'
import type { ChatMessage } from '../types'
import { splitCitations } from '../utils/citations'

const props = defineProps<{ message: ChatMessage }>()

const parts = computed(() => splitCitations(props.message.content))
const highlighted = ref<number | null>(null)
const isUser = computed(() => props.message.role === 'user')
</script>

<template>
  <div class="flex" :class="isUser ? 'justify-end' : 'justify-start'">
    <div
      class="max-w-[85%] min-w-0 break-words rounded-2xl px-4 py-3 text-[15px] leading-relaxed"
      :class="[
        isUser ? 'bg-teal-700 text-white rounded-br-sm' : 'bg-white border border-slate-200 rounded-bl-sm shadow-sm',
        message.error ? 'border-red-300 bg-red-50 text-red-800' : '',
      ]"
      data-test="bubble"
    >
      <p class="whitespace-pre-wrap">
        <template v-for="(part, i) in parts" :key="i">
          <span v-if="part.type === 'text'">{{ part.value }}</span>
          <button
            v-else
            type="button"
            class="mx-0.5 inline-flex h-5 min-w-5 items-center justify-center rounded bg-teal-100 px-1 align-text-top text-xs font-semibold text-teal-800 hover:bg-teal-200"
            :aria-label="`Show source ${part.index}`"
            data-test="cite"
            @click="highlighted = highlighted === part.index ? null : part.index"
          >
            {{ part.index }}
          </button>
        </template>
      </p>

      <div v-if="message.sources?.length" class="mt-3 border-t border-slate-100 pt-3">
        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Sources</p>
        <ul class="space-y-2">
          <li
            v-for="source in message.sources"
            :key="source.index"
            class="rounded-lg border p-2.5 text-sm transition-colors"
            :class="highlighted === source.index ? 'border-teal-400 bg-teal-50' : 'border-slate-200 bg-slate-50'"
            data-test="source"
          >
            <div class="flex items-center gap-2 font-medium text-slate-700">
              <span class="rounded bg-teal-100 px-1.5 text-xs font-semibold text-teal-800">{{ source.index }}</span>
              <span class="truncate">{{ source.document_title }}</span>
              <span class="ml-auto shrink-0 text-xs text-slate-500">p. {{ source.page }}</span>
            </div>
            <p class="mt-1 line-clamp-3 text-slate-600">{{ source.excerpt }}</p>
          </li>
        </ul>
      </div>
    </div>
  </div>
</template>
