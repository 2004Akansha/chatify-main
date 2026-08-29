<script setup lang="ts">
import { computed } from 'vue'
import { storeToRefs } from 'pinia'
import BaseModal from './BaseModal.vue'
import AiBotManager from '../ai/AiBotManager.vue'
import { useUiStore } from '../../stores/ui'

const uiStore = useUiStore()

const { activeModal, modalContext } = storeToRefs(uiStore)

const open = computed(() => activeModal.value === 'aiBots')

const conversationId = computed(() => {
  return String(
    modalContext.value.conversationId ?? ''
  )
})

function closeModal() {
  uiStore.closeModal()
}
</script>

<template>
  <BaseModal
    :open="open"
    title="AI Bots"
    size="lg"
    bare
    panel-class="chatify-ai-bot-modal"
    @close="closeModal"
  >
    <AiBotManager
      :conversation-id="conversationId"
    />
  </BaseModal>
</template>

<style scoped>
.chatify-ai-bot-modal {
  width: min(1000px, 95vw);
  max-width: 1000px;
  height: min(700px, 90vh);
}
</style>