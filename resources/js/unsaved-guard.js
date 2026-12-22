/**
 * x-data="unsavedGuard('<modal name>')" on a long form inside a modal. Any typing or choosing marks the form touched;
 * leaving a touched form (Cancel via tryClose(), Escape, the X button or a click outside) asks first. A clean form
 * closes at once, and closing from the server after a save never asks. Buttons that change the form without typing
 * (add or remove a line) carry data-edits.
 */
export function registerUnsavedGuard(Alpine) {
    Alpine.data('unsavedGuard', (modal) => ({
        touched: false,
        listeners: null,

        init() {
            const mark = () => (this.touched = true)

            this.listeners = new AbortController()
            const { signal } = this.listeners

            for (const type of ['input', 'change', 'field-edited']) {
                this.$el.addEventListener(type, mark, { signal })
            }

            this.$el.addEventListener('click', (event) => event.target.closest('[data-edits]') && mark(), { signal })

            const dialog = this.$el.closest('dialog')

            if (! dialog) {
                return
            }

            dialog.addEventListener('close', () => (this.touched = false), { signal })

            const hold = (event) => {
                event.preventDefault()
                event.stopPropagation()
                this.tryClose()
            }

            // Escape is stopped at the key press: Chrome may ignore a cancelled `cancel` event the second time.
            // On window so that a press with focus on <body> counts too; an open picker stops the key before it gets here.
            window.addEventListener('keydown', (event) => {
                const ours = event.target === document.body || dialog.contains(event.target)
                const asking = document.querySelector('dialog[data-modal="confirm-action"]')?.open

                if (event.key === 'Escape' && this.touched && dialog.open && ours && ! asking && ! event.defaultPrevented) {
                    hold(event)
                }
            }, { signal })

            // A click outside: Flux sends the dialog a `cancel` event and closes unless it is prevented.
            dialog.addEventListener('cancel', (event) => event.target === dialog && this.touched && hold(event), { signal })

            // The X button. Captured on the dialog, so it runs before Flux's own handler on the button.
            dialog.addEventListener('click', (event) => {
                const closer = event.target.closest('[data-flux-modal-close]')

                if (closer && closer.closest('dialog') === dialog && this.touched) {
                    hold(event)
                }
            }, { signal, capture: true })
        },

        destroy() {
            this.listeners?.abort()
        },

        tryClose() {
            if (! this.touched) {
                this.$flux.modal(modal).close()

                return
            }

            this.$dispatch('confirm-action', {
                title: 'Discard changes?',
                message: 'What you entered here has not been saved.',
                confirmLabel: 'Discard changes',
                cancelLabel: 'Keep editing',
                destructive: true,
                run: () => this.$flux.modal(modal).close(),
            })
        },
    }))
}
