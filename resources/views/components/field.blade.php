@props(['label' => null, 'name' => null, 'bantuan' => null])
{{--
    Label, isian (slot) dan pesan error validasi untuk satu kolom form.
    <x-field label="Nama" name="nama"><input class="input w-full" name="nama"></x-field>
    Kelas error isian dipasang dengan @error di isiannya sendiri.
--}}
<fieldset {{ $attributes->class(['fieldset py-1']) }}>
    @if ($label)
    <legend class="fieldset-legend pb-1 text-sm font-medium">{{ $label }}</legend>
    @endif
    {{ $slot }}
    @if ($name)
    @error($name)
    <p class="text-sm text-error">{{ $message }}</p>
    @enderror
    @endif
    @if ($bantuan)
    <p class="label whitespace-normal">{{ $bantuan }}</p>
    @endif
</fieldset>
