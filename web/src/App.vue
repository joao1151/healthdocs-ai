<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { api } from './api/client'
import ChatPanel from './components/ChatPanel.vue'
import DocumentSidebar from './components/DocumentSidebar.vue'
import { useChat } from './composables/useChat'
import { useDocuments } from './composables/useDocuments'

const docs = useDocuments(api)
const chat = useChat(api)
const showLibrary = ref(false)

const scopeLabel = computed(() => {
  const n = docs.selectedIds.value.length
  if (n === 0) return `all ready documents (${docs.readyDocuments.value.length})`
  return `${n} selected document${n > 1 ? 's' : ''}`
})

onMounted(() => docs.refresh())
</script>

<template>
  <div class="flex h-full flex-col">
    <header class="flex items-center gap-3 border-b border-slate-200 bg-white px-4 py-3">
      <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-700 text-sm font-bold text-white">H</div>
      <div class="min-w-0">
        <h1 class="text-base font-semibold leading-tight text-slate-900">HealthDocs AI</h1>
        <p class="truncate text-xs text-slate-500">Chat with public health documents · RAG with cited sources</p>
      </div>
      <button
        type="button"
        class="ml-auto rounded-lg border border-slate-200 px-3 py-1.5 text-sm md:hidden"
        @click="showLibrary = !showLibrary"
      >
        {{ showLibrary ? 'Chat' : 'Documents' }}
      </button>
      <button
        v-if="chat.messages.value.length"
        type="button"
        class="hidden rounded-lg border border-slate-200 px-3 py-1.5 text-sm text-slate-600 hover:bg-slate-50 md:ml-auto md:block"
        @click="chat.reset()"
      >
        New chat
      </button>
    </header>

    <main class="grid min-h-0 flex-1 md:grid-cols-[300px_minmax(0,1fr)]">
      <DocumentSidebar
        :class="showLibrary ? 'block' : 'hidden md:flex'"
        :documents="docs.documents.value"
        :selected-ids="docs.selectedIds.value"
        :uploading="docs.uploading.value"
        :loading="docs.loading.value"
        :error="docs.error.value"
        @upload="docs.upload"
        @remove="docs.remove"
        @toggle="docs.toggle"
      />
      <ChatPanel
        :class="showLibrary ? 'hidden md:flex' : 'flex'"
        :messages="chat.messages.value"
        :pending="chat.pending.value"
        :disabled="docs.readyDocuments.value.length === 0"
        :scope-label="scopeLabel"
        @ask="(q) => chat.ask(q, docs.selectedIds.value)"
      />
    </main>
  </div>
</template>
