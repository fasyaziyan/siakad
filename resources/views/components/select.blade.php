@props(['label' => null, 'name', 'bantuan' => null, 'penuh' => false])
{{--
    Pilihan dengan label dan error. Isi <option> ditulis di slot.
--}}
<x-field :label="$label" :name="$name" :bantuan="$bantuan" :class="$penuh ? 'md:col-span-2' : ''">
    <select name="{{ $name }}" {{ $attributes->class(['select w-full', 'select-error' => $errors->has($name)]) }}>
        {{ $slot }}
    </select>
</x-field>
