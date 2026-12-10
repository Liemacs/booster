{{--
    Banda cu logo-uri: curge singură și se poate trage (resources/js/site/clients-marquee.js). Fiecare jumătate
    are lista de patru ori, ca să fie mai lată decât ecranul; cititoarele de ecran citesc doar primul rând.
--}}
@if ($clients->isNotEmpty())
    <section class="clients" aria-labelledby="clients-title">
        <p class="eyebrow" id="clients-title">{{ $page->text('clients.eyebrow') }}</p>
        <div class="clients__viewport">
            <ul class="clients__track">
                @foreach (range(0, 7) as $copy)
                    @foreach ($clients as $client)
                        <x-site.client-logo :$client :hidden="$copy > 0" />
                    @endforeach
                @endforeach
            </ul>
        </div>
    </section>
@endif
