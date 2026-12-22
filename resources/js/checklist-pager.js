/**
 * x-data="checklistPager(<pages>)" on the panel of a paged checklist (livewire/maintenance-logs/partials/checklist-panel).
 * Every page stays in the DOM and is only hidden, so changing page sends no request and loses nothing.
 * The element carries data-error-pages, a JSON list of the pages with validation errors, kept by the server render.
 */
export function registerChecklistPager(Alpine) {
    Alpine.data('checklistPager', (pages) => ({
        pages,
        page: 0,
        errorPages: [],
        observer: null,

        init() {
            const read = () => (this.errorPages = JSON.parse(this.$root.dataset.errorPages || '[]'))

            this.observer = new MutationObserver(read)
            this.observer.observe(this.$root, { attributes: true, attributeFilter: ['data-error-pages'] })
            read()
        },

        destroy() {
            this.observer?.disconnect()
        },

        get isLast() {
            return this.page === this.pages.length - 1
        },

        /** "A. Exterior (7/10)", with a warning mark when the page has errors. */
        label(index) {
            const page = this.pages[index]
            let count = ''

            if (page.total > 0) {
                const answered = page.answered ?? page.ids.filter((id) => (this.$wire.form.answers[id]?.response ?? '') !== '').length
                count = ` (${answered}/${page.total})`
            }

            return `${this.errorPages.includes(index) ? '⚠ ' : ''}${index + 1}. ${page.name}${count}`
        },

        go(index, focus = true) {
            this.page = Math.max(0, Math.min(this.pages.length - 1, Number(index)))

            this.$nextTick(() => {
                this.$root.querySelector('[data-pager-scroll]').scrollTop = 0

                // Below lg the page itself scrolls, so bring the panel's top back into view.
                if (window.matchMedia('(max-width: 1023px)').matches) {
                    this.$root.scrollIntoView({ block: 'start' })
                }

                if (focus) {
                    this.$root.querySelector(`[data-page="${this.page}"] [data-page-heading]`)?.focus({ preventScroll: true })
                }
            })
        },

        /** After a refused save: open the first page with an error and put the cursor on the first bad field. */
        showFirstError() {
            // Livewire has morphed by the time the call resolves; wait for the observer and Alpine to catch up.
            setTimeout(() => {
                this.errorPages = JSON.parse(this.$root.dataset.errorPages || '[]')

                if (this.errorPages.length > 0) {
                    this.go(this.errorPages[0], false)
                }

                this.$nextTick(() => {
                    // Without a bad page, the bad field is beside the panel (dates, header fields).
                    const scope = this.errorPages.length > 0 ? this.$root.querySelector(`[data-page="${this.page}"]`) : this.$root.closest('form')
                    const invalid = scope?.querySelector('[data-invalid]')

                    if (! invalid) {
                        return
                    }

                    // A refused save changed nothing, so keep asking before the page is left (pageGuard's flag).
                    this.touched = true
                    invalid.dispatchEvent(new CustomEvent('reveal', { bubbles: true }))

                    // Alpine shows the page on a later frame, and a hidden field cannot take focus.
                    setTimeout(() => {
                        invalid.scrollIntoView({ block: 'center' })
                        ;(invalid.querySelector('input, select, textarea') ?? invalid.querySelector('button'))?.focus({ preventScroll: true })
                    }, 100)
                })
            }, 50)
        },
    }))
}
