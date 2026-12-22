<div class="flex flex-col gap-6">
    @php
        $device = $this->device;
        $type = $this->resolvedType;
        $overdue = $device->next_maintenance_due_on?->isBefore(today()) ?? false;
        $fields = [
            __('Property number') => $device->property_number,
            __('Serial number') => $device->serial_number,
            __('Brand') => $device->brand,
            __('Model') => $device->model,
            __('Custodian') => $device->custodian_name,
            __('Custodian position') => $device->custodian_position,
            __('Location') => $device->location,
            __('Location detail') => $device->location_detail,
            __('Date acquired') => $device->date_acquired?->format('M j, Y'),
            __('Next maintenance due') => $device->next_maintenance_due_on?->format('M j, Y'),
        ];
    @endphp

    <flux:card>
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
            <flux:link :href="route('devices.index')" wire:navigate class="text-sm">&larr; {{ __('All devices') }}</flux:link>
            <flux:heading size="xl" level="1" class="mt-1">{{ $device->description ?: ($device->brand.' '.$device->model) }}</flux:heading>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <flux:badge size="sm" :color="$device->source->color()">{{ $device->source->label() }}</flux:badge>
                @if ($device->registration_status !== \App\Enums\RegistrationStatus::NotRequired)
                    <flux:badge size="sm" :color="$device->registration_status->color()">{{ $device->registration_status->label() }}</flux:badge>
                @endif
                @if ($device->ims_document_status)
                    <flux:badge size="sm" :color="$device->ims_document_status->color()">{{ $device->ims_document_status->label() }}</flux:badge>
                @elseif ($device->isReadOnly())
                    <flux:badge size="sm" color="zinc">{{ __('No longer listed') }}</flux:badge>
                @endif
            </div>
        </div>

            @if ($this->openLog)
                <div class="flex w-full flex-col gap-1 sm:w-auto sm:items-end">
                    @if ($this->openLog->performed_by === auth()->id())
                        <flux:button variant="primary" icon="pencil-square" :href="route('maintenance-logs.edit', $this->openLog)" wire:navigate class="w-full sm:w-auto">{{ __('Continue :number', ['number' => $this->openLog->number]) }}</flux:button>
                    @else
                        <flux:button icon="eye" :href="route('maintenance-logs.show', $this->openLog)" wire:navigate class="w-full sm:w-auto">{{ __('View :number', ['number' => $this->openLog->number]) }}</flux:button>
                        <flux:text size="sm">{{ __(':name has it.', ['name' => $this->openLog->performer?->name ?? __('Someone else')]) }}</flux:text>
                    @endif
                </div>
            @elseif ($this->canLog)
                <flux:button variant="primary" icon="wrench-screwdriver" :href="route('maintenance-logs.create', $device)" wire:navigate class="w-full sm:w-auto">{{ __('Log maintenance') }}</flux:button>
            @endif
        </div>
    </flux:card>

    @if ($device->isReadOnly())
        <flux:callout variant="secondary" icon="lock-closed" :heading="__('This device is read-only')">
            <flux:callout.text>
                {{ $device->ims_document_status
                    ? __('The inventory system shows it as :status, so maintenance cannot be recorded.', ['status' => $device->ims_document_status->label()])
                    : __('The inventory system no longer lists it, so maintenance cannot be recorded.') }}
            </flux:callout.text>
        </flux:callout>
    @elseif ($this->logBlocker)
        <flux:callout variant="warning" icon="exclamation-circle" :heading="__('Maintenance cannot be recorded yet')">
            <flux:callout.text>
                {{ $this->logBlocker->label() }}
                @if ($this->logBlocker === \App\Enums\MaintenanceBlocker::NoChecklist)
                    @can('manage-maintenance-setup')
                        <flux:link :href="route('checklist-templates.index')" wire:navigate>{{ __('Open checklists') }}</flux:link>
                    @else
                        {{ __('Ask an administrator to set this up.') }}
                    @endcan
                @elseif ($this->logBlocker === \App\Enums\MaintenanceBlocker::NeedsClassification && $device->ims_inventory_item_id)
                    @can('manage-maintenance-setup')
                        <flux:link :href="route('ims-item-mappings.index')" wire:navigate>{{ __('Open IMS item mapping') }}</flux:link>
                    @else
                        {{ __('Ask an administrator to set this up.') }}
                    @endcan
                @endif
            </flux:callout.text>
        </flux:callout>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <flux:card class="lg:col-span-2">
            <flux:heading level="2" size="lg">{{ __('Details') }}</flux:heading>

            <dl class="mt-4 grid gap-x-6 gap-y-4 sm:grid-cols-2">
                @foreach ($fields as $label => $value)
                    <div>
                        <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ $label }}</dt>
                        <dd @class(['mt-0.5', 'text-zinc-800 dark:text-white' => ! ($overdue && $label === __('Next maintenance due')), 'font-medium text-red-700 dark:text-red-400' => $overdue && $label === __('Next maintenance due')])>{{ $value ?: '—' }}@if ($overdue && $label === __('Next maintenance due')) ({{ __('overdue') }})@endif</dd>
                    </div>
                @endforeach

                @if ($device->source->value === 'ims')
                    <div>
                        <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('IMS document') }}</dt>
                        <dd class="mt-0.5 text-zinc-800 dark:text-white">{{ $device->ims_document_number ?: '—' }}@if ($device->ims_document_type) <span class="text-zinc-500">({{ $device->ims_document_type }})</span>@endif</dd>
                    </div>
                @elseif ($device->legacy_document_no)
                    <div>
                        <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Paper document no.') }}</dt>
                        <dd class="mt-0.5 text-zinc-800 dark:text-white">{{ $device->legacy_document_no }}</dd>
                    </div>
                @endif
            </dl>
        </flux:card>

        <flux:card class="space-y-4">
            <flux:heading level="2" size="lg">{{ __('Equipment type') }}</flux:heading>

            @if ($type)
                <div>
                    <flux:text class="font-medium text-zinc-800 dark:text-white">{{ $type->name }}</flux:text>
                    <flux:text size="sm">{{ $device->equipment_type_id ? __('Set on this device.') : __('From the IMS item mapping.') }}</flux:text>
                </div>
            @else
                <div class="space-y-2">
                    <flux:badge color="amber" icon="exclamation-circle">{{ __('Needs classification') }}</flux:badge>
                    @if ($device->source->value === 'ims')
                        <flux:text size="sm">
                            {{ __('Map this item to an equipment type.') }}
                            @can('manage-maintenance-setup')
                                <flux:link :href="route('ims-item-mappings.index')" wire:navigate>{{ __('Open IMS item mapping') }}</flux:link>
                            @else
                                {{ __('Ask an administrator to set this up.') }}
                            @endcan
                        </flux:text>
                    @endif
                </div>
            @endif

            @unless ($device->isReadOnly())
                <form wire:submit="saveTypeOverride" class="space-y-3">
                    <flux:select wire:model="overrideTypeId" :label="$device->source->value === 'ims' ? __('Override for this device only') : __('Set equipment type')">
                        <flux:select.option value="">{{ $device->source->value === 'ims' ? __('Use the mapped type') : __('Choose an equipment type') }}</flux:select.option>
                        @foreach ($this->overrideOptions as $option)
                            <flux:select.option :value="$option->id">{{ $option->name }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <div class="flex flex-wrap gap-2">
                        <flux:button type="submit" size="sm" variant="primary">{{ __('Save type') }}</flux:button>
                        @if ($device->equipment_type_id)
                            <flux:button type="button" size="sm" variant="ghost" wire:click="clearTypeOverride">{{ __('Clear override') }}</flux:button>
                        @endif
                    </div>
                </form>
            @endunless
        </flux:card>
    </div>

    @if ($device->source->value !== 'ims' || $this->registrationRequests->isNotEmpty())
        @php
            $latestRequest = $this->registrationRequests->first();
            $registrationMessage = match ($device->registration_status) {
                \App\Enums\RegistrationStatus::Pending => __('Waiting to be sent to IMS.'),
                \App\Enums\RegistrationStatus::Submitted => __('Sent. Waiting for IMS staff.'),
                \App\Enums\RegistrationStatus::Linked => __('Registered in IMS under property number :number.', ['number' => $device->property_number ?: '—']),
                \App\Enums\RegistrationStatus::Rejected => __('IMS rejected this registration.'),
                default => null,
            };
        @endphp

        <flux:card class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <flux:heading level="2" size="lg">{{ __('Registration with IMS') }}</flux:heading>
                    @if ($device->registration_status !== \App\Enums\RegistrationStatus::NotRequired)
                        <flux:badge size="sm" :color="$device->registration_status->color()">{{ $device->registration_status->label() }}</flux:badge>
                    @endif
                </div>

                @if ($this->canResubmit)
                    <flux:button size="sm" variant="primary" icon="arrow-path"
                        x-on:click="$dispatch('confirm-action', {
                            title: {{ \Illuminate\Support\Js::from(__('Resubmit registration?')) }},
                            message: {{ \Illuminate\Support\Js::from(__('A new request is created and the device goes back to Pending. If IMS refused it as invalid, fix the device details first.')) }},
                            confirmLabel: {{ \Illuminate\Support\Js::from(__('Resubmit registration')) }},
                            focusCancel: true,
                            run: () => $wire.resubmitRegistration(),
                        })">{{ __('Resubmit registration') }}</flux:button>
                @endif
            </div>

            @if ($registrationMessage)
                <flux:text>{{ $registrationMessage }}</flux:text>
            @endif

            @if ($latestRequest && in_array($latestRequest->status, [\App\Enums\RegistrationStatus::Rejected, \App\Enums\RegistrationStatus::Failed], true))
                <flux:callout variant="danger" icon="exclamation-triangle"
                    :heading="$latestRequest->status === \App\Enums\RegistrationStatus::Failed ? __('IMS refused this request') : __('IMS rejected this registration')">
                    <flux:callout.text>
                        {{ $latestRequest->status === \App\Enums\RegistrationStatus::Failed ? ($latestRequest->last_error ?: __('No reason was given.')) : ($latestRequest->reason ?: __('No reason was given.')) }}
                        @if ($this->canResubmit)
                            {{ __('Fix the device details if needed, then resubmit.') }}
                        @endif
                    </flux:callout.text>
                </flux:callout>
            @endif

            @if ($this->registrationRequests->isNotEmpty())
                <flux:table class="stack-table">
                    <flux:table.columns>
                        <flux:table.column>{{ __('Requested') }}</flux:table.column>
                        <flux:table.column>{{ __('Status') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('Attempts') }}</flux:table.column>
                        <flux:table.column>{{ __('IMS reference') }}</flux:table.column>
                        <flux:table.column>{{ __('Details') }}</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @foreach ($this->registrationRequests as $request)
                            <flux:table.row :key="$request->id">
                                <flux:table.cell variant="strong" data-label="{{ __('Requested') }}">{{ $request->created_at?->format('M j, Y g:i A') }}</flux:table.cell>
                                <flux:table.cell data-label="{{ __('Status') }}"><flux:badge size="sm" :color="$request->status->color()">{{ $request->status->label() }}</flux:badge></flux:table.cell>
                                <flux:table.cell data-label="{{ __('Attempts') }}" align="end">{{ $request->attempts }}</flux:table.cell>
                                <flux:table.cell data-label="{{ __('IMS reference') }}">{{ $request->external_ref ?: '—' }}</flux:table.cell>
                                <flux:table.cell data-label="{{ __('Details') }}">{{ $request->reason ?: ($request->last_error ?: '—') }}</flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            @endif
        </flux:card>
    @endif

    <flux:card>
        <flux:heading level="2" size="lg" class="mb-4">{{ __('Maintenance history') }}</flux:heading>

        <flux:table :paginate="$this->logs" class="stack-table transition-opacity"
            wire:loading.delay.class="opacity-60" wire:target="gotoPage,nextPage,previousPage,setPage">
            <flux:table.columns>
                <flux:table.column>{{ __('Number') }}</flux:table.column>
                <flux:table.column>{{ __('Kind') }}</flux:table.column>
                <flux:table.column>{{ __('Date') }}</flux:table.column>
                <flux:table.column>{{ __('Checklist') }}</flux:table.column>
                <flux:table.column>{{ __('Status') }}</flux:table.column>
                <flux:table.column>{{ __('Condition after') }}</flux:table.column>
                <flux:table.column>{{ __('Performed by') }}</flux:table.column>
                <flux:table.column>{{ __('Next due') }}</flux:table.column>
                <flux:table.column>{{ __('Remarks') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->logs as $log)
                    <flux:table.row :key="$log->id">
                        <flux:table.cell variant="strong" data-label="{{ __('Number') }}"><flux:link :href="route('maintenance-logs.show', $log)" wire:navigate class="whitespace-nowrap">{{ $log->number }}</flux:link></flux:table.cell>
                        <flux:table.cell data-label="{{ __('Kind') }}"><flux:badge size="sm" :color="$log->kind->color()">{{ $log->kind->label() }}</flux:badge></flux:table.cell>
                        <flux:table.cell data-label="{{ __('Date') }}">{{ $log->performed_at?->format('M j, Y') ?? '—' }}</flux:table.cell>
                        <flux:table.cell data-label="{{ __('Checklist') }}">{{ $log->checklistTemplate?->name ?? '—' }}</flux:table.cell>
                        <flux:table.cell data-label="{{ __('Status') }}"><flux:badge size="sm" :color="$log->status->color()">{{ $log->status->label() }}</flux:badge></flux:table.cell>
                        <flux:table.cell data-label="{{ __('Condition after') }}">
                            @if ($log->condition_after)
                                <flux:badge size="sm" :color="$log->condition_after->color()">{{ $log->condition_after->label() }}</flux:badge>
                            @else
                                —
                            @endif
                        </flux:table.cell>
                        <flux:table.cell data-label="{{ __('Performed by') }}">{{ $log->performer?->name ?? '—' }}</flux:table.cell>
                        <flux:table.cell data-label="{{ __('Next due') }}">{{ $log->next_due_on?->format('M j, Y') ?? '—' }}</flux:table.cell>
                        <flux:table.cell data-label="{{ __('Remarks') }}" class="max-w-xs !whitespace-normal">{{ match ($log->status) { \App\Enums\MaintenanceLogStatus::Pending => $log->pending_reason, \App\Enums\MaintenanceLogStatus::Cancelled => $log->cancelled_reason, default => $log->remarks } ?: '—' }}</flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="9">
                            <div class="flex flex-col items-center justify-center gap-2 py-8 text-center">
                                <flux:icon name="inbox" variant="outline" class="size-8 text-zinc-400" />
                                <flux:heading size="sm">{{ __('No maintenance history') }}</flux:heading>
                                <flux:text size="sm" class="text-zinc-500">{{ __('No maintenance recorded yet.') }}</flux:text>
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </flux:card>
</div>
