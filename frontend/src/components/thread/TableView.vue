<script setup lang="ts">
import {
  computed,
  nextTick,
  ref,
} from 'vue'

import type {
  ChatifyMessage,
} from '../../types'


/*
|--------------------------------------------------------------------------
| TYPES
|--------------------------------------------------------------------------
*/

type TableData = {
  headers: string[]
  values: string[]
  rows?: string[][]
}


type TableItem = {
  message: ChatifyMessage

  table: TableData

  /*
   * Table name.
   *
   * Optional so old tables stored in
   * sessionStorage continue to work.
   */
  name?: string
}


/*
|--------------------------------------------------------------------------
| TABLE DATA
|--------------------------------------------------------------------------
*/

const tables = ref<TableItem[]>([])


/*
|--------------------------------------------------------------------------
| LOAD TABLES
|--------------------------------------------------------------------------
*/

function loadTables() {

  const stored =
    sessionStorage.getItem(
      'chatify-all-tables',
    )


  if (!stored) {

    tables.value = []

    return

  }


  try {

    const parsed =
      JSON.parse(stored) as TableItem[]


    /*
     * Make sure old tables have
     * a default name.
     */

    tables.value =
      parsed.map(
        (table, index) => ({

          ...table,

          name:
            table.name?.trim() ||
            `Table ${index + 1}`,

        }),
      )


  } catch {

    tables.value = []

  }

}


loadTables()


/*
|--------------------------------------------------------------------------
| CURRENT TABLE
|--------------------------------------------------------------------------
*/

const selectedTableIndex =
  ref(0)


const currentTable =
  computed(() => {

    return (
      tables.value[
        selectedTableIndex.value
      ] ?? null
    )

  })


/*
|--------------------------------------------------------------------------
| CELL SELECTION
|--------------------------------------------------------------------------
*/

const selectedCell =
  ref<string | null>(null)


function selectCell(
  row: number,
  column: number,
) {

  selectedCell.value =
    `${row}-${column}`

}


/*
|--------------------------------------------------------------------------
| TABLE RENAMING
|--------------------------------------------------------------------------
*/

/*
 * Index of the table currently
 * being renamed.
 *
 * null = no table is being renamed.
 */

const editingTableIndex =
  ref<number | null>(null)


/*
 * Temporary name while editing.
 */

const editingTableName =
  ref('')


/*
 * Reference to the rename input.
 */

const renameInput =
  ref<HTMLInputElement | null>(null)


/*
|--------------------------------------------------------------------------
| GET TABLE NAME
|--------------------------------------------------------------------------
*/

function getTableName(
  table: TableItem,
  index: number,
) {

  return (
    table.name?.trim() ||
    `Table ${index + 1}`
  )

}


/*
|--------------------------------------------------------------------------
| START RENAMING
|--------------------------------------------------------------------------
*/

async function startRenameTable(
  index: number,
) {

  /*
   * Do not start another edit
   * if one is already active.
   */

  if (
    editingTableIndex.value !== null
  ) {

    return

  }


  const table =
    tables.value[index]


  if (!table) {

    return

  }


  /*
   * Store current name
   * in temporary input.
   */

  editingTableIndex.value =
    index


  editingTableName.value =
    getTableName(
      table,
      index,
    )


  /*
   * Wait until Vue renders
   * the input element.
   */

  await nextTick()


  renameInput.value?.focus()

  renameInput.value?.select()

}


/*
|--------------------------------------------------------------------------
| SAVE TABLE NAME
|--------------------------------------------------------------------------
*/

function saveTableName() {

  const index =
    editingTableIndex.value


  if (index === null) {

    return

  }


  const table =
    tables.value[index]


  if (!table) {

    cancelRenameTable()

    return

  }


  /*
   * Remove extra spaces.
   */

  const newName =
    editingTableName.value.trim()


  /*
   * Do not allow empty names.
   */

  if (!newName) {

    cancelRenameTable()

    return

  }


  /*
   * Update table name.
   */

  table.name = newName


  /*
   * Save all tables.
   */

  saveTablesToSessionStorage()


  /*
   * Exit edit mode.
   */

  editingTableIndex.value =
    null

  editingTableName.value =
    ''

}


/*
|--------------------------------------------------------------------------
| CANCEL TABLE NAME
|--------------------------------------------------------------------------
*/

