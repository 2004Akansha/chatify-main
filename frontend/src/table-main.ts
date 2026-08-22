import { createApp } from 'vue'
import TableView from './components/thread/TableView.vue'

const element = document.getElementById('table-view-app')

if (element) {
  createApp(TableView).mount(element)
}