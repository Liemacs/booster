<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Admin\Tables\ModelSource;
use App\Dashboard\Tables\Column;
use App\Dashboard\Tables\DataTable;
use App\Dashboard\Tables\Filters\SelectFilter;
use App\Dashboard\Tables\Sources\TableSource;
use App\Enums\Permission;
use App\Models\BotVisit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Vizitele crawlerelor (motoare AI și de căutare) pe paginile publice: ce
 * roboți vin și ce pagini citesc. Sus, un rezumat pe robot pentru ultimele
 * 30 de zile; dedesubt, vizitele una câte una, cu căutare și filtru.
 */
class BotVisits extends DataTable
{
    protected string $view = 'admin.seo.bot-visits';

    public function mount(): void
    {
        Gate::authorize(Permission::ViewSeo->value);
    }

    public function hydrate(): void
    {
        Gate::authorize(Permission::ViewSeo->value);
    }

    protected function source(): TableSource
    {
        return new ModelSource(
            BotVisit::query()->select(['id', 'bot', 'path', 'status', 'visited_at']),
            static fn (BotVisit $visit): array => [
                'id' => $visit->id,
                'bot' => $visit->bot,
                'path' => $visit->path,
                'status' => (string) $visit->status,
                'visited_at' => $visit->visited_at,
            ],
        );
    }

    protected function columns(): array
    {
        return [
            Column::make('bot', __('admin.seo.bots.bot'))->primary()->searchable()->sortable(),
            Column::make('path', __('admin.seo.bots.path'))->searchable()->sortable(),
            Column::make('status', __('admin.seo.bots.status'))->sortable()->visibleFrom('48rem'),
            Column::make('visited_at', __('admin.seo.bots.visited_at'))->date()->sortable(),
        ];
    }

    protected function filters(): array
    {
        $bots = BotVisit::query()->distinct()->orderBy('bot')->pluck('bot', 'bot')->all();

        return $bots === [] ? [] : [SelectFilter::make('bot', __('admin.seo.bots.bot'))->options($bots)];
    }

    protected function defaultSort(): string
    {
        return '-visited_at';
    }

    protected function label(): string
    {
        return __('admin.seo.bots.title');
    }

    protected function searchPlaceholder(): ?string
    {
        return __('admin.seo.bots.search');
    }

    protected function emptyState(): array
    {
        return ['icon' => 'search', 'title' => __('admin.seo.bots.empty'), 'description' => __('admin.seo.bots.empty_description')];
    }

    public function render()
    {
        $since = Carbon::now()->subDays(30);

        return parent::render()->with([
            // Pe robot, în ultimele 30 de zile: câte vizite, câte pagini diferite, ultima vizită.
            'summary' => BotVisit::query()
                ->where('visited_at', '>=', $since)
                ->groupBy('bot')
                ->orderByDesc(DB::raw('COUNT(*)'))
                ->get(['bot', DB::raw('COUNT(*) as visits'), DB::raw('COUNT(DISTINCT path) as pages'), DB::raw('MAX(visited_at) as last_visit')]),
            // Paginile cele mai citite de roboți în aceeași perioadă.
            'pages' => BotVisit::query()
                ->where('visited_at', '>=', $since)
                ->where('status', 200)
                ->groupBy('path')
                ->orderByDesc(DB::raw('COUNT(*)'))
                ->limit(10)
                ->get(['path', DB::raw('COUNT(*) as visits'), DB::raw('COUNT(DISTINCT bot) as bots')]),
            'days' => (int) config('seo.bot_log_days'),
        ])->title(__('admin.seo.bots.title'));
    }
}
