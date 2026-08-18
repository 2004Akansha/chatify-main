<script setup lang="ts">
import { computed, inject, nextTick, onMounted, ref, watch } from 'vue'
import { MESSAGE_SCROLL_PIN_KEY } from '../../constants/dom'
import { useConfigStore } from '../../stores/config'
import type { LinkPreview } from '../../types'
import { firstLinkUrl, linkify } from '../../utils/linkify'
import {
  getLinkPreview,
  hasLinkPreviewData,
  setLinkPreview,
} from '../../utils/linkPreviewCache'
import LinkPreviewCard from './LinkPreviewCard.vue'
import LinkPreviewSkeleton from './LinkPreviewSkeleton.vue'

const props = defineProps<{
  body: string
}>()

const showOriginal = ref(false)

interface ParsedTable {
  headers: string[]
  values: string[]
}

const parsedTable = computed<ParsedTable | null>(() => {
  const text = props.body.trim()

  if (!text) {
    return null
  }

  // Find key:value pairs such as:
  // Name:Akansha Age:22 City:Nagpur
  const regex =
    /([A-Za-z][A-Za-z0-9 _-]{0,30})\s*:\s*(.*?)(?=\s+[A-Za-z][A-Za-z0-9 _-]{0,30}\s*:|$)/g

  const headers: string[] = []
  const values: string[] = []

  let match: RegExpExecArray | null

  while ((match = regex.exec(text)) !== null) {
    const key = match[1].trim()
    const value = match[2].trim()

    if (key && value) {
      headers.push(key)
      values.push(value)
    }
  }

  // A normal message containing only one colon
  // should remain a normal message.
  if (headers.length < 2) {
    return null
  }

  return {
    headers,
    values,
  }
})

const configStore = useConfigStore()
const scrollPin = inject(MESSAGE_SCROLL_PIN_KEY, null)
const segments = ref(linkify(props.body))
const linkPreview = ref<LinkPreview | null>(null)
const previewLoading = ref(false)
const previewDismissed = ref(false)
let previewRequestId = 0

const previewUrl = computed(() => firstLinkUrl(props.body))

const showPreviewSlot = computed(() => {
  if (!previewUrl.value || previewDismissed.value) {
    return false
  }
  if (previewLoading.value) {
    return true
  }
  return hasLinkPreviewData(linkPreview.value)
})

function pinScrollIfNearBottom() {
  if (!scrollPin?.isNearBottom.value) {
    return
  }
  void nextTick(() => scrollPin.scrollToBottom('auto'))
}

async function loadPreview(url: string) {
  if (!configStore.api) {
    previewDismissed.value = true
    return
  }

  const requestId = ++previewRequestId
  previewLoading.value = true

  try {
    const { data } = await configStore.api.fetchLinkPreview(url)
    if (requestId !== previewRequestId) {
      return
    }

    setLinkPreview(url, data.data)

    if (hasLinkPreviewData(data.data)) {
      linkPreview.value = data.data
      pinScrollIfNearBottom()
      return
    }

    previewDismissed.value = true
  } catch {
    if (requestId === previewRequestId) {
      previewDismissed.value = true
    }
  } finally {
    if (requestId === previewRequestId) {
      previewLoading.value = false
    }
  }
}

function syncBody() {
  segments.value = linkify(props.body)
  linkPreview.value = null
  previewLoading.value = false
  previewDismissed.value = false
  previewRequestId += 1

  const url = firstLinkUrl(props.body)
  if (!url) {
    return
  }

  const cached = getLinkPreview(url)
  if (cached !== undefined) {
    if (hasLinkPreviewData(cached)) {
      linkPreview.value = cached
    } else {
      previewDismissed.value = true
    }
    return
  }

  void loadPreview(url)
}

onMounted(syncBody)

watch(
  () => props.body,
  () => {
    showOriginal.value = false
    syncBody()
  },
)
</script>

<template>
  <div>
    <!-- Structured table message -->
<div
  v-if="parsedTable && !showOriginal"
  class="chatify-message-table-wrapper"
  @dblclick="showOriginal = true"
  title="Double-click to view original message"
>
  <table class="chatify-message-table">
    <thead>
      <tr>
        <th
          v-for="(header, index) in parsedTable.headers"
          :key="index"
        >
          {{ header }}
        </th>
      </tr>
    </thead>

    <tbody>
      <tr>
        <td
          v-for="(value, index) in parsedTable.values"
          :key="index"
        >
          {{ value }}
        </td>
      </tr>
    </tbody>
  </table>
</div>

<!-- Original message after double-click -->
<p
  v-else-if="parsedTable && showOriginal"
  class="chatify-message-body chatify:whitespace-pre-wrap chatify:break-words chatify:text-sm chatify:cursor-pointer"
  @dblclick="showOriginal = false"
  title="Double-click to view table"
>
  <template v-for="(segment, index) in segments" :key="index">
    <span v-if="segment.type === 'text'">{{ segment.value }}</span>

    <a
      v-else
      :href="segment.href"
      target="_blank"
      rel="noopener noreferrer"
      class="chatify:text-chatify-primary chatify:underline"
    >
      {{ segment.value }}
    </a>
  </template>
</p>

<!-- Normal message -->
<p
  v-else
  class="chatify-message-body chatify:whitespace-pre-wrap chatify:break-words chatify:text-sm"
