@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null])

@php $id = $attributes->get('id', 'f-'.$name); @endphp

<div>
    <label for="{{ $id }}" class="text-sm font-medium text-slate-300">{{ $label }}</label>
    @if ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $attributes->get('rows', 3) }}"
                  {{ $attributes->except(['id', 'rows'])->class('mt-1 w-full rounded-lg border bg-ink-900 px-3 py-2 focus:border-brand-500 focus:outline-none '.($errors->has($name) ? 'border-rose-500' : 'border-white/10')) }}>{{ old($name, $value) }}</textarea>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
               @unless (in_array($type, ['password', 'file'])) value="{{ old($name, $value) }}" @endunless
               @error($name) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror
               {{ $attributes->except('id')->class('mt-1 w-full rounded-lg border bg-ink-900 px-3 py-2 focus:border-brand-500 focus:outline-none '.($errors->has($name) ? 'border-rose-500' : 'border-white/10')) }}>
    @endif
    @if ($hint)
        <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
    @endif
    @error($name)
        <p id="{{ $id }}-error" class="mt-1 text-sm text-rose-400">{{ $message }}</p>
    @enderror
</div>
