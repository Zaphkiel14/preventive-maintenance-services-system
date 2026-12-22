import { registerChart } from './chart'
import { registerChecklistPager } from './checklist-pager'
import { registerDatetimePicker } from './datetime-picker'
import { registerConfirmDialog } from './confirm-dialog'
import { registerStackTables } from './stack-table'
import { registerPageGuard } from './page-guard'
import { registerUnsavedGuard } from './unsaved-guard'

registerStackTables()

const register = (Alpine) => {
    registerConfirmDialog(Alpine)
    registerChart(Alpine)
    registerChecklistPager(Alpine)
    registerDatetimePicker(Alpine)
    registerUnsavedGuard(Alpine)
    registerPageGuard(Alpine)
}

// Livewire starts Alpine on DOMContentLoaded; this module runs before that.
if (window.Alpine) {
    register(window.Alpine)
} else {
    document.addEventListener('alpine:init', () => register(window.Alpine))
}
