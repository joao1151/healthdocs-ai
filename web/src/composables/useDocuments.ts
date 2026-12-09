import { computed, onBeforeUnmount, ref } from 'vue'
import type { ApiClient } from '../api/client'
import type { DocumentItem } from '../types'

const POLL_MS = 3000

/** Document library state: listing, upload, delete, selection and polling while files are processed. */
export function useDocuments(client: ApiClient) {
  const documents = ref<DocumentItem[]>([])
  const selectedIds = ref<number[]>([])
  const loading = ref(false)
  const uploading = ref(false)
  const error = ref<string | null>(null)
  let timer: ReturnType<typeof setTimeout> | null = null

  const readyDocuments = computed(() => documents.value.filter((d) => d.status === 'ready'))
  const hasProcessing = computed(() => documents.value.some((d) => d.status === 'processing'))

  function schedulePoll() {
    if (timer) clearTimeout(timer)
    if (hasProcessing.value) timer = setTimeout(() => void refresh(true), POLL_MS)
  }

  async function refresh(silent = false) {
    if (!silent) loading.value = true
    try {
      documents.value = await client.listDocuments()
      const ids = new Set(documents.value.map((d) => d.id))
      selectedIds.value = selectedIds.value.filter((id) => ids.has(id))
      error.value = null
    } catch (e) {
      error.value = (e as Error).message
    } finally {
      loading.value = false
      schedulePoll()
    }
  }

  async function upload(file: File) {
    uploading.value = true
    error.value = null
    try {
      const doc = await client.uploadDocument(file)
      documents.value = [doc, ...documents.value]
      schedulePoll()
    } catch (e) {
      error.value = (e as Error).message
    } finally {
      uploading.value = false
    }
  }

  async function remove(id: number) {
    try {
      await client.deleteDocument(id)
      documents.value = documents.value.filter((d) => d.id !== id)
      selectedIds.value = selectedIds.value.filter((x) => x !== id)
    } catch (e) {
      error.value = (e as Error).message
    }
  }

  function toggle(id: number) {
    selectedIds.value = selectedIds.value.includes(id)
      ? selectedIds.value.filter((x) => x !== id)
      : [...selectedIds.value, id]
  }

  onBeforeUnmount(() => {
    if (timer) clearTimeout(timer)
  })

  return { documents, readyDocuments, selectedIds, loading, uploading, error, refresh, upload, remove, toggle }
}
