@props([
    'id' => null,
    'name',
    'value' => '08:00',
    'minHour' => 0,
    'maxHour' => 23,
    'required' => true,
])

@php
    $selected = substr((string) $value, 0, 5);
    $options = [];
    for ($h = $minHour; $h <= $maxHour; $h++) {
        foreach ([0, 15, 30, 45] as $m) {
            $options[] = sprintf('%02d:%02d', $h, $m);
        }
    }
    if ($maxHour === 23) {
        $options[] = '23:59';
    }
@endphp

<select
    @if ($id) id="{{ $id }}" @endif
    name="{{ $name }}"
    {{ $required ? 'required' : '' }}
    {{ $attributes->merge(['class' => 'w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20']) }}
>
    @foreach ($options as $time)
        <option value="{{ $time }}" {{ $selected === $time ? 'selected' : '' }}>{{ $time }} WIB</option>
    @endforeach
</select>
