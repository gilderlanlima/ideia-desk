{{-- $name, $label, $value, $type, $required --}}
<label class="form-label" for="{{ $name }}">{{ $label }}</label>
<input id="{{ $name }}" name="{{ $name }}" type="{{ $type ?? 'text' }}" value="{{ ($type ?? '') === 'password' ? '' : old($name, $value ?? '') }}"
    class="form-control @error($name) is-invalid @enderror" @required($required ?? false) @if (isset($autocomplete)) autocomplete="{{ $autocomplete }}" @endif>
@error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
