@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'w-full rounded-xl border-stone-300 bg-white text-sm text-stone-800 shadow-sm placeholder:text-stone-400 focus:border-teal-500 focus:ring-teal-500 disabled:bg-stone-100 disabled:text-stone-400']) }}>
