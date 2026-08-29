<script setup lang="ts">
import { computed, ref } from 'vue'
import AddAiBotModal from './AddAiBotModal.vue'
/*
|--------------------------------------------------------------------------
| AI BOT TYPE
|--------------------------------------------------------------------------
*/

import type {
  AiBot,
} from '../../types/ai-bot'

const { conversationId } = defineProps<{
  conversationId: string
}>()

/*
|--------------------------------------------------------------------------
| AVAILABLE AI BOTS
|--------------------------------------------------------------------------
|
| These are the bots that can be added to the chat.
|
*/

const bots = ref<AiBot[]>([
  {
    id: 1,

    name: 'Coding Assistant',

    type: 'llm',

    model: 'qwen2.5-coder:14b',

    prompt:
      'You are an expert coding assistant. Explain concepts step by step and provide clean, working code.',

    temperature: 0.7,

    enabled: true,
  },

  {
    id: 2,

    name: 'Study Assistant',

    type: 'llm',

    model: 'qwen2.5:14b',

    prompt:
      'You are a helpful study assistant. Explain difficult concepts simply and provide examples when useful.',

    temperature: 0.7,

    enabled: true,
  },

  {
    id: 3,

    name: 'SQL Expert',

    type: 'llm',

    model: 'qwen2.5-coder:14b',

    prompt:
      'You are an expert SQL assistant. Help users write, debug, optimize and explain SQL queries.',

    temperature: 0.5,

    enabled: true,
  },

  {
    id: 4,

    name: 'Reminder Bot',

    type: 'workflow',

    workflow: 'reminder',

    enabled: true,
  },
])


/*
|--------------------------------------------------------------------------
| AI BOTS CURRENTLY IN CHAT
|--------------------------------------------------------------------------
|
| These IDs represent AI bots that are members
| of the current chat.
|
*/

const chatBotIds = ref<number[]>([
  1,
  4,
])


/*
|--------------------------------------------------------------------------
| ADD BOT MODAL
|--------------------------------------------------------------------------
*/

const showAddBotModal = ref(false)


/*
|--------------------------------------------------------------------------
| SELECTED BOT
|--------------------------------------------------------------------------
*/

const selectedBotId = ref<number | null>(1)


/*
|--------------------------------------------------------------------------
| SELECTED BOT
|--------------------------------------------------------------------------
*/

const selectedBot = computed<AiBot | null>(() => {

  if (selectedBotId.value === null) {
    return null
  }

  return (
    bots.value.find(
      (bot) =>
        bot.id === selectedBotId.value,
    ) ?? null
  )
})


/*
|--------------------------------------------------------------------------
| BOTS THAT ARE MEMBERS OF CURRENT CHAT
|--------------------------------------------------------------------------
*/

const chatBots = computed(() => {

  return bots.value.filter(
    (bot) =>
      chatBotIds.value.includes(
        bot.id,
      ),
  )

})


/*
|--------------------------------------------------------------------------
| AVAILABLE BOTS FOR ADDING
|--------------------------------------------------------------------------
|
| Do not show bots that are already members
| of this chat.
|
*/

const availableBots = computed(() => {

  return bots.value.filter(
    (bot) =>
      !chatBotIds.value.includes(
        bot.id,
      ),
  )

})


/*
|--------------------------------------------------------------------------
| SELECT BOT
|--------------------------------------------------------------------------
*/

function selectBot(bot: AiBot) {

  selectedBotId.value = bot.id

}

function getBotDescription(
  bot: AiBot,
) {

  if (bot.type === 'workflow') {
    return `Workflow: ${bot.workflow}`
  }

  return bot.model

}


/*
|--------------------------------------------------------------------------
| ADD BOT TO CHAT
|--------------------------------------------------------------------------
*/

function handleAddBot(bot: AiBot) {

  /*
   * Prevent duplicate bots.
   */

  if (
    chatBotIds.value.includes(
      bot.id,
    )
  ) {
    showAddBotModal.value = false

    return
  }


  /*
   * Add bot to current chat.
   */

  chatBotIds.value = [
    ...chatBotIds.value,
    bot.id,
  ]


  /*
   * Select the newly added bot.
   */

  selectedBotId.value = bot.id


  /*
   * Close modal.
   */

  showAddBotModal.value = false


  /*
   * Later this is where you can
   * send the bot membership to Laravel.
   */

  console.log(
  'AI bot added to chat:',
  bot,
  'conversation:',
  conversationId,
)

}


