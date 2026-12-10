<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Dashboard\Concerns\InteractsWithToasts;
use App\Enums\Permission;
use App\Site\Audit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Auditul SEO al paginilor publice (App\Site\Audit): butonul îl rulează,
 * lista arată ce a găsit — din oficiu doar paginile cu probleme.
 */
class SeoAudit extends Component
{
    use InteractsWithToasts;

    /** Arată și paginile fără probleme. */
    #[Url(as: 'toate')]
    public bool $all = false;

    public function mount(): void
    {
        Gate::authorize(Permission::ViewSeo->value);
    }

    public function hydrate(): void
    {
        Gate::authorize(Permission::ViewSeo->value);
    }

    public function run(): void
    {
        Gate::authorize(Permission::ManageSeo->value);

        $result = Audit::run();
        $withIssues = count(array_filter($result['rows'], static fn (array $row): bool => $row['issues'] !== []));

        $this->toast()->success(trans_choice('admin.seo.audit.done', $withIssues, ['count' => $withIssues, 'pages' => count($result['rows'])]));
    }

    public function render()
    {
        $audit = Audit::last();
        $rows = $audit['rows'] ?? [];
        $withIssues = array_values(array_filter($rows, static fn (array $row): bool => $row['issues'] !== []));

        return view('admin.seo.audit', [
            'editable' => Gate::allows(Permission::ManageSeo->value),
            'ranAt' => $audit ? Carbon::parse($audit['ran_at']) : null,
            'total' => count($rows),
            'problems' => count($withIssues),
            'rows' => $this->all ? $rows : $withIssues,
            'limits' => ['title' => Audit::TITLE_MAX, 'description' => Audit::DESCRIPTION_MAX, 'words' => Audit::MIN_WORDS],
        ])->title(__('admin.seo.audit.title'));
    }
}
