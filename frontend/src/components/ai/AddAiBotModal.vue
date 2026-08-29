<script setup lang="ts">

import { ref } from 'vue'


/*
|--------------------------------------------------------------------------
| AI BOT TYPE
|--------------------------------------------------------------------------
*/

import type {
  AiBot,
} from '../../types/ai-bot'

/*
|--------------------------------------------------------------------------
| PROPS
|--------------------------------------------------------------------------
|
| The parent component sends only the bots
| that are available to add.
|
*/

const props = defineProps<{
  bots: AiBot[]
}>()


/*
|--------------------------------------------------------------------------
| EVENTS
|--------------------------------------------------------------------------
*/

const emit = defineEmits<{
  close: []
  add: [bot: AiBot]
}>()


/*
|--------------------------------------------------------------------------
| SELECTED BOT
|--------------------------------------------------------------------------
*/

const selectedBotId =
  ref<number | null>(null)


/*
|--------------------------------------------------------------------------
| SELECT BOT
|--------------------------------------------------------------------------
*/

function selectBot(
  id: number,
) {

  selectedBotId.value = id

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
| ADD BOT
|--------------------------------------------------------------------------
*/

function addBot() {

  if (
    selectedBotId.value === null
  ) {
    return
  }


  const bot =
    props.bots.find(
      (item) =>
        item.id ===
        selectedBotId.value,
    )


  if (!bot) {
    return
  }


  /*
   * Send selected bot
   * back to parent.
   */

  emit(
    'add',
    bot,
  )

}

</script>


<template>

  <!-- =====================================================
       OVERLAY
  ====================================================== -->

  <div
    class="modal-overlay"
    @click.self="emit('close')"
  >


    <!-- =================================================
         MODAL
    ================================================== -->

    <div
      class="modal"
      role="dialog"
      aria-modal="true"
      aria-labelledby="add-ai-bot-title"
    >


      <!-- =================================================
           HEADER
      ================================================== -->

      <div class="modal-header">

        <div>

          <h2 id="add-ai-bot-title">
            Add AI Bot
          </h2>

          <p>
            Select an AI bot to add to this chat.
          </p>

        </div>


        <button
          type="button"
          class="close-button"
          aria-label="Close"
          @click="emit('close')"
        >
          ×
        </button>

      </div>


      <!-- =================================================
           BOT LIST
      ================================================== -->

      <div class="bot-selection">


        <!-- =================================================
             AVAILABLE BOTS
        ================================================== -->

        <template
          v-if="props.bots.length > 0"
        >

          <button
            v-for="bot in props.bots"
            :key="bot.id"
            type="button"
            class="bot-option"
            :class="{
              selected:
                selectedBotId === bot.id
            }"
            @click="
              selectBot(bot.id)
            "
          >


            <!-- RADIO -->

            <span
              class="radio"
              :class="{
                selected:
                  selectedBotId === bot.id
              }"
            >

              <span
                v-if="
                  selectedBotId === bot.id
                "
                class="radio-dot"
              />

            </span>


            <!-- AVATAR -->

            <span class="modal-bot-avatar">
              🤖
            </span>


            <!-- INFORMATION -->

            <span class="modal-bot-info">

              <strong>
                {{ bot.name }}
              </strong>

              <small>
                {{ getBotDescription(bot) }}
              </small>

            </span>


            <!-- ARROW -->

            <span class="bot-arrow">
              ›
            </span>


          </button>

        </template>


        <!-- =================================================
             NO AVAILABLE BOTS
        ================================================== -->

        <div
          v-else
          class="no-bots"
        >

          <div class="no-bots-icon">
            🤖
          </div>

          <strong>
            No AI bots available
          </strong>

          <p>
            All available AI bots are already
            members of this chat.
          </p>

        </div>


      </div>


      <!-- =================================================
           FOOTER
      ================================================== -->

      <div class="modal-footer">


        <!-- CANCEL -->

        <button
          type="button"
          class="cancel-button"
          @click="emit('close')"
        >
          Cancel
        </button>


        <!-- ADD -->

        <button
          type="button"
          class="add-button"
          :disabled="
            selectedBotId === null ||
            props.bots.length === 0
          "
          @click="addBot"
        >
          Add to Chat
        </button>


      </div>


    </div>

  </div>

</template>


<style scoped>

/* =========================================================
   OVERLAY
========================================================= */

.modal-overlay {
  position: fixed;

  inset: 0;

  z-index: 1000;

  display: flex;

  align-items: center;

  justify-content: center;

  padding: 16px;

  background:
    rgba(
      15,
      23,
      42,
      0.45
    );
}


/* =========================================================
   MODAL
========================================================= */