/*
|--------------------------------------------------------------------------
| REMOVE BOT FROM CHAT
|--------------------------------------------------------------------------
*/

function removeBotFromChat(
  botId: number,
) {

  chatBotIds.value =
    chatBotIds.value.filter(
      (id) => id !== botId,
    )


  /*
   * If removed bot was selected,
   * select another available chat bot.
   */

  if (
    selectedBotId.value === botId
  ) {

    const nextBot =
      chatBots.value[0]

    selectedBotId.value =
      nextBot?.id ?? null

  }


  /*
   * Later:
   *
   * API call to remove bot
   * from chat membership.
   */

  console.log(
    'AI bot removed:',
    botId,
  )

}


/*
|--------------------------------------------------------------------------
| SAVE BOT
|--------------------------------------------------------------------------
*/

function saveBot() {

  if (!selectedBot.value) {
    return
  }


  /*
   * Force Vue to update the object
   * cleanly.
   */

  const index =
    bots.value.findIndex(
      (bot) =>
        bot.id ===
        selectedBot.value?.id,
    )


  if (index === -1) {
    return
  }


  bots.value[index] = {
    ...selectedBot.value,
  }


  /*
   * Later this can become:
   *
   * axios.put(...)
   *
   * or
   *
   * fetch(...)
   *
   * to Laravel backend.
   */

  console.log(
    'Bot settings saved:',
    bots.value[index],
  )


  alert(
    'AI bot settings saved successfully.',
  )

}


/*
|--------------------------------------------------------------------------
| OPEN ADD BOT MODAL
|--------------------------------------------------------------------------
*/

function openAddBotModal() {

  showAddBotModal.value = true

}


/*
|--------------------------------------------------------------------------
| CLOSE ADD BOT MODAL
|--------------------------------------------------------------------------
*/

function closeAddBotModal() {

  showAddBotModal.value = false

}

</script>


