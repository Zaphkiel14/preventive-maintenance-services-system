{{-- Decorative: every place that shows it also states the figures in text. --}}
<div class="flex h-2 w-full gap-px overflow-hidden rounded-full bg-zinc-100 dark:bg-white/10" aria-hidden="true">
    @foreach ($statuses as $field => $status)
        @if ($row[$field] > 0 && $row['total'] > 0)
            <div class="{{ $status['fill'] }}" style="width: {{ round($row[$field] / $row['total'] * 100, 3) }}%"></div>
        @endif
    @endforeach
</div>
