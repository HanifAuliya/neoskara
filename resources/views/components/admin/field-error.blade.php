@props(['for'])

@error($for)
    <p {{ $attributes->class('form-error') }} id="{{ str_replace('.', '-', $for) }}-error">{{ $message }}</p>
@enderror
