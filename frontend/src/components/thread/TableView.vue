<script setup lang="ts">
import { computed } from 'vue'
import { parseMessageTable } from '../../utils/parseMessageTable'
import type { ChatifyMessage } from '../../types'

/*
 * For the first version, we receive the table through
 * sessionStorage.
 */
const messageId = window.location.pathname.split('/').filter(Boolean).pop() ?? ''

const message = computed<ChatifyMessage | null>(() => {
  const stored = sessionStorage.getItem(`chatify-table-${messageId}`)

  if (!stored) {
    return null
  }

  try {
    return JSON.parse(stored) as ChatifyMessage
  } catch {
    return null
  }
})

const table = computed(() => {
  if (!message.value) {
    return null
  }

  return parseMessageTable(message.value.attributes.body ?? '')
})

function goBack() {
   window.history.back()
}
</script>

<template>
  <div class="table-view">
    <header class="table-view-header">
      <div class="table-view-title">
        <button
          type="button"
          class="table-view-back"
          title="Go back"
          @click="goBack"
        >
          ←
        </button>

        <div>
          <h1>Table</h1>
          <p>Table from this conversation</p>
        </div>
      </div>
    </header>

    <main class="table-view-content">
      <div
        v-if="!table"
        class="table-view-empty"
      >
        <div class="table-view-empty-icon">
          ▦
        </div>

        <h2>Table not found</h2>

        <p>
          This table could not be loaded.
        </p>

        <button
          type="button"
          class="table-view-back-button"
          @click="goBack"
        >
          Go Back
        </button>
      </div>

      <div
        v-else
        class="table-card"
      >
        <div class="table-card-header">
          <div>
            <h2>Table</h2>
            <p>
              {{ table.headers.length }} columns
            </p>
          </div>
        </div>

        <div class="table-scroll">
          <table>
            <thead>
              <tr>
                <th
                  v-for="(header, index) in table.headers"
                  :key="index"
                >
                  {{ header }}
                </th>
              </tr>
            </thead>

            <tbody>
              <tr>
                <td
                  v-for="(value, index) in table.values"
                  :key="index"
                >
                  {{ value }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>
</template>

<style scoped>
.table-view {
  min-height: 100vh;
  background: #f8fafc;
  color: #334155;
}

.table-view-header {
  height: 64px;

  display: flex;
  align-items: center;

  padding: 0 24px;

  background: #ffffff;
  border-bottom: 1px solid #e2e8f0;
}

.table-view-title {
  display: flex;
  align-items: center;
  gap: 12px;
}

.table-view-title h1 {
  margin: 0;

  font-size: 18px;
  font-weight: 700;
}

.table-view-title p {
  margin: 2px 0 0;

  font-size: 12px;
  color: #94a3b8;
}

.table-view-back {
  width: 36px;
  height: 36px;

  display: flex;
  align-items: center;
  justify-content: center;

  border: 1px solid #cbd5e1;
  border-radius: 8px;

  background: #ffffff;

  font-size: 18px;

  cursor: pointer;
}

.table-view-back:hover {
  background: #f1f5f9;
}

.table-view-content {
  padding: 32px;
}

.table-card {
  max-width: 1200px;
  margin: 0 auto;

  background: #ffffff;

  border: 1px solid #cbd5e1;
  border-radius: 12px;

  overflow: hidden;

  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.06);
}

.table-card-header {
  padding: 20px;

  border-bottom: 1px solid #e2e8f0;
}

.table-card-header h2 {
  margin: 0;

  font-size: 16px;
  font-weight: 700;
}

.table-card-header p {
  margin: 4px 0 0;

  font-size: 12px;
  color: #94a3b8;
}

.table-scroll {
  width: 100%;
  overflow-x: auto;
}

table {
  width: 100%;
  border-collapse: collapse;

  font-size: 13px;
}

th,
td {
  padding: 12px 16px;

  border-right: 1px solid #cbd5e1;
  border-bottom: 1px solid #cbd5e1;

  text-align: left;
  white-space: nowrap;
}

th {
  background: #f8fafc;

  font-size: 11px;
  font-weight: 700;

  text-transform: uppercase;
  letter-spacing: 0.03em;
}

td {
  background: #ffffff;
}

th:last-child,
td:last-child {
  border-right: none;
}

.table-view-empty {
  min-height: 400px;

  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;

  text-align: center;
}

.table-view-empty-icon {
  width: 56px;
  height: 56px;

  display: flex;
  align-items: center;
  justify-content: center;

  margin-bottom: 14px;

  border-radius: 50%;

  background: #e2e8f0;

  font-size: 24px;
}

.table-view-empty h2 {
  margin: 0 0 6px;

  font-size: 16px;
}

.table-view-empty p {
  margin: 0 0 16px;

  color: #94a3b8;
}

.table-view-back-button {
  padding: 8px 14px;

  border: 1px solid #cbd5e1;
  border-radius: 7px;

  background: #ffffff;

  cursor: pointer;
}

@media (max-width: 640px) {
  .table-view-content {
    padding: 16px;
  }

  .table-view-header {
    padding: 0 16px;
  }
}
</style>