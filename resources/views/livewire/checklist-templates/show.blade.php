<div class="flex flex-col gap-6">
    <flux:card>
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <flux:link :href="route('checklist-templates.index')" wire:navigate class="text-sm">&larr; {{ __('All checklists') }}</flux:link>
                <flux:heading size="xl" level="1" class="mt-1">{{ $this->template->name }}</flux:heading>
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <flux:badge size="sm" color="zinc">{{ $this->template->equipmentType->name }}</flux:badge>
                    <flux:badge size="sm" :color="$this->template->frequency->color()">{{ $this->template->frequency->label() }}</flux:badge>
                    <flux:badge size="sm" color="zinc">v{{ $this->template->version }}</flux:badge>
                    <flux:badge size="sm" :color="$this->template->is_active ? 'green' : 'zinc'">{{ $this->template->is_active ? __('Active') : __('Inactive') }}</flux:badge>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                @if ($this->template->is_active)
                    <flux:button icon="pause-circle" wire:click="deactivate">{{ __('Deactivate') }}</flux:button>
                @else
                    <flux:button icon="play-circle" wire:click="activate">{{ __('Activate') }}</flux:button>
                @endif
                <flux:button icon="pencil-square" x-on:click="$dispatch('edit-checklist-template', { id: {{ $this->template->id }} })">{{ __('Edit details') }}</flux:button>
                @if ($this->template->document_template_id)
                    <flux:button icon="document-magnifying-glass" :href="route('checklist-templates.document', $this->template)" target="_blank">{{ __('Preview document') }}</flux:button>
                @endif
                <flux:button icon="rectangle-group" x-on:click="$dispatch('edit-checklist-section', {})">{{ __('Add section') }}</flux:button>
                <flux:button variant="primary" icon="plus" x-on:click="$dispatch('edit-checklist-item', {})">{{ __('Add item') }}</flux:button>
            </div>
        </div>
    </flux:card>

    @if ($this->isLocked)
        <flux:callout variant="secondary" icon="lock-closed" :heading="__('This version has been used in maintenance logs')">
            <flux:callout.text>{{ __('Any change creates a new version. Past logs keep the version they used.') }}</flux:callout.text>
        </flux:callout>
    @endif

    <flux:card>
        <flux:heading size="lg" level="2">{{ __('Printed document') }}</flux:heading>
        @if ($this->template->documentTemplate)
            <dl class="mt-4 grid gap-4 sm:grid-cols-3">
                <div>
                    <dt><flux:text size="sm">{{ __('Document template') }}</flux:text></dt>
                    <dd class="mt-1 text-sm break-words">{{ $this->template->documentTemplate->name }}</dd>
                </div>
                <div>
                    <dt><flux:text size="sm">{{ __('Printed title') }}</flux:text></dt>
                    <dd class="mt-1 text-sm break-words">{{ $this->template->document_title ?: $this->template->name }}</dd>
                </div>
                <div>
                    <dt><flux:text size="sm">{{ __('Revision box') }}</flux:text></dt>
                    <dd class="mt-1 text-sm break-words whitespace-pre-line">{{ $this->template->document_revision ?: '—' }}</dd>
                </div>
            </dl>
        @else
            <flux:text class="mt-2">{{ __('This checklist has no printed document. Choose a document template under “Edit details” to add one.') }}</flux:text>
        @endif
    </flux:card>

    @if ($this->template->document_template_id || $this->fields->isNotEmpty())
        <flux:card>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <flux:heading size="lg" level="2">{{ __('Header fields') }}</flux:heading>
                <flux:button size="sm" icon="plus" x-on:click="$dispatch('edit-checklist-field', {})">{{ __('Add field') }}</flux:button>
            </div>

            <flux:table class="stack-table mt-4">
                <flux:table.columns>
                    <flux:table.column>{{ __('Label') }}</flux:table.column>
                    <flux:table.column>{{ __('Filled from') }}</flux:table.column>
                    <flux:table.column>{{ __('Printed in') }}</flux:table.column>
                    <flux:table.column />
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($this->fields as $field)
                        @php
                            $sameColumn = $this->fields->where('print_column', $field->print_column)->values();
                        @endphp
                        <flux:table.row :key="'field-'.$field->id">
                            <flux:table.cell variant="strong" data-label="{{ __('Label') }}">{{ $field->label }}</flux:table.cell>
                            <flux:table.cell data-label="{{ __('Filled from') }}">
                                <flux:badge size="sm" :color="$field->source->color()">{{ __($field->source->label()) }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell data-label="{{ __('Printed in') }}">{{ __($field->print_column->label()) }}</flux:table.cell>
                            <flux:table.cell>
                                <div class="flex items-center justify-end gap-1">
                                    <flux:button size="sm" variant="ghost" icon="chevron-up" :disabled="$sameColumn->first()->id === $field->id" wire:click="moveFieldUp({{ $field->id }})" :aria-label="__('Move :name up', ['name' => $field->label])" />
                                    <flux:button size="sm" variant="ghost" icon="chevron-down" :disabled="$sameColumn->last()->id === $field->id" wire:click="moveFieldDown({{ $field->id }})" :aria-label="__('Move :name down', ['name' => $field->label])" />
                                    <flux:button size="sm" variant="ghost" icon="pencil-square" x-on:click="$dispatch('edit-checklist-field', { id: {{ $field->id }} })" :aria-label="__('Edit :name', ['name' => $field->label])" />
                                    <flux:button size="sm" variant="ghost" icon="trash" :aria-label="__('Delete :name', ['name' => $field->label])"
                                        x-on:click="$dispatch('confirm-action', {
                                            title: {{ \Illuminate\Support\Js::from(__('Delete this header field?')) }},
                                            message: {{ \Illuminate\Support\Js::from($this->isLocked ? __('“:name” will be removed in a new version of this checklist.', ['name' => $field->label]) : __('“:name” will be removed. This cannot be undone.', ['name' => $field->label])) }},
                                            confirmLabel: {{ \Illuminate\Support\Js::from(__('Delete field')) }},
                                            destructive: true,
                                            run: () => $wire.deleteField({{ $field->id }}),
                                        })" />
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="4">
                                <flux:text class="py-6 text-center">{{ __('No header fields yet.') }}</flux:text>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </flux:card>
    @endif

    @php
        $looseItems = $this->items->whereNull('section_id')->values();
    @endphp

    @if ($looseItems->isNotEmpty() || $this->sections->isEmpty())
        <flux:card>
            @if ($this->sections->isNotEmpty())
                <flux:heading size="lg" level="2" class="mb-4">{{ __('Items without a section') }}</flux:heading>
            @endif
            @include('livewire.checklist-templates.items-table', ['items' => $looseItems, 'emptyHeading' => __('Empty checklist')])
        </flux:card>
    @endif

    @foreach ($this->sections as $section)
        @php
            $sameColumn = $this->sections->where('print_column', $section->print_column)->values();
        @endphp
        <flux:card wire:key="section-{{ $section->id }}">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <flux:heading size="lg" level="2" class="break-words">{{ $section->title }}</flux:heading>
                    @if ($section->subtitle)
                        <flux:text class="font-medium">{{ $section->subtitle }}</flux:text>
                    @endif
                    <flux:text size="sm" class="mt-1">
                        {{ __($section->print_column->label()) }} · {{ __('Headings') }}: {{ collect([$section->item_heading, $section->status_heading, $section->remarks_heading])->filter()->join(' | ') }}
                    </flux:text>
                </div>
                <div class="flex flex-wrap items-center gap-1">
                    <flux:button size="sm" icon="plus" x-on:click="$dispatch('edit-checklist-item', { sectionId: {{ $section->id }} })">{{ __('Add item') }}</flux:button>
                    <flux:button size="sm" variant="ghost" icon="chevron-up" :disabled="$sameColumn->first()->id === $section->id" wire:click="moveSectionUp({{ $section->id }})" :aria-label="__('Move :name up', ['name' => $section->title])" />
                    <flux:button size="sm" variant="ghost" icon="chevron-down" :disabled="$sameColumn->last()->id === $section->id" wire:click="moveSectionDown({{ $section->id }})" :aria-label="__('Move :name down', ['name' => $section->title])" />
                    <flux:button size="sm" variant="ghost" icon="pencil-square" x-on:click="$dispatch('edit-checklist-section', { id: {{ $section->id }} })" :aria-label="__('Edit :name', ['name' => $section->title])" />
                    <flux:button size="sm" variant="ghost" icon="trash" :aria-label="__('Delete :name', ['name' => $section->title])"
                        x-on:click="$dispatch('confirm-action', {
                            title: {{ \Illuminate\Support\Js::from(__('Delete this section and its items?')) }},
                            message: {{ \Illuminate\Support\Js::from($this->isLocked ? __('“:name” and its items (:count) will be removed in a new version of this checklist.', ['name' => $section->title, 'count' => $section->items->count()]) : __('“:name” and its items (:count) will be removed. This cannot be undone.', ['name' => $section->title, 'count' => $section->items->count()])) }},
                            confirmLabel: {{ \Illuminate\Support\Js::from(__('Delete section')) }},
                            destructive: true,
                            run: () => $wire.deleteSection({{ $section->id }}),
                        })" />
                </div>
            </div>

            @include('livewire.checklist-templates.items-table', ['items' => $section->items->values(), 'emptyHeading' => __('Empty section')])
        </flux:card>
    @endforeach

    <livewire:checklist-templates.edit />
    <livewire:checklist-templates.item-edit :template-id="$this->template->id" />
    <livewire:checklist-templates.section-edit :template-id="$this->template->id" />
    <livewire:checklist-templates.field-edit :template-id="$this->template->id" />
</div>
