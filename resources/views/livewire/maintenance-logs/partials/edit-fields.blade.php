@if ($typedFields->isNotEmpty())
    <div class="space-y-4 border-t border-zinc-200 pt-4 dark:border-zinc-700">
        @foreach ($typedFields as $field)
            <div wire:key="field-{{ $field->id }}" @if ($errors->has('form.fields.'.$field->id)) data-invalid @endif>
                <flux:input wire:model="form.fields.{{ $field->id }}" :label="$field->label" maxlength="500" />
            </div>
        @endforeach
    </div>
@endif