function cancelRenameTable() {

  editingTableIndex.value =
    null

  editingTableName.value =
    ''

}


/*
|--------------------------------------------------------------------------
| RENAME KEYBOARD HANDLER
|--------------------------------------------------------------------------
*/

function handleRenameKeydown(
  event: KeyboardEvent,
) {

  /*
   * Enter → save
   */

  if (
    event.key === 'Enter'
  ) {

    event.preventDefault()

    saveTableName()

    return

  }


  /*
   * Escape → cancel
   */

  if (
    event.key === 'Escape'
  ) {

    event.preventDefault()

    cancelRenameTable()

  }

}


/*
|--------------------------------------------------------------------------
| SAVE TABLES TO SESSION STORAGE
|--------------------------------------------------------------------------
*/

function saveTablesToSessionStorage() {

  sessionStorage.setItem(
    'chatify-all-tables',
    JSON.stringify(
      tables.value,
    ),
  )

}


/*
|--------------------------------------------------------------------------
| SELECT TABLE
|--------------------------------------------------------------------------
*/

function selectTable(
  index: number,
) {

  if (isMergeMode.value) {

    toggleMergeTable(index)

    return

  }


  selectedTableIndex.value =
    index


  selectedCell.value =
    null

}


/*
|--------------------------------------------------------------------------
| MERGE MODE
|--------------------------------------------------------------------------
*/

const isMergeMode =
  ref(false)


/*
|--------------------------------------------------------------------------
| TABLES SELECTED FOR MERGING
|--------------------------------------------------------------------------
*/

const mergeTableIndexes =
  ref<number[]>([])


/*
|--------------------------------------------------------------------------
| TOGGLE MERGE TABLE
|--------------------------------------------------------------------------
*/

function toggleMergeTable(
  index: number,
) {

  if (
    mergeTableIndexes.value.includes(
      index,
    )
  ) {

    mergeTableIndexes.value =
      mergeTableIndexes.value.filter(
        (item) =>
          item !== index,
      )

    return

  }


  mergeTableIndexes.value = [
    ...mergeTableIndexes.value,
    index,
  ]

}


/*
|--------------------------------------------------------------------------
| START MERGE MODE
|--------------------------------------------------------------------------
*/

function startMergeMode() {

  if (
    tables.value.length < 2
  ) {

    return

  }


  isMergeMode.value =
    true


  mergeTableIndexes.value =
    []


  selectedCell.value =
    null

}


/*
|--------------------------------------------------------------------------
| CANCEL MERGE MODE
|--------------------------------------------------------------------------
*/

function cancelMergeMode() {

  isMergeMode.value =
    false


  mergeTableIndexes.value =
    []


  selectedCell.value =
    null

}


/*
|--------------------------------------------------------------------------
| MERGE TABLES
|--------------------------------------------------------------------------
*/

function mergeTables() {

  if (
    mergeTableIndexes.value.length <
    2
  ) {

    return

  }


  /*
   * Get selected tables.
   */

  const selectedTables =
    mergeTableIndexes.value
      .map(
        (index) =>
          tables.value[index],
      )
      .filter(
        (
          item,
        ): item is TableItem =>
          Boolean(item),
      )


  if (
    selectedTables.length < 2
  ) {

    return

  }


  /*
   * ------------------------------------------------------
   * COLLECT UNIQUE HEADERS
   * ------------------------------------------------------
   */

  const headers: string[] = []


  for (
    const item of selectedTables
  ) {

    for (
      const header of
      item.table.headers
    ) {

      if (
        !headers.includes(
          header,
        )
      ) {

        headers.push(header)

      }

    }

  }


  /*
   * ------------------------------------------------------
   * COLLECT ROWS
   * ------------------------------------------------------
   */

  const rows: string[][] = []


  for (
    const item of selectedTables
  ) {

    const table =
      item.table


    /*
     * New format.
     */

    if (
      table.rows &&
      table.rows.length > 0
    ) {

      for (
        const row of table.rows
      ) {

        rows.push([
          ...row,
        ])

      }


      continue

    }


    /*
     * Old format.
     */

    if (
      table.values.length > 0
    ) {

      rows.push([
        ...table.values,
      ])

    }

  }


  /*
   * Backward compatibility.
   */

  const values =
    rows[0] ?? []


  /*
   * ------------------------------------------------------
   * CREATE MERGED TABLE
   * ------------------------------------------------------
   */

  const mergedTable:
    TableItem = {

    message: {

      ...selectedTables[0].message,

      id:
        `merged-${Date.now()}`,

    },


    /*
     * Default name for merged table.
     */

    name:
      `Merged Table ${tables.value.length + 1}`,

    table: {

      headers,

      values,

      rows,

    },

  }


  /*
   * ------------------------------------------------------
   * UPDATE TABLE LIST
   * ------------------------------------------------------
   */

  const updatedTables = [

    ...tables.value,

    mergedTable,

  ]


  /*
   * Save.
   */

  sessionStorage.setItem(
    'chatify-all-tables',
    JSON.stringify(
      updatedTables,
    ),
  )


  /*
   * Update Vue state.
   */

  tables.value =
    updatedTables


  /*
   * Select merged table.
   */

  selectedTableIndex.value =
    updatedTables.length - 1


  /*
   * Exit merge mode.
   */

  isMergeMode.value =
    false


  mergeTableIndexes.value =
    []


  selectedCell.value =
    null

}


