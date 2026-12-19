@props(['name', 'label', 'value' => null, 'rows' => 3, 'hint' => null])
<div {{ $attributes->only('class') }}>
    <label for="{{ $name }}" class="label">{{ $label }}</label>
    <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $rows }}" {{ $attributes->except('class') }} class="input @error($name) input-error @enderror">{{ old($name, $value) }}</textarea>
    @if ($hint && ! $errors->has($name))<p class="help">{{ $hint }}</p>@endif
    @error($name)<p class="error-text">{{ $message }}</p>@enderror
</div>