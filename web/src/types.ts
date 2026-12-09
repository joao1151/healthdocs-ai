export type DocumentStatus = 'processing' | 'ready' | 'failed'

export interface DocumentItem {
  id: number
  title: string
  filename: string
  pages: number | null
  chunks_count: number
  status: DocumentStatus
  error: string | null
  is_sample: boolean
  created_at: string
}

export interface Source {
  index: number
  document_id: number
  document_title: string
  page: number
  excerpt: string
  score: number
}

export interface ChatResponse {
  answer: string
  sources: Source[]
}

export interface ChatMessage {
  id: string
  role: 'user' | 'assistant'
  content: string
  sources?: Source[]
  error?: boolean
}
