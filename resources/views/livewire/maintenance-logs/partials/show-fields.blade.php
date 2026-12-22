@if ($typedFields->isNotEmpty())
    <dl class="grid grid-cols-2 gap-3 border-t border-zinc-200 pt-4 dark:border-zinc-700">
        @foreach ($typedFields as $field)
            <div class="min-w-0">
                <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ $field->label }}</dt>
                <dd class="mt-0.5 break-words text-zinc-800 dark:text-white">{{ filled($field->value) ? $field->value : '—' }}</dd>
            </div>
        @endforeach
    </dl>
@endif
