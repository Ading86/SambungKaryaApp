@props(['name', 'label', 'type' => 'text', 'hint' => null, 'required' => false, 'id' => null])
@php $fid = $id ?? $name; @endphp
<div @if($type === 'password') x-data="{ visible: false }" @endif>
    <label for="{{ $fid }}" class="field-label">{{ $label }}@if($required)<span class="text-accent-700" aria-hidden="true"> *</span>@endif</label>
    <div @if($type === 'password') class="relative" @endif>
        <input id="{{ $fid }}" name="{{ $name }}" type="{{ $type }}" @if($type === 'password') x-bind:type="visible ? 'text' : 'password'" @endif {{ $required ? 'required' : '' }}
               {{ $attributes->merge(['class' => 'field'.($type === 'password' ? ' pr-24' : ''), 'value' => $type === 'password' ? null : old($name)]) }}
               @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
        @if($type === 'password')
            <button type="button" x-cloak @click="visible = !visible" :aria-pressed="visible"
                    class="absolute right-1 top-1/2 inline-flex min-h-11 -translate-y-1/2 items-center rounded-control px-2.5 text-xs font-bold text-forest-700 transition-colors hover:bg-mint-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-accent-500"
                    x-text="visible ? 'Sembunyikan' : 'Tampilkan'"></button>
        @endif
    </div>
    @if($hint)<p class="field-hint">{{ $hint }}</p>@endif
    @error($name)<p id="{{ $name }}-error" class="field-error">{{ $message }}</p>@enderror
</div>
