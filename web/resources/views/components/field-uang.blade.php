@props([
    'id',
    'name',
    'label',
    'value' => null,
    'placeholder' => '0',
    'required' => false,
    'useOld' => true,
    'class' => '',
])

@php
    $nilaiAwal = $useOld ? old($name, $value) : $value;
    $punyaNilaiAwal = ! is_null($nilaiAwal) && $nilaiAwal !== '';
    $nilaiMentah = is_numeric($nilaiAwal) ? (int) $nilaiAwal : (int) preg_replace('/\D/', '', (string) $nilaiAwal);
    $nilaiTampil = $nilaiMentah > 0 ? number_format($nilaiMentah, 0, ',', '.') : '';
@endphp

<label for="{{ $id }}" class="label-admin {{ $class }}" data-uang-field data-uang-has-value="{{ $punyaNilaiAwal ? '1' : '0' }}">
    {{ $label }}
    <div class="relative mt-1">
        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-xs font-semibold text-zinc-500">Rp</span>
        <input
            id="{{ $id }}"
            type="text"
            inputmode="numeric"
            value="{{ $nilaiTampil }}"
            placeholder="{{ $placeholder }}"
            class="input-admin pl-10"
            data-uang-display
            @required($required)
        >
        <input type="hidden" name="{{ $name }}" value="{{ $nilaiMentah }}" data-uang-value>
    </div>
</label>
