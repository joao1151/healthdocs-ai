import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import ChatMessageItem from '../components/ChatMessageItem.vue'

describe('ChatMessageItem', () => {
  const message = {
    id: '1',
    role: 'assistant' as const,
    content: 'Offer oral hydration [1].',
    sources: [{ index: 1, document_id: 7, document_title: 'Dengue guide', page: 12, excerpt: 'Hydration...', score: 0.8 }],
  }

  it('renders citation badges and the source list', () => {
    const wrapper = mount(ChatMessageItem, { props: { message } })
    expect(wrapper.findAll('[data-test="cite"]')).toHaveLength(1)
    expect(wrapper.find('[data-test="source"]').text()).toContain('Dengue guide')
    expect(wrapper.find('[data-test="source"]').text()).toContain('p. 12')
  })

  it('highlights the source when its citation is clicked', async () => {
    const wrapper = mount(ChatMessageItem, { props: { message } })
    await wrapper.find('[data-test="cite"]').trigger('click')
    expect(wrapper.find('[data-test="source"]').classes()).toContain('bg-teal-50')
  })
})
