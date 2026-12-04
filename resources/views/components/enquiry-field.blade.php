@props([
    'name', 'id', 'label', 'kind' => 'text', 'required' => false,
    'options' => [], 'value' => null, 'autocomplete' => null,
    'maxlength' => null, 'minlength' => null, 'min' => null,
])
@php $invalid = $errors->has($name); @endphp
<div class="enquiry-form__field">
    <label for="{{ $id }}">{{ $label }} <span class="enquiry-form__optional">{{ $required ? '(required)' : '(optional)' }}</span></label>
    @if ($kind === 'select')
        <select id="{{ $id }}" name="{{ $name }}" @required($required) aria-invalid="{{ $invalid ? 'true' : 'false' }}" @if ($invalid) aria-describedby="{{ $id }}-error" @endif>
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    @elseif ($kind === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="5" @required($required) @if ($minlength) minlength="{{ $minlength }}" @endif @if ($maxlength) maxlength="{{ $maxlength }}" @endif aria-invalid="{{ $invalid ? 'true' : 'false' }}" @if ($invalid) aria-describedby="{{ $id }}-error" @endif>{{ $value }}</textarea>
    @else
        <input id="{{ $id }}" type="{{ $kind }}" name="{{ $name }}" value="{{ $value }}" @required($required) @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif @if ($maxlength) maxlength="{{ $maxlength }}" @endif @if ($min) min="{{ $min }}" @endif aria-invalid="{{ $invalid ? 'true' : 'false' }}" @if ($invalid) aria-describedby="{{ $id }}-error" @endif>
    @endif
    @error($name) <p id="{{ $id }}-error" class="enquiry-form__error">{{ $message }}</p> @enderror
</div>