<template>

  <div class="ai-bot-manager">


    <!-- =====================================================
         LEFT SIDE
    ====================================================== -->

    <aside class="bot-list">


      <!-- HEADER -->

      <div class="bot-list-header">

        <div>

          <h2>
            AI BOTS
          </h2>

          <span class="member-count">

            {{ chatBots.length }}

            {{
              chatBots.length === 1
                ? 'member'
                : 'members'
            }}

          </span>

        </div>


        <button
          type="button"
          class="add-bot-button"
          @click="openAddBotModal"
        >
          + Add AI Bot
        </button>

      </div>


      <!-- =================================================
           CHAT BOT MEMBERS
      ================================================== -->

      <div
        v-if="chatBots.length > 0"
        class="bot-members"
      >

        <div
          v-for="bot in chatBots"
          :key="bot.id"
          class="bot-item"
          :class="{
            active:
              selectedBotId === bot.id
          }"
          @click="selectBot(bot)"
        >


          <!-- AVATAR -->

          <div class="bot-avatar">
            🤖
          </div>


          <!-- INFORMATION -->

          <div class="bot-info">

            <strong>
              {{ bot.name }}
            </strong>

            <span>
              {{ getBotDescription(bot) }}
            </span>

          </div>


          <!-- ENABLED -->

          <span
            class="enabled-dot"
            :class="{
              disabled:
                !bot.enabled
            }"
            :title="
              bot.enabled
                ? 'Enabled'
                : 'Disabled'
            "
          />


        </div>

      </div>


      <!-- EMPTY -->

      <div
        v-else
        class="empty-bot-list"
      >

        <div class="empty-bot-icon">
          🤖
        </div>

        <p>
          No AI bots in this chat.
        </p>

        <button
          type="button"
          @click="openAddBotModal"
        >
          Add your first bot
        </button>

      </div>


    </aside>


    <!-- =====================================================
         RIGHT SIDE
    ====================================================== -->

    <section
      v-if="selectedBot"
      class="bot-settings"
    >


      <!-- =================================================
           SETTINGS HEADER
      ================================================== -->

      <div class="settings-header">

        <div class="large-bot-avatar">
          🤖
        </div>


        <div class="settings-title">

          <h1>
            {{ selectedBot.name }}
          </h1>

          <p>
            {{
              selectedBot.type === 'workflow'
                ? 'Workflow Configuration'
                : 'AI Bot Configuration'
            }}
          </p>

        </div>


        <div class="header-status">

          <span
            class="status-badge"
            :class="{
              disabled:
                !selectedBot.enabled
            }"
          >

            {{
              selectedBot.enabled
                ? 'Enabled'
                : 'Disabled'
            }}

          </span>

        </div>

      </div>


      <!-- =================================================
           BOT NAME
      ================================================== -->

      <div class="form-group">

        <label>
          Bot Name
        </label>

        <input
          v-model="selectedBot.name"
          type="text"
          placeholder="Enter bot name"
        />

      </div>


      <!-- =================================================
          LLM SETTINGS
      ================================================== -->

      <template v-if="selectedBot.type === 'llm'">

        <!-- =================================================
            SYSTEM PROMPT
        ================================================== -->

        <div class="form-group">

          <label>
            System Prompt
          </label>

          <textarea
            v-model="selectedBot.prompt"
            rows="9"
            placeholder="Enter instructions for the AI bot..."
          />

          <small>
            This prompt controls how the AI bot behaves
            when responding in the chat.
          </small>

        </div>


        <!-- =================================================
            MODEL
        ================================================== -->

        <div class="form-group">

          <label>
            AI Model
          </label>

          <select
            v-model="selectedBot.model"
          >

            <option value="qwen2.5-coder:14b">
              qwen2.5-coder:14b
            </option>

            <option value="qwen2.5:14b">
              qwen2.5:14b
            </option>

            <option value="llama3.2">
              llama3.2
            </option>

          </select>

        </div>


        <!-- =================================================
            TEMPERATURE
        ================================================== -->

        <div class="form-group">

          <div class="temperature-header">

            <label>
              Temperature
            </label>

            <span class="temperature-value">
              {{ selectedBot.temperature }}
            </span>

          </div>


          <input
            v-model.number="selectedBot.temperature"
            type="range"
            min="0"
            max="2"
            step="0.1"
          />


          <div class="temperature-labels">

            <span>
              Precise
            </span>

            <span>
              Balanced
            </span>

            <span>
              Creative
            </span>

          </div>

        </div>

      </template>

      <!-- =================================================
          WORKFLOW SETTINGS
      ================================================== -->

      <template v-if="selectedBot.type === 'workflow'">

        <!-- WORKFLOW -->

        <div class="form-group">

          <label>
            Workflow
          </label>

          <input
            :value="selectedBot.workflow"
            type="text"
            readonly
          />

          <small>
            This bot uses a rules-based workflow.
            No LLM or AI model is required.
          </small>

        </div>


        <!-- REMINDER TRIGGER -->

        <div
          v-if="selectedBot.workflow === 'reminder'"
          class="form-group"
        >

          <label>
            Trigger
          </label>

          <input
            value='When user says "remind me"'
            type="text"
            readonly
          />

          <small>
            The workflow detects reminder commands,
            creates a reminder, and sends a chat
            message when the reminder is due.
          </small>

        </div>


        <!-- SUPPORTED FORMAT -->

        <div
          v-if="selectedBot.workflow === 'reminder'"
          class="form-group"
        >

          <label>
            Supported Format
          </label>

          <textarea
            readonly
            rows="5"
            value="Remind me to submit the report tomorrow at 10 AM"
          />

          <small>
            The current implementation uses deterministic
            rules for parsing reminder commands.
          </small>

        </div>

      </template>


      <!-- =================================================
           ENABLED
      ================================================== -->

      <div
        class="form-group checkbox-group"
      >

        <label>

          <input
            v-model="
              selectedBot.enabled
            "
            type="checkbox"
          />

          <span>
            {{
              selectedBot.type === 'workflow'
                ? 'Enable this workflow bot'
                : 'Enable this AI bot'
            }}
          </span>

        </label>

        <small>
          {{
            selectedBot.type === 'workflow'
              ? 'Disabled workflow bots remain members of the chat but their workflows will not run.'
              : 'Disabled AI bots remain members of the chat but will not respond.'
          }}
        </small>

      </div>


      <!-- =================================================
           ACTIONS
      ================================================== -->

      <div class="settings-actions">


        <!-- REMOVE -->

        <button
          type="button"
          class="remove-button"
          @click="
            removeBotFromChat(
              selectedBot.id,
            )
          "
        >
          Remove from Chat
        </button>


        <div class="action-spacer" />


        <!-- SAVE -->

        <button
          type="button"
          class="save-button"
          @click="saveBot"
        >
          Save Changes
        </button>

      </div>


    </section>


    <!-- =====================================================
         NO BOT SELECTED
    ====================================================== -->

    <section
      v-else
      class="no-selected-bot"
    >

      <div class="no-selected-icon">
        🤖
      </div>

      <h2>
        No AI bot selected
      </h2>

      <p>
        Add an AI bot to this chat to configure
        its prompt and behavior.
      </p>

      <button
        type="button"
        @click="openAddBotModal"
      >
        + Add AI Bot
      </button>

    </section>


    <!-- =====================================================
         ADD AI BOT MODAL
    ====================================================== -->

    <AddAiBotModal
      v-if="showAddBotModal"
      :bots="availableBots"
      @close="closeAddBotModal"
      @add="handleAddBot"
    />


  </div>

