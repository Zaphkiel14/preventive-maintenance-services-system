<div>
    <flux:modal name="visit-edit" class="w-[640px] max-w-[95vw]">
        <form wire:submit="save" x-data="unsavedGuard('visit-edit')" class="space-y-6">
            @php
                $editing = $form->visitId !== null;
                $fixedOffice = $form->hasFinishedDevices();
                $devices = $this->availableDevices;
                $lateCount = $this->lateCount;
                $visitDay = (string) $form->visit_on;
            @endphp

            <div class="pe-8">
                <flux:heading size="lg" level="2">{{ $editing ? __('Change visit') : __('Plan a visit') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Planning a visit does not change any due date.') }}</flux:text>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-date-picker wire:model.live="form.visit_on" :label="__('Visit date')"
                    :min="today()->toDateString()" :max="today()->addMonthsNoOverflow(12)->endOfMonth()->toDateString()" />

                @if ($this->technicians !== [])
                    <flux:select wire:model="form.assigned_to" :label="__('Technician')">
                        @foreach ($this->technicians as $id => $technician)
                            <flux:select.option :value="$id">{{ $technician }}</flux:select.option>
                        @endforeach
                    </flux:select>
                @endif

                <div class="sm:col-span-2">
                    <flux:field>
                        <flux:label>{{ __('Office') }}</flux:label>
                        @if ($fixedOffice)
                            <flux:description>{{ __('Some equipment is already serviced, so the office stays.') }}</flux:description>
                        @endif
                        <flux:select wire:model.live="form.location" :disabled="$fixedOffice">
                            <flux:select.option value="">{{ __('Choose an office') }}</flux:select.option>
                            @foreach ($this->locations as $value => $label)
                                <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:error name="form.location" />
                    </flux:field>
                </div>
            </div>

            {{-- Equipment --}}
            <fieldset class="space-y-2" wire:loading.class="opacity-60" wire:target="form.location,form.visit_on">
                <legend class="text-sm font-medium text-zinc-800 dark:text-white">{{ __('Equipment') }}</legend>

                @if ($form->location === '')
                    <flux:text size="sm">{{ __('Choose an office to list its equipment.') }}</flux:text>
                @elseif ($devices->isEmpty())
                    <flux:text size="sm">{{ __('No equipment in this office can be added for this day.') }}</flux:text>
                @else
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <flux:text size="sm" role="status">
                            <span x-text="$wire.form.device_ids.length">{{ count($form->device_ids) }}</span>
                            {{ __('of :total selected', ['total' => number_format($devices->count())]) }}
                        </flux:text>
                        <div class="flex gap-2">
                            <flux:button type="button" size="sm" variant="ghost" class="max-md:!h-11" data-edits
                                x-on:click="$wire.set('form.device_ids', {{ \Illuminate\Support\Js::from($devices->modelKeys()) }})">{{ __('Select all') }}</flux:button>
                            <flux:button type="button" size="sm" variant="ghost" class="max-md:!h-11" data-edits
                                x-on:click="$wire.set('form.device_ids', [])">{{ __('Select none') }}</flux:button>
                        </div>
                    </div>

                    <div class="max-h-72 overflow-y-auto rounded-lg border border-zinc-200 px-3 dark:border-white/10">
                        <flux:checkbox.group wire:model.live.debounce.300ms="form.device_ids" wire:key="devices-{{ $form->visitId }}-{{ $form->location }}" :aria-label="__('Equipment')">
                            @foreach ($devices as $device)
                                @php
                                    $name = $device->description ?: trim($device->brand.' '.$device->model);
                                    $due = $device->next_maintenance_due_on;
                                    $details = array_filter([
                                        $device->property_number ?: __('No property number'),
                                        $due ? __('Due :date', ['date' => $due->format('M j, Y')]) : __('No due date'),
                                        $due && $due->toDateString() < $visitDay ? __('after due date') : null,
                                    ]);
                                @endphp
                                <div class="py-2" wire:key="pick-{{ $device->id }}">
                                    <flux:checkbox :value="$device->id" :label="$name" :description="implode(' · ', $details)" />
                                </div>
                            @endforeach
                        </flux:checkbox.group>
                    </div>
                @endif

                <flux:error name="form.device_ids" />
            </fieldset>

            <div role="status">
                @if ($lateCount > 0)
                    <flux:callout variant="warning" icon="exclamation-triangle"
                        :heading="trans_choice(':count device will be serviced after its due date.|:count devices will be serviced after their due date.', $lateCount, ['count' => number_format($lateCount)])" />
                @endif
            </div>

            <flux:textarea wire:model="form.note" :label="__('Note')" rows="3" maxlength="1000" />

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <flux:button type="button" x-on:click="tryClose()">{{ __('Cancel') }}</flux:button>
                <flux:button type="submit" variant="primary">{{ __('Save visit') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
