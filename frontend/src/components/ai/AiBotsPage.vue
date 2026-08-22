<script setup lang="ts">
import AiBotManager from './AiBotManager.vue'

const props = defineProps<{
  conversationId: string
}>()

const emit = defineEmits<{
  back: []
}>()
</script>

<template>
  <div class="ai-bots-page">

    <!-- PAGE HEADER -->

    <header class="ai-bots-page-header">

      <button
        type="button"
        class="back-button"
        aria-label="Back"
        @click="emit('back')"
      >
        ←
      </button>

      <div>
        <h1>AI Bots</h1>
        <p>Manage AI bots for this conversation</p>
      </div>

    </header>


    <!-- AI BOT MANAGER -->

    <main class="ai-bots-page-content">

      <AiBotManager
        :conversation-id="props.conversationId"
      />

    </main>

  </div>
</template>

<style scoped>

.ai-bots-page {
  width: 100%;
  height: 100%;

  display: flex;
  flex-direction: column;

  background: #ffffff;
}

.ai-bots-page-header {
  height: 64px;

  flex-shrink: 0;

  display: flex;
  align-items: center;

  gap: 12px;

  padding: 0 20px;

  border-bottom: 1px solid #e5e7eb;
}

.back-button {
  width: 36px;
  height: 36px;

  display: flex;
  align-items: center;
  justify-content: center;

  border: none;
  border-radius: 50%;

  background: transparent;

  font-size: 22px;

  cursor: pointer;
}

.back-button:hover {
  background: #f3f4f6;
}

.ai-bots-page-header h1 {
  margin: 0;

  font-size: 18px;
  font-weight: 600;
  color: #111827;
}

.ai-bots-page-header p {
  margin: 2px 0 0;

  font-size: 11px;
  color: #6b7280;
}

.ai-bots-page-content {
  flex: 1;
  min-height: 0;
}

</style>