.modal {
  width: 420px;

  max-width: 100%;

  border-radius: 10px;

  background: #ffffff;

  box-shadow:
    0 20px 50px
    rgba(
      0,
      0,
      0,
      0.15
    );

  overflow: hidden;
}


/* =========================================================
   HEADER
========================================================= */

.modal-header {
  display: flex;

  align-items: flex-start;

  justify-content: space-between;

  gap: 15px;

  padding: 18px;

  border-bottom: 1px solid #e5e7eb;
}


.modal-header h2 {
  margin: 0;

  color: #111827;

  font-size: 16px;

  font-weight: 600;
}


.modal-header p {
  margin: 4px 0 0;

  color: #6b7280;

  font-size: 11px;
}


.close-button {
  width: 28px;
  height: 28px;

  flex-shrink: 0;

  border: none;

  border-radius: 5px;

  background: transparent;

  color: #6b7280;

  font-size: 20px;

  line-height: 1;

  cursor: pointer;
}


.close-button:hover {
  background: #f3f4f6;

  color: #111827;
}


/* =========================================================
   BOT SELECTION
========================================================= */

.bot-selection {
  min-height: 80px;

  max-height: 300px;

  padding: 12px;

  overflow-y: auto;
}


/* =========================================================
   BOT OPTION
========================================================= */

.bot-option {
  width: 100%;

  display: flex;

  align-items: center;

  gap: 10px;

  padding: 10px;

  margin-bottom: 4px;

  border: 1px solid transparent;

  border-radius: 7px;

  background: transparent;

  text-align: left;

  cursor: pointer;
}


.bot-option:last-child {
  margin-bottom: 0;
}


.bot-option:hover {
  background: #f8fafc;
}


.bot-option.selected {
  border-color: #93c5fd;

  background: #eff6ff;
}


/* =========================================================
   RADIO
========================================================= */

.radio {
  width: 17px;
  height: 17px;

  flex-shrink: 0;

  display: flex;

  align-items: center;

  justify-content: center;

  border: 1px solid #cbd5e1;

  border-radius: 50%;

  background: #ffffff;
}


.radio.selected {
  border-color: #2d7ff9;
}


.radio-dot {
  width: 9px;
  height: 9px;

  border-radius: 50%;

  background: #2d7ff9;
}


/* =========================================================
   AVATAR
========================================================= */

.modal-bot-avatar {
  width: 34px;
  height: 34px;

  flex-shrink: 0;

  display: flex;

  align-items: center;

  justify-content: center;

  border-radius: 7px;

  background: #f1f5f9;

  font-size: 17px;
}


/* =========================================================
   BOT INFO
========================================================= */

.modal-bot-info {
  min-width: 0;

  flex: 1;

  display: flex;

  flex-direction: column;

  gap: 3px;
}


.modal-bot-info strong {
  overflow: hidden;

  text-overflow: ellipsis;

  white-space: nowrap;

  color: #111827;

  font-size: 12px;

  font-weight: 600;
}


.modal-bot-info small {
  overflow: hidden;

  text-overflow: ellipsis;

  white-space: nowrap;

  color: #6b7280;

  font-size: 10px;
}


/* =========================================================
   ARROW
========================================================= */

.bot-arrow {
  color: #9ca3af;

  font-size: 18px;
}


/* =========================================================
   NO BOTS
========================================================= */

.no-bots {
  display: flex;

  flex-direction: column;

  align-items: center;

  justify-content: center;

  padding: 30px 20px;

  text-align: center;
}


.no-bots-icon {
  margin-bottom: 8px;

  font-size: 30px;
}


.no-bots strong {
  color: #374151;

  font-size: 12px;
}


.no-bots p {
  max-width: 280px;

  margin: 5px 0 0;

  color: #9ca3af;

  font-size: 10px;

  line-height: 1.5;
}


/* =========================================================
   FOOTER
========================================================= */

.modal-footer {
  display: flex;

  justify-content: flex-end;

  gap: 8px;

  padding: 14px 18px;

  border-top: 1px solid #e5e7eb;

  background: #ffffff;
}


.cancel-button,
.add-button {
  height: 32px;

  padding: 0 14px;

  border-radius: 6px;

  font-size: 11px;

  cursor: pointer;
}


.cancel-button {
  border: 1px solid #d1d5db;

  background: #ffffff;

  color: #374151;
}


.cancel-button:hover {
  background: #f9fafb;
}


.add-button {
  border: 1px solid #2d7ff9;

  background: #2d7ff9;

  color: #ffffff;

  font-weight: 600;
}


.add-button:hover:not(:disabled) {
  background: #2563eb;

  border-color: #2563eb;
}


.add-button:disabled {
  opacity: 0.4;

  cursor: not-allowed;
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 500px) {

  .modal {
    width: 100%;
  }

}

</style>