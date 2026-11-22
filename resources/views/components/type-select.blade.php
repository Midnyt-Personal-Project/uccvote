{{--
    Dropdown of election types with a "New type…" option that reveals a text box.
    The text box carries the submitted value, so the controller just reads $name.
--}}
@props(['name' => 'type', 'value' => null, 'types' => [], 'id' => null, 'required' => true])
@php
    $id = $id ?? $name.'-'.uniqid();
    $value = strtoupper((string) $value);
    $known = array_key_exists($value, $types);
@endphp
<div data-type-select class="space-y-2">
    <select id="{{ $id }}" class="input-ucc" aria-label="Election type">
        <option value="" @selected($value === '') disabled>Choose a type…</option>
        @foreach ($types as $code => $label)
            <option value="{{ $code }}" @selected($known && $value === $code)>{{ $label }}@if(strcasecmp($label, $code) !== 0) ({{ $code }})@endif</option>
        @endforeach
        <option value="__new" @selected($value !== '' && ! $known)>+ New type…</option>
    </select>
    <input type="text" name="{{ $name }}" value="{{ $value }}" @required($required) maxlength="100"
           class="input-ucc uppercase {{ $value !== '' && ! $known ? '' : 'hidden' }}" placeholder="Type the new election type, e.g. NURSING ASSOCIATION">
</div>
@once
    @push('scripts')
    <script>
        document.querySelectorAll('[data-type-select]').forEach((wrap) => {
            const select = wrap.querySelector('select');
            const input = wrap.querySelector('input');
            select.addEventListener('change', () => {
                const isNew = select.value === '__new';
                input.classList.toggle('hidden', !isNew);
                input.value = isNew ? '' : select.value;
                if (isNew) input.focus();
            });
        });
    </script>
    @endpush
@endonce
