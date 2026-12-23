{{-- Name, property number and type. Expects $device and optionally $withType. --}}
@php $typeName = ($withType ?? false) ? $device->resolvedEquipmentType()?->name : null; @endphp
<div class="break-words">{{ $device->description ?: $device->brandAndModel() ?: '—' }}</div>
<div class="text-xs font-normal text-zinc-500 dark:text-zinc-400">{{ $device->property_number ?: __('No property number') }}@if ($typeName) · {{ $typeName }}@endif</div>
