<script setup lang="ts">
import { ref } from 'vue'
import type { DocumentItem } from '../types'

defineProps<{
  documents: DocumentItem[]
  selectedIds: number[]
  uploading: boolean
  loading: boolean
  error: string | null
}>()

const emit = defineEmits<{
  upload: [file: File]
  remove: [id: number]
  toggle: [id: number]
}>()

const input = ref<HTMLInputElement | null>(null)

function onFileChange(event: Event) {
  const target = event.target as HTMLInputElement
  const file = target.files?.[0]
  if (file) emit('upload', file)
  target.value = ''
}

const statusLabel: Record<DocumentItem['status'], string> = {
  processing: 'Processing…',
  ready: 'Ready',
  failed: 'Failed',
}
</script>

<template>
  <aside class="flex h-full flex-col border-slate-200 bg-white md:border-r">
    <div class="border-b border-slate-200 p-4">
      <h2 class="text-sm font-semibold text-slate-900">Document library</h2>
      <p class="mt-1 text-xs text-slate-500">Select documents to narrow the search, or leave all unselected to search everything.</p>

      <input ref="input" type="file" accept="application/pdf" class="hidden" data-test="file-input" @change="onFileChange" />
      <button
        type="button"
        class="mt-3 w-full rounded-lg border border-dashed border-teal-400 px-3 py-2 text-sm font-medium text-teal-700 hover:bg-teal-50 disabled:opacity-50"
        :disabled="uploading"
        @click="input?.click()"
      >
        {{ uploading ? 'Uploading…' : '+ Upload PDF (max 10 MB)' }}
      </button>
      <p v-if="error" class="mt-2 text-xs text-red-600" role="alert">{{ error }}</p>
    </div>

    <div class="flex-1 overflow-y-auto p-2">
      <p v-if="loading && !documents.length" class="p-3 text-sm text-slate-500">Loading documents…</p>
      <p v-else-if="!documents.length" class="p-3 text-sm text-slate-500">No documents yet. Upload a PDF to start.</p>

      <ul class="space-y-1">
        <li v-for="doc in documents" :key="doc.id">
          <label
            class="group flex cursor-pointer items-start gap-3 rounded-lg p-2.5 hover:bg-slate-50"
            :class="{ 'cursor-not-allowed opacity-60': doc.status !== 'ready' }"
          >
            <input
              type="checkbox"
              class="mt-1 accent-teal-700"
              :checked="selectedIds.includes(doc.id)"
              :disabled="doc.status !== 'ready'"
              @change="emit('toggle', doc.id)"
            />
            <span class="min-w-0 flex-1">
              <span class="block truncate text-sm font-medium text-slate-800" :title="doc.title">{{ doc.title }}</span>
              <span class="mt-0.5 flex items-center gap-2 text-xs text-slate-500">
                <span
                  class="inline-block h-1.5 w-1.5 rounded-full"
                  :class="{
                    'bg-emerald-500': doc.status === 'ready',
                    'animate-pulse bg-amber-400': doc.status === 'processing',
                    'bg-red-500': doc.status === 'failed',
                  }"
                />
                {{ statusLabel[doc.status] }}
                <template v-if="doc.status === 'ready' && doc.pages"> · {{ doc.pages }} pages</template>
                <span v-if="doc.is_sample" class="rounded bg-slate-100 px-1 text-[10px] uppercase tracking-wide">sample</span>
              </span>
              <span v-if="doc.status === 'failed' && doc.error" class="mt-0.5 block text-xs text-red-600">{{ doc.error }}</span>
            </span>
            <button
              v-if="!doc.is_sample"
              type="button"
              class="invisible text-xs text-slate-400 hover:text-red-600 group-hover:visible"
              :aria-label="`Delete ${doc.title}`"
              @click.prevent="emit('remove', doc.id)"
            >
              Delete
            </button>
          </label>
        </li>
      </ul>
    </div>
  </aside>
</template>
