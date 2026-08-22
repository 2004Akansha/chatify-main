<script setup lang="ts">
import { computed } from 'vue'
import { parseMessageTable } from '../../utils/parseMessageTable'
import type { ChatifyMessage } from '../../types'

const props = defineProps<{
  messages: ChatifyMessage[]
}>()

const emit = defineEmits<{
  jumpTo: [messageId: string]
  close: []
}>()

const tables = computed(() => {
  return props.messages
    .map((message) => {
      const body = message.attributes.body ?? ''
      const table = parseMessageTable(body)

      if (!table) {
        return null
      }

      return {
        message,
        table,
      }
    })
    .filter(
      (
        item,
      ): item is {
        message: ChatifyMessage
        table: NonNullable<ReturnType<typeof parseMessageTable>>
      } => item !== null,
    )
})

function openTable(messageId: string) {
  emit('jumpTo', messageId)
}

function openTableFullscreen() {
  sessionStorage.setItem(
    'chatify-all-tables',
    JSON.stringify(
      tables.value.map((item) => ({
        message: item.message,
        table: item.table,
      })),
    ),
  )

  window.location.href = '/tables'
}

function closePanel() {
  emit('close')
}
</script>

<template>
  <section
    v-if="tables.length > 0"
    class="chatify-table-history"
  >

    <!-- HEADER -->
    <div class="chatify-table-history-header">

      <div class="chatify-table-history-title">

        <h3>
          Tables in this chat
        </h3>

        <span class="chatify-table-history-count">
          {{ tables.length }}
        </span>

      </div>


      <div class="chatify-table-history-actions">

        <!-- OPEN ALL TABLES -->
        <button
          type="button"
          class="chatify-table-history-fullscreen"
          title="Open all tables"
          @click="openTableFullscreen"
        >
          ⛶
        </button>

        <!-- CLOSE -->
        <button
          type="button"
          class="chatify-table-history-close"
          title="Close"
          @click="closePanel"
        >
          ×
        </button>

      </div>

    </div>


    <!-- TABLE LIST -->
    <div class="chatify-table-history-list">

      <div
        v-for="(item, index) in tables"
        :key="item.message.id"
        class="chatify-table-history-item"
        @click="openTable(item.message.id)"
      >

        <div class="chatify-table-history-item-header">

          <span>
            Table {{ index + 1 }}
          </span>

        </div>


        <div class="chatify-table-history-scroll">

          <table class="chatify-table-history-table">

            <thead>

              <tr>

                <th
                  v-for="(
                    header,
                    headerIndex
                  ) in item.table.headers"
                  :key="headerIndex"
                >
                  {{ header }}
                </th>

              </tr>

            </thead>


            <tbody>

  <template
    v-if="
      item.table.rows &&
      item.table.rows.length > 0
    "
  >

    <tr
      v-for="(
        row,
        rowIndex
      ) in item.table.rows"
      :key="rowIndex"
    >

      <td
        v-for="(
          value,
          valueIndex
        ) in row"
        :key="valueIndex"
      >
        {{ value }}
      </td>

    </tr>

  </template>


  <!-- OLD TABLE FORMAT -->

  <tr v-else>

    <td
      v-for="(
        value,
        valueIndex
      ) in item.table.values"
      :key="valueIndex"
    >
      {{ value }}
    </td>

  </tr>

</tbody>

          </table>

        </div>

      </div>

    </div>

  </section>
</template>

<style scoped>
.chatify-table-history {
  position: absolute;

  top: 0;
  right: 0;
  bottom: 0;

  z-index: 25;

  width: 360px;
  max-width: 90%;

  padding: 14px;

  border-left: 1px solid #cbd5e1;

  background: #ffffff;

  box-shadow: -4px 0 16px rgba(0, 0, 0, 0.10);

  overflow-y: auto;
}

.chatify-table-history-header {
  display: flex;
  align-items: center;
  justify-content: space-between;

  margin-bottom: 12px;
}

.chatify-table-history-header h3 {
  margin: 0;

  font-size: 14px;
  font-weight: 700;

  color: #334155;
}

.chatify-table-history-count {
  display: inline-flex;
  align-items: center;
  justify-content: center;

  min-width: 24px;
  height: 24px;

  padding: 0 7px;

  border-radius: 999px;

  background: #e2e8f0;

  color: #475569;

  font-size: 11px;
  font-weight: 700;
}

.chatify-table-history-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.chatify-table-history-item {
  width: 100%;

  padding: 10px;

  border: 1px solid #cbd5e1;
  border-radius: 9px;

  background: #ffffff;

  text-align: left;

  cursor: pointer;

  transition:
    border-color 160ms ease,
    box-shadow 160ms ease,
    background-color 160ms ease;
}

.chatify-table-history-item:hover {
  border-color: #94a3b8;
  background: #f8fafc;

  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.06);
}

.chatify-table-history-item-header {
  display: flex;
  align-items: center;
  justify-content: space-between;

  margin-bottom: 8px;

  color: #475569;

  font-size: 11px;
  font-weight: 600;
}

.chatify-table-history-scroll {
  width: 100%;

  overflow-x: auto;
}

.chatify-table-history-table {
  width: max-content;
  min-width: 100%;

  border-collapse: collapse;

  font-size: 12px;

  color: #334155;
}

.chatify-table-history-table th,
.chatify-table-history-table td {
  padding: 7px 10px;

  border: 1px solid #cbd5e1;

  text-align: left;

  white-space: nowrap;
}

.chatify-table-history-table th {
  background: #f1f5f9;

  font-size: 10px;
  font-weight: 700;

  text-transform: uppercase;
}

.chatify-table-history-table td {
  background: #ffffff;
}

.chatify-table-history-title {
  display: flex;
  align-items: center;
  gap: 8px;
}

.chatify-table-history-actions {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-shrink: 0;
}

.chatify-table-history-close {
  width: 30px;
  height: 30px;

  display: flex;
  align-items: center;
  justify-content: center;

  border: none;
  border-radius: 6px;

  background: transparent;

  color: #64748b;

  font-size: 20px;
  line-height: 1;

  cursor: pointer;
}

.chatify-table-history-close:hover {
  background: #f1f5f9;
  color: #334155;
}

.chatify-table-history-fullscreen {
  width: 28px;
  height: 28px;

  display: flex;
  align-items: center;
  justify-content: center;

  border: 1px solid #cbd5e1;
  border-radius: 6px;

  background: #ffffff;

  color: #64748b;

  font-size: 16px;

  cursor: pointer;
}

.chatify-table-history-fullscreen:hover {
  background: #f1f5f9;
  color: #334155;
  border-color: #94a3b8;
}

@media (max-width: 640px) {
  .chatify-table-history {
    padding: 10px;
  }

  .chatify-table-history-item {
    padding: 8px;
  }

  .chatify-table-history-table {
    font-size: 11px;
  }

  .chatify-table-history-table th,
  .chatify-table-history-table td {
    padding: 6px 8px;
  }
}
</style>