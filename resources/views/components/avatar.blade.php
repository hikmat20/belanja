@props(['name'])
<div {{ $attributes->class(['w-11 h-11 shrink-0 rounded-2xl grid place-items-center font-bold', $name === 'Suami' ? 'bg-amber-50 text-amber-600 dark:bg-amber-400/15' : 'bg-rose-50 text-rose-500 dark:bg-rose-400/15']) }}>{{ mb_substr($name, 0, 1) }}</div>
