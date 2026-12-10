<?php

namespace Tests\Feature;

use App\Dashboard\Tables\Sources\CollectionSource;
use App\Dashboard\Tables\Sources\TableSource;
use App\Dashboard\Tables\TableView;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;
use Tests\Fixtures\PeopleTable;
use Tests\TestCase;

/** Tables work on data in memory: no database is involved. */
class TablesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        PeopleTable::$empty = false;
        PeopleTable::$ran = [];
    }

    private function source(): TableSource
    {
        return CollectionSource::make(PeopleTable::rows());
    }

    /** @return list<string> */
    private function keys(TableSource $source): array
    {
        $keys = $source->keys();
        sort($keys);

        return $keys;
    }

    private function render(string $blade): string
    {
        return preg_replace('/\s+/', ' ', Blade::render($blade));
    }

    public function test_search_ignores_case_and_treats_wildcards_as_text(): void
    {
        $this->assertSame(['1'], $this->keys($this->source()->search('ANA', ['name', 'email'])));
        $this->assertSame(['2'], $this->keys($this->source()->search(' mihai ', ['name'])));
        $this->assertSame(['4'], $this->keys($this->source()->search('100%', ['name'])));
        $this->assertSame(['5'], $this->keys($this->source()->search('_', ['name'])));
        $this->assertCount(5, $this->source()->search('', ['name'])->keys());
    }

    public function test_filters_narrow_the_rows(): void
    {
        $this->assertSame(['2', '3', '5'], $this->keys($this->source()->whereIn('role', ['member'])));
        $this->assertSame(['3', '4'], $this->keys($this->source()->whereDateBetween('joined_at', '2026-03-01', '2026-03-31')));
        $this->assertSame(['5'], $this->keys($this->source()->whereDateBetween('joined_at', '2026-04-01', null)));
        $this->assertSame(['2', '5'], $this->keys($this->source()->whereKeyIn(['2', '5', '99'])));

        $counts = $this->source()->countBy('status');
        ksort($counts);
        $this->assertSame(['active' => 3, 'invited' => 1, 'suspended' => 1], $counts);
    }

    public function test_sorting_is_stable_with_empty_values_last(): void
    {
        $ids = fn (TableSource $source) => $source->paginate(10, 1)->getCollection()->map(fn ($row) => $source->keyOf($row))->all();

        $this->assertSame(['4', '1', '3', '5', '2'], $ids($this->source()->orderBy('score')));
        $this->assertSame(['5', '1', '3', '4', '2'], $ids($this->source()->orderBy('score', 'desc')));

        $page = $this->source()->paginate(2, 2);
        $this->assertSame([5, 3, 2], [$page->total(), $page->lastPage(), $page->currentPage()]);
        $this->assertSame(['3', '4'], $page->getCollection()->map(fn ($row) => (string) data_get($row, 'id'))->all());
    }

    public function test_collections_sort_text_in_the_page_language(): void
    {
        $sorted = fn () => CollectionSource::make([
            ['id' => 1, 'name' => 'Ștefan'], ['id' => 2, 'name' => 'item 10'], ['id' => 3, 'name' => 'Stela'],
            ['id' => 4, 'name' => 'item 2'], ['id' => 5, 'name' => 'ana'],
        ])->orderBy('name')->get()->pluck('name')->all();

        // Ș is a letter of its own in Romanian (after S); in English it sorts with S.
        $this->assertSame(['ana', 'item 2', 'item 10', 'Ștefan', 'Stela'], $sorted());
        app()->setLocale('ro');
        $this->assertSame(['ana', 'item 2', 'item 10', 'Stela', 'Ștefan'], $sorted());
        $this->assertSame(['2'], CollectionSource::make([['id' => 1, 'name' => 'Ana'], ['id' => 2, 'name' => 'Ștefan']])->search('stef', ['name'])->keys());
    }

    public function test_values_from_the_address_bar_are_checked(): void
    {
        Livewire::withQueryParams([
            'sort' => 'email',
            'status' => 'hacker',
            'role' => ['admin', 'root'],
            'per_page' => '7',
            'joined_at' => ['start' => '2026-02-30', 'end' => '2026-03-31'],
        ])->test(PeopleTable::class)
            ->assertSet('sort', '')
            ->assertSet('filters.status', '')
            ->assertSet('filters.role', ['admin'])
            ->assertSet('perPage', 25)
            ->assertSet('filters.joined_at', ['start' => null, 'end' => '2026-03-31'])
            ->assertViewHas('table', fn (TableView $table) => $table->pageKeys() === ['1']);
    }

    public function test_search_filters_sorting_and_tab_counts_work_together(): void
    {
        Livewire::test(PeopleTable::class)
            ->set('filters.role', ['member'])
            ->assertViewHas('table', function (TableView $table) {
                $counts = collect($table->tabs[0]['tabs'])->map(fn ($tab) => $tab['badge'])->all();

                return $counts === ['' => 3, 'active' => 2, 'invited' => 1, 'suspended' => 0]
                    && $table->chips === [['filter' => 'role', 'chip' => 'member', 'text' => 'Role: Member']];
            })
            ->set('filters.status', 'active')
            ->call('sortBy', 'score')
            ->assertSet('sort', 'score')
            ->assertViewHas('table', fn (TableView $table) => $table->pageKeys() === ['5', '2'])
            ->call('sortBy', 'score')
            ->assertSet('sort', '-score')
            ->call('sortBy', 'score')
            ->assertSet('sort', '')
            ->call('sortBy', 'email')
            ->assertSet('sort', '');
    }

    public function test_the_default_sort_column_toggles_between_two_states(): void
    {
        Livewire::test(PeopleTable::class)
            ->assertViewHas('table', fn (TableView $table) => $table->sortColumn === 'name' && $table->sortDirection === 'asc')
            ->call('sortBy', 'name')
            ->assertSet('sort', '-name')
            ->call('sortBy', 'name')
            ->assertSet('sort', '');
    }

    public function test_chips_remove_one_value_and_reset_clears_everything(): void
    {
        Livewire::test(PeopleTable::class)
            ->set('search', 'a')
            ->set('filters.role', ['admin', 'member'])
            ->set('filters.status', 'active')
            ->call('removeFilter', 'role', 'admin')
            ->assertSet('filters.role', ['member'])
            ->assertDispatched('dashboard:table-cleared')
            ->call('resetFilters')
            ->assertSet('search', '')
            ->assertSet('filters', ['status' => '', 'role' => [], 'joined_at' => ['start' => null, 'end' => null]]);
    }

    public function test_bulk_actions_get_only_keys_the_source_has(): void
    {
        Livewire::test(PeopleTable::class)
            ->call('runBulkAction', 'export', ['1', '3', '99'])
            ->assertDispatched('dashboard:table-cleared')
            ->set('filters.role', ['member'])
            ->call('runBulkAction', 'export', [], true)
            ->call('runBulkAction', 'unknown', ['1']);

        $this->assertSame('export', PeopleTable::$ran[0][0]);
        $this->assertEqualsCanonicalizing(['1', '3'], PeopleTable::$ran[0][1]);
        $this->assertEqualsCanonicalizing(['2', '3', '5'], PeopleTable::$ran[1][1]);
        $this->assertCount(2, PeopleTable::$ran);
    }

    public function test_confirmed_bulk_actions_ask_first(): void
    {
        Livewire::test(PeopleTable::class)
            ->call('runBulkAction', 'delete', ['2'])
            ->assertDispatched('dashboard:confirm', fn ($event, $params) => $params['method'] === 'runBulkAction'
                && $params['params'] === ['delete', ['2'], false, true]
                && $params['title'] === 'Delete 1 row?')
            ->call('runBulkAction', 'delete', ['2'], false, true)
            ->assertDispatched('dashboard:announce', message: 'Deleted.');

        $this->assertSame([['delete', ['2']]], PeopleTable::$ran);
    }

    public function test_row_actions_respect_visibility(): void
    {
        Livewire::test(PeopleTable::class)
            ->call('runRowAction', 'suspend', '1')
            ->call('runRowAction', 'suspend', '3')
            ->call('runRowAction', 'edit', '1')
            ->call('runRowAction', 'suspend', '99');

        $this->assertSame([['suspend', ['1']]], PeopleTable::$ran);
    }

    public function test_the_table_renders_state_the_browser_needs(): void
    {
        Livewire::test(PeopleTable::class)
            ->assertSeeHtml('aria-sort="ascending"')
            ->assertSeeHtml('data-title')
            ->assertSeeHtml('data-row-open="data-row-open" data-open-overlay="person" data-overlay-value="1"')
            ->assertSeeHtml('data-columns="{&quot;email&quot;:false,&quot;role&quot;:true')
            ->assertSeeHtml('data-page-keys="[&quot;1&quot;,&quot;3&quot;,&quot;5&quot;,&quot;2&quot;,&quot;4&quot;]"')
            ->assertSeeHtml('data-actions="edit suspend"')
            ->assertSeeHtml('wire:target="runRowAction(&#039;suspend&#039;, &#039;1&#039;)"')
            ->assertSeeHtml('aria-label="Select Ana Popescu"')
            ->assertSeeHtml('data-text-all-selected="All :count results selected"');
    }

    public function test_empty_states_say_why(): void
    {
        Livewire::test(PeopleTable::class)
            ->set('search', 'zzz')
            ->assertSee('No results')
            ->assertSee('Nothing matches “zzz”.')
            ->assertSee('Reset filters');

        PeopleTable::$empty = true;
        Livewire::test(PeopleTable::class)
            ->assertSee('Nothing here yet')
            ->assertDontSee('Reset filters');
    }

    public function test_a_page_past_the_end_shows_the_last_one(): void
    {
        Livewire::withQueryParams(['page' => '9'])->test(PeopleTable::class)
            ->assertViewHas('table', fn (TableView $table) => $table->rows->currentPage() === 1 && count($table->pageKeys()) === 5);
    }

    public function test_static_tables_label_their_cells_for_cards(): void
    {
        $html = $this->render('<x-tables.table label="Invoices" variant="bands"><x-slot:head><x-tables.th title sortable direction="desc" wire:click="sortBy(\'number\')">Number</x-tables.th></x-slot:head><x-tables.row selected><x-tables.cell title>INV-1</x-tables.cell><x-tables.cell label="Amount" align="end">€ 10</x-tables.cell></x-tables.row></x-tables.table>');

        $this->assertStringContainsString('data-variant="bands" data-mobile="cards" class="table-frame"', $html);
        $this->assertStringContainsString('<caption class="sr-only">Invoices</caption>', $html);
        $this->assertStringContainsString('<th scope="col" aria-sort="descending" data-title >', $html);
        $this->assertStringContainsString('wire:click="sortBy(\'number\')"', $html);
        $this->assertStringContainsString('<tr data-selected >', $html);
        $this->assertStringContainsString('<td data-label="Amount" data-align="end" >', $html);

        $user = $this->render('<x-tables.cells.user name="Ana Popescu" email="ana@example.com" current :open="[\'data-open-overlay\' => \'user\']" />');
        $this->assertStringContainsString('type="button" data-open-overlay="user">Ana Popescu</button>', $user);
        $this->assertStringContainsString('(you)', $user);

        $date = $this->render('<x-tables.cells.date value="2026-03-01 14:05" :relative="false" />');
        $this->assertStringContainsString('datetime="2026-03-01T14:05:00', $date);
        $this->assertStringContainsString('x-tooltip="1 March 2026, 14:05"', $date);
        // As the settings say (medium by default), or in a format of its own.
        $this->assertStringContainsString('Mar 1, 2026', $date);
        $this->assertStringContainsString('01/03/2026', $this->render('<x-tables.cells.date value="2026-03-01" :relative="false" format="d/m/Y" />'));
    }
}
