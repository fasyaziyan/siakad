@props(['label' => null, 'name', 'type' => 'text', 'value' => null, 'bantuan' => null, 'penuh' => false])
{{--
    Satu isian teks lengkap dengan label dan error.
    <x-input label="NIP" name="nip" :value="old('nip')" />
--}}
<x-field :label="$label" :name="$name" :bantuan="$bantuan" :class="$penuh ? 'md:col-span-2' : ''">
    @if ($type === 'file')
    <input type="file" name="{{ $name }}" {{ $attributes->class(['file-input w-full', 'file-input-error' => $errors->has($name)]) }}>
    @else
    <input type="{{ $type }}" name="{{ $name }}" value="{{ $value }}" autocomplete="off"
        {{ $attributes->class(['input w-full', 'input-error' => $errors->has($name)]) }}>
    @endif
</x-field>
