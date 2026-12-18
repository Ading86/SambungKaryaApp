@props(['name', 'label', 'options' => [], 'placeholder' => 'Pilih salah satu', 'required' => false, 'selected' => null])
<div>
    <label for="{{ $name }}" class="field-label">{{ $label }}@if($required)<span class="text-accent-700" aria-hidden="true"> *</span>@endif</label>
    <select id="{{ $name }}" name="{{ $name }}" {{ $required ? 'required' : '' }} {{ $attributes->class(['field']) }} @error($name) aria-invalid="true" @enderror>
        <option value="">{{ $placeholder }}</option>
        @foreach($options as $value => $text)
            <option value="{{ $value }}" @selected((string) old($name, $selected) === (string) $value)>{{ $text }}</option>
        @endforeach
    </select>
    @error($name)<p class="field-error">{{ $message }}</p>@enderror
</div>
