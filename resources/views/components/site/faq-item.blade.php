{{-- O întrebare frecventă; răspunsul se deschide la clic, fără JavaScript. --}}
@props(['faq', 'open' => false])

<details class="faq__item" @if ($open) open @endif>
    <summary>{{ $faq->tr('question') }}</summary>
    <p>{{ $faq->tr('answer') }}</p>
</details>
