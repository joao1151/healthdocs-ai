export type AnswerPart = { type: 'text'; value: string } | { type: 'cite'; index: number }

/**
 * Splits an answer such as "Use X [1][2]." into text and citation parts,
 * so citations render as badges without using v-html.
 */
export function splitCitations(answer: string): AnswerPart[] {
  const parts: AnswerPart[] = []
  const pattern = /\[(\d{1,2})\]/g
  let last = 0

  for (const match of answer.matchAll(pattern)) {
    const start = match.index ?? 0
    if (start > last) parts.push({ type: 'text', value: answer.slice(last, start) })
    parts.push({ type: 'cite', index: Number(match[1]) })
    last = start + match[0].length
  }

  if (last < answer.length) parts.push({ type: 'text', value: answer.slice(last) })
  return parts
}
