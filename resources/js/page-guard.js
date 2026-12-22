/**
 * x-data="pageGuard" on a long form that lives on a full page (unsavedGuard is for modals). Typing or choosing marks
 * the form touched. While it is touched:
 *   - closing or reloading the tab asks the browser to confirm (beforeunload);
 *   - an in-app wire:navigate visit is cancelled and the shared <x-confirm-dialog> asks whether to leave.
 * Buttons that change the form without typing carry data-edits. Wrap each Livewire call that saves or leaves with
 * `guarded(() => $wire.save(), true)`: the guard lets that call's own redirect through, and `true` also marks the
 * form clean once the call has finished. The form is guarded again if the call fails.
 */
export function registerPageGuard(Alpine) {
    Alpine.data('pageGuard', () => ({
        touched: false,
        bypass: false,

        init() {
            const mark = () => (this.touched = true)

            this.$el.addEventListener('input', mark)
            this.$el.addEventListener('change', mark)
            this.$el.addEventListener('click', (event) => event.target.closest('[data-edits]') && mark())

            this.onBeforeUnload = (event) => {
                if (this.touched && ! this.bypass) {
                    event.preventDefault()
                }
            }

            // Livewire fires a cancelable `livewire:navigate` before every wire:navigate visit and redirect.
            this.onNavigate = (event) => {
                if (! this.touched || this.bypass) {
                    return
                }

                event.preventDefault()

                // Back/forward navigations have already changed the address bar; the page stays but the URL may differ.
                const url = event.detail?.url

                this.$dispatch('confirm-action', {
                    title: 'Leave without saving?',
                    message: 'What you entered has not been saved. Choose Save progress first to keep it.',
                    confirmLabel: 'Leave without saving',
                    cancelLabel: 'Keep editing',
                    destructive: true,
                    run: () => {
                        this.touched = false

                        if (url) {
                            window.Livewire.navigate(url.href ?? String(url))
                        }
                    },
                })
            }

            window.addEventListener('beforeunload', this.onBeforeUnload)
            document.addEventListener('livewire:navigate', this.onNavigate)
        },

        destroy() {
            window.removeEventListener('beforeunload', this.onBeforeUnload)
            document.removeEventListener('livewire:navigate', this.onNavigate)
        },

        async guarded(call, clean = false) {
            this.bypass = true

            try {
                await call()

                if (clean) {
                    this.touched = false
                }
            } finally {
                this.bypass = false
            }
        },
    }))
}