</template>


<style scoped>

/* =========================================================
   MAIN
========================================================= */

.ai-bot-manager {
  width: 100%;
  height: 100%;

  display: flex;

  background: #ffffff;

  color: #1f2937;

  font-family:
    Inter,
    -apple-system,
    BlinkMacSystemFont,
    "Segoe UI",
    sans-serif;
}


/* =========================================================
   LEFT BOT LIST
========================================================= */

.bot-list {
  width: 280px;

  flex-shrink: 0;

  display: flex;
  flex-direction: column;

  border-right: 1px solid #e5e7eb;

  background: #f8fafc;

  padding: 16px;
}


.bot-list-header {
  display: flex;

  align-items: flex-start;

  justify-content: space-between;

  gap: 10px;

  margin-bottom: 16px;
}


.bot-list-header h2 {
  margin: 0;

  font-size: 12px;

  font-weight: 700;

  color: #374151;
}


.member-count {
  display: block;

  margin-top: 3px;

  color: #9ca3af;

  font-size: 10px;
}


.add-bot-button {
  border: none;

  background: transparent;

  color: #2563eb;

  font-size: 11px;

  font-weight: 600;

  cursor: pointer;

  white-space: nowrap;
}


.add-bot-button:hover {
  color: #1d4ed8;
}


/* =========================================================
   BOT ITEM
========================================================= */

.bot-item {
  display: flex;

  align-items: center;

  gap: 10px;

  padding: 10px;

  margin-bottom: 4px;

  border: 1px solid transparent;

  border-radius: 7px;

  cursor: pointer;
}


.bot-item:hover {
  background: #eef2f7;
}


.bot-item.active {
  background: #eaf2ff;

  border-color: #dbeafe;
}


.bot-avatar {
  width: 34px;
  height: 34px;

  flex-shrink: 0;

  display: flex;

  align-items: center;
  justify-content: center;

  border-radius: 7px;

  background: #ffffff;

  border: 1px solid #e5e7eb;

  font-size: 17px;
}


.bot-info {
  min-width: 0;

  flex: 1;

  display: flex;

  flex-direction: column;

  gap: 3px;
}


.bot-info strong {
  overflow: hidden;

  text-overflow: ellipsis;

  white-space: nowrap;

  font-size: 12px;

  color: #111827;
}


.bot-info span {
  overflow: hidden;

  text-overflow: ellipsis;

  white-space: nowrap;

  font-size: 10px;

  color: #6b7280;
}


/* =========================================================
   ENABLED DOT
========================================================= */

.enabled-dot {
  width: 7px;
  height: 7px;

  flex-shrink: 0;

  border-radius: 50%;

  background: #22c55e;
}


.enabled-dot.disabled {
  background: #cbd5e1;
}


/* =========================================================
   EMPTY LIST
========================================================= */

.empty-bot-list {
  padding: 30px 12px;

  text-align: center;

  color: #9ca3af;
}


.empty-bot-icon {
  font-size: 30px;

  margin-bottom: 8px;
}


.empty-bot-list p {
  margin: 0 0 10px;

  font-size: 11px;
}


.empty-bot-list button {
  border: none;

  background: transparent;

  color: #2563eb;

  font-size: 11px;

  cursor: pointer;
}


/* =========================================================
   RIGHT SETTINGS
========================================================= */

.bot-settings {
  flex: 1;

  min-width: 0;

  padding: 30px 40px;

  overflow-y: auto;
}


.settings-header {
  display: flex;

  align-items: center;

  gap: 14px;

  margin-bottom: 30px;
}


.large-bot-avatar {
  width: 48px;
  height: 48px;

  flex-shrink: 0;

  display: flex;

  align-items: center;
  justify-content: center;

  border-radius: 10px;

  background: #eaf2ff;

  font-size: 24px;
}


.settings-title {
  min-width: 0;
}