/*
|--------------------------------------------------------------------------
| GO BACK
|--------------------------------------------------------------------------
*/

function goBack() {

  window.history.back()

}

</script>


<template>

  <div class="airtable-page">


    <!-- =====================================================
         TOP NAVBAR
    ====================================================== -->

    <header
      class="airtable-navbar"
    >

      <div
        class="airtable-brand"
      >

        <div
          class="airtable-logo"
        >
          A
        </div>

        <span
          class="airtable-brand-name"
        >
          Chatify
        </span>

      </div>


      <div
        class="airtable-workspace"
      >

        <span>
          Tables
        </span>

        <span
          class="airtable-chevron"
        >
          ›
        </span>

        <strong>
          All Tables
        </strong>

      </div>


      <div
        class="airtable-navbar-actions"
      >

        <button
          type="button"
          class="navbar-button"
          title="Back"
          @click="goBack"
        >
          ← Back
        </button>


        <button
          type="button"
          class="navbar-button"
        >
          Share
        </button>

      </div>

    </header>


    <!-- =====================================================
         MAIN AREA
    ====================================================== -->

    <div
      class="airtable-main"
    >


      <!-- ===================================================
           LEFT SIDEBAR
      ==================================================== -->

      <aside
        class="tables-sidebar"
      >

        <div
          class="sidebar-header"
        >

          <div
            class="sidebar-title"
          >

            <span>
              Tables
            </span>

            <span
              class="sidebar-count"
            >
              {{ tables.length }}
            </span>

          </div>

        </div>


        <!-- =================================================
             TABLE LIST
        ================================================== -->

        <div
          class="sidebar-table-list"
        >

          <!-- NO TABLES -->

          <div
            v-if="tables.length === 0"
            class="sidebar-empty"
          >
            No tables
          </div>


          <!-- TABLES -->

          <div
            v-for="(
              table,
              index
            ) in tables"
            :key="table.message.id || index"
            class="sidebar-table-item"
            :class="{

              active:
                !isMergeMode &&
                selectedTableIndex === index,

              'merge-selected':
                isMergeMode &&
                mergeTableIndexes.includes(
                  index,
                ),

            }"
            @click="selectTable(index)"
          >


            <!-- =================================================
                 MERGE CHECKBOX
            ================================================== -->

            <span
              v-if="isMergeMode"
              class="merge-checkbox"
              :class="{
                checked:
                  mergeTableIndexes.includes(
                    index,
                  )
              }"
            >

              {{
                mergeTableIndexes.includes(
                  index,
                )
                  ? '✓'
                  : ''
              }}

            </span>


            <!-- TABLE ICON -->

            <span
              v-else
              class="sidebar-table-icon"
            >
              ▦
            </span>


            <!-- =================================================
                 NORMAL TABLE NAME
            ================================================== -->

            <template
              v-if="
                editingTableIndex !==
                index
              "
            >

              <span
                class="sidebar-table-name"
                :title="
                  getTableName(
                    table,
                    index,
                  )
                "
              >
                {{
                  getTableName(
                    table,
                    index,
                  )
                }}
              </span>


              <!-- RENAME BUTTON -->

              <button
                v-if="!isMergeMode"
                type="button"
                class="rename-table-button"
                title="Rename table"
                @click.stop="
                  startRenameTable(index)
                "
              >
                ⋮
              </button>

            </template>


            <!-- =================================================
                 RENAME INPUT
            ================================================== -->

            <input
              v-else
              ref="renameInput"
              v-model="
                editingTableName
              "
              class="rename-table-input"
              type="text"
              maxlength="80"
              @click.stop
              @keydown="
                handleRenameKeydown
              "
              @blur="
                saveTableName
              "
            />

          </div>

        </div>


        <!-- =================================================
             MERGE MODE CONTROLS
        ================================================== -->

        <div
          v-if="isMergeMode"
          class="sidebar-merge-controls"
        >

          <div
            class="merge-selection-count"
          >

            {{
              mergeTableIndexes.length
            }}

            {{
              mergeTableIndexes.length ===
              1
                ? 'table'
                : 'tables'
            }}

            selected

          </div>


          <button
            type="button"
            class="merge-cancel-button"
            @click="cancelMergeMode"
          >
            Cancel
          </button>


          <button
            type="button"
            class="merge-confirm-button"
            :disabled="
              mergeTableIndexes.length < 2
            "
            @click="mergeTables"
          >

            Merge
            {{
              mergeTableIndexes.length
            }}

          </button>

        </div>

      </aside>


      <!-- ===================================================
           RIGHT CONTENT
      ==================================================== -->

      <section
        class="airtable-right-content"
      >


        <!-- ================================================
             TABLE HEADER
        ================================================= -->

        <div
          class="airtable-table-header"
        >

          <div
            class="table-title-section"
          >

            <div
              class="table-icon"
            >
              ▦
            </div>


            <div
              class="table-name-wrapper"
            >

              <h1>
                {{
                  currentTable
                    ? getTableName(
                        currentTable,
                        selectedTableIndex,
                      )
                    : 'Conversation Tables'
                }}
              </h1>

              <span
                class="table-count"
              >
                {{ tables.length }}
              </span>

            </div>

          </div>


          <div
            class="table-header-actions"
          >

            <!-- FIND -->

            <button
              type="button"
              class="header-action"
            >
              🔍
              <span>
                Find
              </span>
            </button>


            <!-- SORT -->

            <button
              type="button"
              class="header-action"
            >
              ↕
              <span>
                Sort
              </span>
            </button>


            <!-- FILTER -->

            <button
              type="button"
              class="header-action"
            >
              ⚙
              <span>
                Filter
              </span>
            </button>


            <!-- MERGE -->

            <button
              type="button"
              class="header-action merge-button"
              :class="{
                active:
                  isMergeMode
              }"
              :disabled="
                isMergeMode ||
                tables.length < 2
              "
              @click="
                startMergeMode
              "
            >

              🔗

              <span>
                {{
                  isMergeMode
                    ? 'Selecting...'
                    : 'Merge'
                }}
              </span>

            </button>

          </div>

        </div>


        <!-- ================================================
             TABLE CONTENT
        ================================================= -->

        <main
          class="airtable-content"
        >


          <!-- EMPTY STATE -->

          <div
            v-if="!currentTable"
            class="airtable-empty"
          >

            <div
              class="empty-icon"
            >
              ▦
            </div>


            <h2>
              No tables found
            </h2>


            <p>
              There are no tables available
              in this conversation.
            </p>


            <button
              type="button"
              class="empty-back-button"
              @click="goBack"
            >
              Go Back
            </button>

          </div>


          <!-- =============================================
               TABLE
          ============================================== -->

          <div
            v-else
            class="grid-wrapper"
          >

            <table
              class="airtable-grid"
            >


              <!-- TABLE HEADER -->

              <thead>

                <tr>

                  <th
                    class="row-number-header"
                  >
                    #
                  </th>


                  <th
                    v-for="(
                      header,
                      index
                    ) in currentTable.table.headers"
                    :key="index"
                    class="column-header"
                  >

                    <div
                      class="column-header-content"
                    >

                      <span
                        class="column-type"
                      >
                        A
                      </span>


                      <span
                        class="column-name"
                      >
                        {{ header }}
                      </span>


                      <button
                        type="button"
                        class="column-menu"
                      >
                        ⋮
                      </button>

                    </div>

                  </th>


                  <th
                    class="add-column"
                  >
                    +
                  </th>

                </tr>

              </thead>


              <!-- TABLE BODY -->

              <tbody>


                <!-- NEW FORMAT -->

                <template
                  v-if="
                    currentTable.table.rows &&
                    currentTable.table.rows.length >
                      0
                  "
                >

                  <tr
                    v-for="(
                      row,
                      rowIndex
                    ) in currentTable.table.rows"
                    :key="rowIndex"
                  >

                    <td
                      class="row-number"
                    >
                      {{ rowIndex + 1 }}
                    </td>


                    <td
                      v-for="(
                        value,
                        columnIndex
                      ) in row"
                      :key="columnIndex"
                      class="grid-cell"
                      :class="{
                        selected:
                          selectedCell ===
                          `${rowIndex}-${columnIndex}`
                      }"
                      @click="
                        selectCell(
                          rowIndex,
                          columnIndex,
                        )
                      "
                    >
                      {{ value }}
                    </td>


                    <td
                      class="empty-cell"
                    >
                    </td>

                  </tr>

                </template>


                <!-- OLD FORMAT -->

                <tr v-else>

                  <td
                    class="row-number"
                  >
                    1
                  </td>


                  <td
                    v-for="(
                      value,
                      index
                    ) in currentTable.table.values"
                    :key="index"
                    class="grid-cell"
                    :class="{
                      selected:
                        selectedCell ===
                        `0-${index}`
                    }"
                    @click="
                      selectCell(
                        0,
                        index,
                      )
                    "
                  >
                    {{ value }}
                  </td>


                  <td
                    class="empty-cell"
                  >
                  </td>

                </tr>

              </tbody>

            </table>

          </div>

        </main>


        <!-- ================================================
             STATUS BAR
        ================================================= -->

        <footer
          class="airtable-statusbar"
        >

          <div
            class="status-left"
          >

            <span
              class="status-item"
            >

              {{
                currentTable?.table
                  .headers.length ??
                0
              }}

              fields

            </span>


            <span
              class="status-separator"
            >
              |
            </span>


            <span
              class="status-item"
            >

              {{
                currentTable?.table.rows
                  ?.length ??
                (currentTable
                  ? 1
                  : 0)
              }}

              records

            </span>


            <span
              class="status-separator"
            >
              |
            </span>


            <span
              v-if="
                tables.length > 0
              "
              class="status-item"
            >

              {{
                currentTable
                  ? getTableName(
                      currentTable,
                      selectedTableIndex,
                    )
                  : ''
              }}

            </span>

          </div>


          <div
            class="status-right"
          >

            <span>
              Grid view
            </span>

            <span>
              100%
            </span>

          </div>

        </footer>

      </section>

    </div>

  </div>

