{{-- The paged checklist shared by the edit and read-only pages: a page per section, 10 items at most, then a last page.
     Expects: $groups, $finishName, $itemView, $finishView; optionally $actionsView, $finishKeys (error keys of the
     last page), $fillable (offer "Mark the rest as ..." on each page; edit page only) and $countAnswers (true on the read-only page, where the form holds no answers). --}}
@php
    $checklistPages = [];

    foreach ($groups as $group) {
        $title = $group['section']?->title ?: __('Checklist');
        $chunks = $group['items']->chunk(10);

        foreach ($chunks->values() as $part => $items) {
            $suffix = $chunks->count() > 1 ? ' ('.__(':part of :parts', ['part' => $part + 1, 'parts' => $chunks->count()]).')' : '';
            $checklistPages[] = [
                'name' => $title.$suffix,
                'subtitle' => $group['section']?->subtitle,
                'items' => $items->values(),
            ];
        }
    }

    $checklistPages[] = ['name' => $finishName, 'subtitle' => null, 'items' => null];

    $pageData = [];
    $errorPages = [];

    foreach ($checklistPages as $index => $checklistPage) {
        $ids = $checklistPage['items']?->pluck('id')->values()->all() ?? [];
        $data = ['name' => $checklistPage['name'], 'ids' => $ids, 'total' => count($ids)];

        if ($countAnswers ?? false) {
            $data['answered'] = $checklistPage['items']?->filter(fn ($item): bool => filled($item->response))->count() ?? 0;
        }

        $pageData[] = $data;
        $keys = $checklistPage['items'] === null
            ? ($finishKeys ?? [])
            : collect($ids)->flatMap(fn (int $id): array => ['form.answers.'.$id.'.response', 'form.answers.'.$id.'.remarks'])->all();

        if (collect($keys)->contains(fn (string $key): bool => $errors->has($key))) {
            $errorPages[] = $index;
        }
    }
@endphp

<flux:card x-data="checklistPager(@js($pageData))" data-error-pages="{{ json_encode($errorPages) }}" class="scroll-mt-16 lg:flex lg:min-h-0 lg:flex-col">
    <div class="mb-4 space-y-3 border-b border-zinc-200 pb-4 dark:border-zinc-700">
        @error('form.blocked')
            <flux:callout variant="danger" icon="exclamation-triangle" :heading="$message" />
        @enderror

        {{-- Stopped here so that choosing a page does not mark the form as changed. --}}
        <div x-on:input.stop x-on:change.stop>
            <flux:select class="max-lg:!h-11" :aria-label="__('Checklist page')" x-effect="$el.value = page" x-on:change="go($event.target.value, false)">
                @foreach ($checklistPages as $index => $checklistPage)
                    <flux:select.option value="{{ $index }}" x-text="label({{ $index }})">{{ $checklistPage['name'] }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
    </div>

    {{-- The query container sits here, not on the card: in some browsers a container also traps position: fixed,
         which would pin the bar below to the bottom of the card instead of the screen. --}}
    <div data-pager-scroll class="@container lg:min-h-0 lg:flex-1 lg:overflow-y-auto lg:px-1">
        @foreach ($checklistPages as $index => $checklistPage)
            <section data-page="{{ $index }}" x-show="page === {{ $index }}" @if ($index > 0) x-cloak @endif
                wire:key="page-{{ $index }}" aria-labelledby="page-heading-{{ $index }}">
                <flux:heading id="page-heading-{{ $index }}" level="2" size="lg" tabindex="-1" data-page-heading class="outline-none">{{ $checklistPage['name'] }}</flux:heading>
                @if ($checklistPage['subtitle'])
                    <flux:text class="font-medium">{{ $checklistPage['subtitle'] }}</flux:text>
                @endif

                @if ($checklistPage['items'] === null)
                    <div class="mt-4 space-y-6">@include($finishView)</div>
                @else
                    <div class="mt-3 divide-y divide-zinc-200 dark:divide-zinc-700">
                        @foreach ($checklistPage['items'] as $item)
                            @include($itemView, ['item' => $item])
                        @endforeach
                    </div>

                    @if ($fillable ?? false)
                        @php
                            // The answers a fill would give on this page; number and text items are typed, so they have none.
                            $fill = $checklistPage['items']->mapWithKeys(fn ($item): array => [$item->id => \App\Enums\ChecklistAnswer::good($item->response_type)])->filter();
                            $goodLabels = $fill->map(fn ($good): string => __($good->label()))->unique();
                        @endphp
                        @if ($fill->isNotEmpty())
                            <div class="mt-3 flex justify-end" x-cloak
                                x-show="{{ \Illuminate\Support\Js::from($fill->keys()->all()) }}.some((id) => ($wire.form.answers[id]?.response ?? '') === '')">
                                <flux:button type="button" size="sm" icon="check" class="w-full max-lg:!h-11 sm:w-auto" data-edits
                                    x-on:click="$wire.fillRest(pages[{{ $index }}].ids)" wire:loading.attr="disabled" wire:target="fillRest">
                                    {{ __('Mark the rest as :answer', ['answer' => $goodLabels->count() === 1 ? $goodLabels->first() : __('OK')]) }}
                                </flux:button>
                            </div>
                        @endif
                    @endif
                @endif
            </section>
        @endforeach
    </div>

    {{-- Pinned to the bottom of the screen below lg, and the foot of the panel from lg up. --}}
    <div data-checklist-bar class="fixed inset-x-0 bottom-0 z-20 flex flex-col gap-2 border-t border-zinc-200 bg-white p-3 lg:static lg:mt-4 lg:flex-row lg:flex-wrap lg:items-center lg:justify-between lg:border-t lg:bg-transparent lg:p-0 lg:pt-4 dark:border-zinc-700 dark:bg-zinc-800 lg:dark:bg-transparent">
        <div class="flex items-center justify-between gap-2 sm:gap-3">
            <flux:button type="button" icon="chevron-left" class="max-lg:!h-11" x-on:click="go(page - 1)" x-bind:disabled="page === 0">{{ __('Previous') }}</flux:button>
            <flux:text size="sm" class="whitespace-nowrap tabular-nums" role="status">
                {{ __('Page') }} <span x-text="page + 1">1</span> {{ __('of') }} {{ count($checklistPages) }}
            </flux:text>
            <flux:button type="button" icon:trailing="chevron-right" class="max-lg:!h-11" x-on:click="go(page + 1)" x-bind:disabled="isLast">{{ __('Next') }}</flux:button>
        </div>

        @isset($actionsView)
            @include($actionsView)
        @endisset
    </div>
</flux:card>