.settings-header h1 {
  margin: 0;

  overflow: hidden;

  text-overflow: ellipsis;

  white-space: nowrap;

  font-size: 20px;

  font-weight: 600;

  color: #111827;
}


.settings-header p {
  margin: 4px 0 0;

  color: #6b7280;

  font-size: 12px;
}


.header-status {
  margin-left: auto;
}


.status-badge {
  padding: 5px 9px;

  border-radius: 999px;

  background: #dcfce7;

  color: #15803d;

  font-size: 10px;

  font-weight: 600;
}


.status-badge.disabled {
  background: #f1f5f9;

  color: #64748b;
}


/* =========================================================
   FORM
========================================================= */

.form-group {
  max-width: 650px;

  display: flex;

  flex-direction: column;

  gap: 7px;

  margin-bottom: 22px;
}


.form-group label {
  font-size: 12px;

  font-weight: 600;

  color: #374151;
}


.form-group input[type="text"],
.form-group select,
.form-group textarea {
  width: 100%;

  border: 1px solid #d1d5db;

  border-radius: 7px;

  background: #ffffff;

  color: #111827;

  font-size: 13px;

  outline: none;
}


.form-group input[type="text"],
.form-group select {
  height: 38px;

  padding: 0 10px;
}


.form-group textarea {
  padding: 10px;

  resize: vertical;

  line-height: 1.5;
}


.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
  border-color: #2d7ff9;

  box-shadow:
    0 0 0 2px
    rgba(45, 127, 249, 0.1);
}


.form-group small {
  color: #9ca3af;

  font-size: 11px;

  line-height: 1.4;
}


/* =========================================================
   TEMPERATURE
========================================================= */

.temperature-header {
  display: flex;

  align-items: center;

  justify-content: space-between;
}


.temperature-value {
  min-width: 35px;

  padding: 3px 6px;

  border-radius: 5px;

  background: #f1f5f9;

  color: #475569;

  font-size: 11px;

  text-align: center;
}


.form-group input[type="range"] {
  width: 100%;
}


.temperature-labels {
  display: flex;

  justify-content: space-between;

  color: #9ca3af;

  font-size: 10px;
}


/* =========================================================
   CHECKBOX
========================================================= */

.checkbox-group label {
  display: flex;

  flex-direction: row;

  align-items: center;

  gap: 8px;

  cursor: pointer;
}


.checkbox-group input {
  width: 15px;
  height: 15px;
}


/* =========================================================
   ACTIONS
========================================================= */

.settings-actions {
  max-width: 650px;

  display: flex;

  align-items: center;

  gap: 10px;

  padding-top: 5px;
}


.action-spacer {
  flex: 1;
}


.remove-button {
  height: 36px;

  padding: 0 14px;

  border: 1px solid #fecaca;

  border-radius: 6px;

  background: #ffffff;

  color: #dc2626;

  font-size: 12px;

  cursor: pointer;
}


.remove-button:hover {
  background: #fef2f2;
}


.save-button {
  height: 36px;

  padding: 0 16px;

  border: none;

  border-radius: 6px;

  background: #2d7ff9;

  color: #ffffff;

  font-size: 12px;

  font-weight: 600;

  cursor: pointer;
}


.save-button:hover {
  background: #2563eb;
}


/* =========================================================
   NO SELECTED BOT
========================================================= */

.no-selected-bot {
  flex: 1;

  display: flex;

  flex-direction: column;

  align-items: center;

  justify-content: center;

  text-align: center;
}


.no-selected-icon {
  margin-bottom: 12px;

  font-size: 40px;
}


.no-selected-bot h2 {
  margin: 0 0 6px;

  color: #111827;

  font-size: 17px;
}


.no-selected-bot p {
  max-width: 360px;

  margin: 0 0 16px;

  color: #6b7280;

  font-size: 12px;

  line-height: 1.5;
}


.no-selected-bot button {
  height: 34px;

  padding: 0 14px;

  border: none;

  border-radius: 6px;

  background: #2d7ff9;

  color: #ffffff;

  font-size: 12px;

  font-weight: 600;

  cursor: pointer;
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 700px) {

  .bot-list {
    width: 220px;

    padding: 10px;
  }


  .bot-settings {
    padding: 20px;
  }


  .settings-header {
    flex-wrap: wrap;
  }


  .header-status {
    margin-left: 0;

    width: 100%;
  }


  .settings-actions {
    flex-wrap: wrap;
  }

}

</style>