</template>


<style scoped>

/* =========================================================
   GLOBAL
========================================================= */

* {
  box-sizing: border-box;
}


/* =========================================================
   PAGE
========================================================= */

.airtable-page {
  width: 100%;
  height: 100vh;

  display: flex;
  flex-direction: column;

  overflow: hidden;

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
   TOP NAVBAR
========================================================= */

.airtable-navbar {
  height: 52px;

  flex-shrink: 0;

  display: flex;
  align-items: center;

  padding: 0 16px;

  border-bottom: 1px solid #e5e7eb;

  background: #ffffff;
}


.airtable-brand {
  display: flex;
  align-items: center;

  gap: 8px;

  min-width: 170px;
}


.airtable-logo {
  width: 28px;
  height: 28px;

  display: flex;
  align-items: center;
  justify-content: center;

  border-radius: 6px;

  background: #2d7ff9;

  color: #ffffff;

  font-size: 14px;
  font-weight: 700;
}


.airtable-brand-name {
  font-size: 15px;
  font-weight: 600;

  color: #111827;
}


.airtable-workspace {
  display: flex;
  align-items: center;

  gap: 8px;

  font-size: 13px;

  color: #6b7280;
}


.airtable-workspace strong {
  color: #111827;

  font-weight: 600;
}


.airtable-chevron {
  color: #9ca3af;
}


.airtable-navbar-actions {
  margin-left: auto;

  display: flex;
  align-items: center;

  gap: 8px;
}


.navbar-button {
  height: 32px;

  padding: 0 12px;

  border: 1px solid #d1d5db;

  border-radius: 6px;

  background: #ffffff;

  color: #374151;

  font-size: 12px;

  cursor: pointer;
}


.navbar-button:hover {
  background: #f9fafb;
}


/* =========================================================
   MAIN LAYOUT
========================================================= */

.airtable-main {
  flex: 1;

  min-height: 0;

  display: flex;

  overflow: hidden;
}


/* =========================================================
   LEFT SIDEBAR
========================================================= */

.tables-sidebar {
  width: 230px;

  min-width: 230px;

  height: 100%;

  display: flex;

  flex-direction: column;

  border-right: 1px solid #e5e7eb;

  background: #f8fafc;
}


.sidebar-header {
  height: 48px;

  flex-shrink: 0;

  display: flex;

  align-items: center;

  padding: 0 12px;

  border-bottom: 1px solid #e5e7eb;

  background: #ffffff;
}


.sidebar-title {
  display: flex;

  align-items: center;

  gap: 7px;

  color: #374151;

  font-size: 13px;

  font-weight: 600;
}


.sidebar-count {
  min-width: 20px;

  height: 20px;

  display: flex;

  align-items: center;

  justify-content: center;

  padding: 0 5px;

  border-radius: 5px;

  background: #eef2f7;

  color: #64748b;

  font-size: 10px;
}


.sidebar-table-list {
  flex: 1;

  min-height: 0;

  overflow-y: auto;

  padding: 6px;
}


.sidebar-empty {
  padding: 14px 10px;

  color: #9ca3af;

  font-size: 12px;

  text-align: center;
}


/* =========================================================
   SIDEBAR TABLE ITEM
========================================================= */

.sidebar-table-item {
  width: 100%;

  min-height: 38px;

  display: flex;

  align-items: center;

  gap: 8px;

  padding: 0 8px;

  margin-bottom: 2px;

  border: 1px solid transparent;

  border-radius: 6px;

  background: transparent;

  color: #4b5563;

  cursor: pointer;

  font-size: 12px;

  transition:
    background 100ms ease,
    border-color 100ms ease;
}


.sidebar-table-item:hover {
  background: #eef2f7;
}


.sidebar-table-item.active {
  background: #e8f1ff;

  border-color: #c7dcff;

  color: #1d4ed8;

  font-weight: 600;
}


.sidebar-table-item.merge-selected {
  background: #eff6ff;

  border-color: #93c5fd;

  color: #2563eb;

  font-weight: 600;
}


.sidebar-table-icon {
  width: 20px;

  flex-shrink: 0;

  display: flex;

  align-items: center;

  justify-content: center;

  color: #64748b;

  font-size: 14px;
}


.sidebar-table-name {
  flex: 1;

  min-width: 0;

  overflow: hidden;

  text-overflow: ellipsis;

  white-space: nowrap;
}


/* =========================================================
   RENAME BUTTON
========================================================= */

.rename-table-button {
  width: 24px;

  height: 24px;

  flex-shrink: 0;

  display: flex;

  align-items: center;

  justify-content: center;

  border: none;

  border-radius: 4px;

  background: transparent;

  color: #94a3b8;

  cursor: pointer;

  font-size: 15px;

  opacity: 0;
}


.sidebar-table-item:hover
.rename-table-button {
  opacity: 1;
}


.rename-table-button:hover {
  background: #dbeafe;

  color: #2563eb;
}


/* =========================================================
   RENAME INPUT
========================================================= */

.rename-table-input {
  flex: 1;

  min-width: 0;

  height: 28px;

  padding: 0 7px;

  border: 1px solid #2d7ff9;

  border-radius: 4px;

  outline: none;

  background: #ffffff;

  color: #111827;

  font-family: inherit;

  font-size: 12px;

  box-shadow:
    0 0 0 2px
    rgba(45, 127, 249, 0.12);
}


.rename-table-input:focus {
  border-color: #2563eb;
}


/* =========================================================
   MERGE CHECKBOX
========================================================= */

.merge-checkbox {
  width: 17px;
  height: 17px;

  flex-shrink: 0;

  display: inline-flex;

  align-items: center;

  justify-content: center;

  border: 1px solid #cbd5e1;

  border-radius: 4px;

  background: #ffffff;

  color: #ffffff;

  font-size: 11px;

  font-weight: 700;
}


.merge-checkbox.checked {
  border-color: #2d7ff9;

  background: #2d7ff9;

  color: #ffffff;
}


/* =========================================================
   SIDEBAR MERGE CONTROLS
========================================================= */

.sidebar-merge-controls {
  flex-shrink: 0;

  padding: 10px;

  border-top: 1px solid #e5e7eb;

  background: #ffffff;
}


.merge-selection-count {
  margin-bottom: 8px;

  color: #64748b;

  font-size: 11px;

  font-weight: 600;
}


.merge-cancel-button,
.merge-confirm-button {
  width: 100%;

  height: 30px;

  border-radius: 5px;

  font-size: 11px;

  cursor: pointer;
}


.merge-cancel-button {
  margin-bottom: 6px;

  border: 1px solid #d1d5db;

  background: #ffffff;

  color: #374151;
}


.merge-cancel-button:hover {
  background: #f9fafb;
}


.merge-confirm-button {
  border: 1px solid #2d7ff9;

  background: #2d7ff9;

  color: #ffffff;

  font-weight: 600;
}


.merge-confirm-button:hover:not(:disabled) {
  background: #2563eb;
}


.merge-confirm-button:disabled {
  opacity: 0.45;

  cursor: not-allowed;
}


/* =========================================================
   RIGHT CONTENT
========================================================= */

.airtable-right-content {
  flex: 1;

  min-width: 0;

  min-height: 0;

  display: flex;

  flex-direction: column;

  overflow: hidden;
}


/* =========================================================
   TABLE HEADER
========================================================= */

.airtable-table-header {
  height: 58px;

  flex-shrink: 0;

  display: flex;

  align-items: center;

  justify-content: space-between;

  padding: 0 18px;

  border-bottom: 1px solid #e5e7eb;

  background: #ffffff;
}


.table-title-section {
  display: flex;

  align-items: center;

  gap: 10px;
}


.table-icon {
  width: 30px;
  height: 30px;

  display: flex;

  align-items: center;

  justify-content: center;

  border-radius: 5px;

  background: #eaf2ff;

  color: #2d7ff9;

  font-size: 16px;
}


.table-name-wrapper {
  display: flex;

  align-items: center;

  gap: 6px;
}


.table-name-wrapper h1 {
  margin: 0;

  max-width: 400px;

  overflow: hidden;

  text-overflow: ellipsis;

  white-space: nowrap;

  font-size: 16px;

  font-weight: 600;

  color: #111827;
}


.table-count {
  display: inline-flex;

  align-items: center;

  justify-content: center;

  min-width: 22px;

  height: 22px;

  padding: 0 6px;

  border-radius: 5px;

  background: #f1f5f9;

  color: #64748b;

  font-size: 11px;

  font-weight: 600;
}


/* =========================================================
   HEADER ACTIONS
========================================================= */

.table-header-actions {
  display: flex;

  align-items: center;

  gap: 4px;
}


.header-action {
  height: 32px;

  display: flex;

  align-items: center;

  gap: 6px;

  padding: 0 10px;

  border: none;

  border-radius: 6px;

  background: transparent;

  color: #4b5563;

  font-size: 12px;

  cursor: pointer;
}


.header-action:hover {
  background: #f3f4f6;
}


.header-action:disabled {
  cursor: default;

  opacity: 0.7;
}


.merge-button {
  color: #2d7ff9;
}


.merge-button:hover {
  background: #f0f7ff;
}


.merge-button.active {
  background: #f0f7ff;

  color: #2563eb;
}


/* =========================================================
   TABLE CONTENT
========================================================= */

.airtable-content {
  flex: 1;

  min-height: 0;

  overflow: auto;

  background: #ffffff;
}


.grid-wrapper {
  width: max-content;

  min-width: 100%;
}


/* =========================================================
   AIRTABLE GRID
========================================================= */

.airtable-grid {
  border-collapse: separate;

  border-spacing: 0;

  width: max-content;

  min-width: 100%;

  table-layout: fixed;

  font-size: 13px;
}


.airtable-grid th,
.airtable-grid td {
  border-right: 1px solid #e5e7eb;

  border-bottom: 1px solid #e5e7eb;

  padding: 0;

  height: 36px;

  text-align: left;

  white-space: nowrap;
}


/* =========================================================
   ROW NUMBER HEADER
========================================================= */

.row-number-header {
  position: sticky;

  left: 0;

  z-index: 5;

  width: 48px;

  min-width: 48px;

  text-align: center !important;

  background: #f8fafc;

  color: #9ca3af;

  font-size: 11px;

  font-weight: 500;
}


/* =========================================================
   COLUMN HEADER
========================================================= */

.column-header {
  position: sticky;

  top: 0;

  z-index: 4;

  min-width: 180px;

  background: #f8fafc;

  color: #374151;
}


.column-header-content {
  height: 36px;

  display: flex;

  align-items: center;

  padding: 0 8px;
}


.column-type {
  width: 20px;
  height: 20px;

  display: flex;

  align-items: center;

  justify-content: center;

  margin-right: 7px;

  border-radius: 4px;

  background: #e5e7eb;

  color: #6b7280;

  font-size: 10px;

  font-weight: 700;
}


.column-name {
  overflow: hidden;

  text-overflow: ellipsis;

  font-size: 12px;

  font-weight: 600;
}


.column-menu {
  margin-left: auto;

  border: none;

  background: transparent;

  color: #9ca3af;

  cursor: pointer;

  font-size: 16px;
}


.column-menu:hover {
  color: #374151;
}


/* =========================================================
   ADD COLUMN
========================================================= */

.add-column {
  width: 46px;

  min-width: 46px;

  text-align: center !important;

  background: #f8fafc;

  color: #9ca3af;

  cursor: pointer;
}


.add-column:hover {
  background: #f1f5f9;

  color: #374151;
}


/* =========================================================
   ROW NUMBERS
========================================================= */

.row-number {
  position: sticky;

  left: 0;

  z-index: 3;

  width: 48px;

  min-width: 48px;

  text-align: center !important;

  background: #f8fafc;

  color: #9ca3af;

  font-size: 11px;
}


/* =========================================================
   GRID CELLS
========================================================= */

.grid-cell {
  min-width: 180px;

  padding: 0 10px !important;

  background: #ffffff;

  color: #374151;

  cursor: cell;

  transition:
    background 100ms ease;
}


.grid-cell:hover {
  background: #f8fafc;
}


.grid-cell.selected {
  position: relative;

  background: #f0f7ff;

  outline: 2px solid #2d7ff9;

  outline-offset: -2px;
}


.empty-cell {
  min-width: 46px;

  background: #ffffff;
}


/* =========================================================
   EMPTY STATE
========================================================= */

.airtable-empty {
  height: 100%;

  display: flex;

  flex-direction: column;

  align-items: center;

  justify-content: center;

  text-align: center;
}


.empty-icon {
  width: 56px;
  height: 56px;

  display: flex;

  align-items: center;

  justify-content: center;

  margin-bottom: 12px;

  border-radius: 8px;

  background: #eaf2ff;

  color: #2d7ff9;

  font-size: 24px;
}


.airtable-empty h2 {
  margin: 0 0 6px;

  font-size: 16px;
}


.airtable-empty p {
  margin: 0 0 16px;

  color: #6b7280;

  font-size: 13px;
}


.empty-back-button {
  padding: 8px 14px;

  border: 1px solid #d1d5db;

  border-radius: 6px;

  background: #ffffff;

  cursor: pointer;
}


/* =========================================================
   STATUS BAR
========================================================= */

.airtable-statusbar {
  height: 34px;

  flex-shrink: 0;

  display: flex;

  align-items: center;

  justify-content: space-between;

  padding: 0 14px;

  border-top: 1px solid #e5e7eb;

  background: #f8fafc;

  color: #6b7280;

  font-size: 11px;
}


.status-left,
.status-right {
  display: flex;

  align-items: center;

  gap: 10px;
}


.status-separator {
  color: #d1d5db;
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media (max-width: 700px) {

  .tables-sidebar {
    width: 180px;

    min-width: 180px;
  }


  .airtable-brand {
    min-width: auto;
  }


  .airtable-brand-name {
    display: none;
  }


  .airtable-workspace {
    margin-left: 12px;
  }


  .header-action span {
    display: none;
  }


  .airtable-table-header {
    padding: 0 10px;
  }


  .table-name-wrapper h1 {
    max-width: 220px;

    font-size: 14px;
  }

}

</style>