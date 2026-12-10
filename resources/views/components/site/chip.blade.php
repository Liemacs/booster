{{-- O opțiune de ales (buton radio sau bifă), în stilul planificatorului. --}}
@props(['name', 'value', 'label' => null, 'type' => 'radio', 'checked' => false])
<label class="chip"><input type="{{ $type }}" name="{{ $name }}" value="{{ $value }}" @checked($checked)><span>{{ $label ?? $value }}</span></label>
