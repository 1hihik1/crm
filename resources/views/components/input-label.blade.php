@props(['value'])

<label {{ $attributes->merge(['class' => 'mb-1 block text-[13px] font-semibold text-stone-700']) }}>
    {{ $value ?? $slot }}
</label>
