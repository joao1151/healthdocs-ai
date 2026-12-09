import { describe, expect, it } from 'vitest'
import { splitCitations } from '../utils/citations'

describe('splitCitations', () => {
  it('splits text and citation markers', () => {
    expect(splitCitations('Hydrate the patient [1][2].')).toEqual([
      { type: 'text', value: 'Hydrate the patient ' },
      { type: 'cite', index: 1 },
      { type: 'cite', index: 2 },
      { type: 'text', value: '.' },
    ])
  })

  it('returns plain text untouched when there are no citations', () => {
    expect(splitCitations('No sources')).toEqual([{ type: 'text', value: 'No sources' }])
  })
})
