@props(['name'])

@error($name)
    <p class="error" data-test="error-{{ $name }}">{{ $message }}</p>
@enderror
