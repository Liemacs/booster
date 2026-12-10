{{--
    Section — a small titled card that groups related fields or details,
    e.g. the parts of a form or the body of a drawer ("Account", "Roles").

    <x-ui.section title="Account" description="Used for sign-in and notifications.">
        …fields…
    </x-ui.section>

    Same props and slots as <x-ui.card>, compact by default; `muted` gives
    it a quiet background. Its title is an h3: sections live inside a page
    or a drawer that already has a heading.

    The title and the description go to the card as props: left in the
    forwarded attribute bag, they came out escaped twice ("&amp;quot;").
--}}
@props(['muted' => false, 'level' => 3, 'title' => null, 'description' => null])

<x-ui.card size="sm" :$level :$title :$description :variant="$muted ? 'muted' : 'default'" :attributes="$attributes">
    @isset($actions)
        <x-slot:actions>{{ $actions }}</x-slot:actions>
    @endisset

    {{ $slot }}

    @isset($footer)
        <x-slot:footer>{{ $footer }}</x-slot:footer>
    @endisset
</x-ui.card>
