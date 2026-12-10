<?php

namespace App\Dashboard\Search;

/**
 * A source of search results for the command palette (people, invoices,
 * projects…). List the classes in config('dashboard.command_palette.search');
 * each gets its own group in the palette, titled by label().
 *
 *   final class InvoiceSearch implements SearchProvider
 *   {
 *       public function label(): string { return __('Invoices'); }
 *
 *       public function search(string $query, int $limit): iterable
 *       {
 *           return Invoice::where('number', 'like', "%$query%")->limit($limit)->get()
 *               ->map(fn ($i) => new SearchResult("invoice-$i->id", $i->number, route('invoices.show', $i), $i->client, 'file-text'));
 *       }
 *   }
 *
 * Results are checked by nothing else: return only what the signed-in
 * person may see.
 */
interface SearchProvider
{
    public function label(): string;

    /** @return iterable<SearchResult> */
    public function search(string $query, int $limit): iterable;
}
