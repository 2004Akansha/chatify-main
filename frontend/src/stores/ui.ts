import { defineStore } from 'pinia'
import { ref } from 'vue'
import type { ModalName } from '../types'

export type PageName =
  | 'aiBots'
  | null

export const useUiStore = defineStore('ui', () => {
  const activeModal = ref<ModalName>(null)
  const modalContext = ref<Record<string, unknown>>({})

  const activePage = ref<'aiBots' | null>(null)
  const pageContext = ref<Record<string, unknown>>({})

  const showThreadOnMobile = ref(false)
  const composerDraft = ref('')
  const messageSearchOpen = ref(false)

  function openModal(name: Exclude<ModalName, null>, context: Record<string, unknown> = {}) {
    activeModal.value = name
    modalContext.value = context
  }

  function closeModal() {
    activeModal.value = null
    modalContext.value = {}
  }

  function openAiBotsPage(conversationId: string) {
    activePage.value = 'aiBots'
    pageContext.value = {
      conversationId,
    }
  }

  function closePage() {
    activePage.value = null
    pageContext.value = {}
  }

  function openMessageSearch() {
    messageSearchOpen.value = true
  }

  function closeMessageSearch() {
    messageSearchOpen.value = false
  }

  function showThread() {
    showThreadOnMobile.value = true
  }

  function hideThread() {
    showThreadOnMobile.value = false
  }

  function setComposerDraft(value: string) {
    composerDraft.value = value
  }

    return {
    // Modal state
    activeModal,
    modalContext,

    // Page state
    activePage,
    pageContext,

    // Mobile/thread state
    showThreadOnMobile,
    composerDraft,
    messageSearchOpen,

    // Modal actions
    openModal,
    closeModal,

    // Page actions
    openAiBotsPage,
    closePage,

    // Other actions
    openMessageSearch,
    closeMessageSearch,

    showThread,
    hideThread,
    
    setComposerDraft,
  }
})