>
  <template v-for="(segment, index) in segments" :key="index">
    <span v-if="segment.type === 'text'">{{ segment.value }}</span>

    <a
      v-else
      :href="segment.href"
      target="_blank"
      rel="noopener noreferrer"
      class="chatify:text-chatify-primary chatify:underline"
    >
      {{ segment.value }}
    </a>
  </template>
</p>

    <template v-if="showPreviewSlot">
      <LinkPreviewSkeleton v-if="previewLoading" />
      <LinkPreviewCard
        v-else-if="linkPreview && hasLinkPreviewData(linkPreview)"
        :preview="linkPreview"
      />
    </template>
  </div>
</template>

<style scoped>
/* =========================================================
   Structured Message Table
   Only this table gets a visible border
   ========================================================= */

.chatify-message-table-wrapper {
  position: relative;

  width: fit-content;
  max-width: 100%;

  overflow-x: auto;
  overflow-y: hidden;

  /* Clearly visible outer border */
  border: 1px solid #94a3b8;
  border-radius: 10px;

  background: transparent;

  cursor: pointer;
  user-select: none;

  -webkit-overflow-scrolling: touch;

  scrollbar-width: thin;

  transition:
    border-color 160ms ease,
    box-shadow 160ms ease;
}


/* ---------------------------------------------------------
   Hover
   --------------------------------------------------------- */

.chatify-message-table-wrapper:hover {
  border-color: #64748b;
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
}


/* ---------------------------------------------------------
   Keyboard focus
   --------------------------------------------------------- */

.chatify-message-table-wrapper:focus-visible {
  outline: 2px solid #2563eb;
  outline-offset: 2px;
}


/* =========================================================
   Table
   ========================================================= */

.chatify-message-table {
  width: max-content;
  min-width: 230px;

  border-collapse: separate;
  border-spacing: 0;

  font-size: 13px;
  line-height: 1.4;

  color: inherit;
}


/* =========================================================
   Header + Cells
   ========================================================= */

.chatify-message-table th,
.chatify-message-table td {
  padding: 8px 14px;

  text-align: left;
  vertical-align: middle;

  max-width: 280px;

  word-break: break-word;
  overflow-wrap: anywhere;

  /* Visible column separators */
  border-right: 1px solid #cbd5e1;
}


.chatify-message-table th:last-child,
.chatify-message-table td:last-child {
  border-right: none;
}


/* =========================================================
   Header
   ========================================================= */

.chatify-message-table th {
  background: rgba(255, 255, 255, 0.18);

  color: inherit;

  font-size: 10px;
  font-weight: 700;

  letter-spacing: 0.04em;
  text-transform: uppercase;

  /* Visible horizontal separator */
  border-bottom: 1px solid #cbd5e1;
}


/* =========================================================
   Data cells
   ========================================================= */

.chatify-message-table td {
  background: transparent;

  color: inherit;

  font-size: 13px;
  font-weight: 400;

  /* Visible row separator */
  border-bottom: 1px solid #cbd5e1;
}


/* Last row */

.chatify-message-table tbody tr:last-child td {
  border-bottom: none;
}


/* =========================================================
   Row hover
   ========================================================= */

.chatify-message-table tbody tr {
  transition: background-color 120ms ease;
}

.chatify-message-table tbody tr:hover td {
  background: rgba(255, 255, 255, 0.08);
}


/* =========================================================
   Rounded corners
   ========================================================= */

.chatify-message-table thead tr:first-child th:first-child {
  border-top-left-radius: 9px;
}

.chatify-message-table thead tr:first-child th:last-child {
  border-top-right-radius: 9px;
}

.chatify-message-table tbody tr:last-child td:first-child {
  border-bottom-left-radius: 9px;
}

.chatify-message-table tbody tr:last-child td:last-child {
  border-bottom-right-radius: 9px;
}


/* =========================================================
   Double-click hint
   ========================================================= */

.chatify-message-table-wrapper::after {
  content: 'Double-click to view original';

  display: block;

  padding: 4px 10px 5px;

  color: rgba(71, 85, 105, 0.75);

  font-size: 9px;
  font-weight: 400;

  line-height: 1.3;

  text-align: right;

  background: transparent;

  border-top: 1px solid #cbd5e1;
}


/* ---------------------------------------------------------
   Hint hover
   --------------------------------------------------------- */

.chatify-message-table-wrapper:hover::after {
  color: #475569;
}


/* =========================================================
   Mobile
   ========================================================= */

@media (max-width: 640px) {
  .chatify-message-table-wrapper {
    max-width: 100%;
    border-radius: 9px;
  }

  .chatify-message-table {
    min-width: 220px;
    font-size: 12px;
  }

  .chatify-message-table th,
  .chatify-message-table td {
    padding: 7px 10px;
  }

  .chatify-message-table th {
    font-size: 9px;
  }

  .chatify-message-table td {
    font-size: 12px;
  }

  .chatify-message-table-wrapper::after {
    font-size: 8px;
    padding: 4px 8px;
  }
}


/* =========================================================
   Reduced motion
   ========================================================= */

@media (prefers-reduced-motion: reduce) {
  .chatify-message-table-wrapper,
  .chatify-message-table tbody tr {
    transition: none;
  }
}
</style>