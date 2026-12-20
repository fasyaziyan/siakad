@props(['label' => null, 'name', 'value' => null, 'bantuan' => null, 'penuh' => false])
<x-field :label="$label" :name="$name" :bantuan="$bantuan" :class="$penuh ? 'md:col-span-2' : ''">
    <textarea name="{{ $name }}" {{ $attributes->class(['textarea w-full', 'textarea-error' => $errors->has($name)]) }}>{{ $value }}</textarea>
</x-field>
