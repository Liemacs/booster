<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Admin\Resources\Registry;
use App\Dashboard\Concerns\InteractsWithToasts;
use App\Dashboard\Tables\Actions\BulkAction;
use App\Dashboard\Tables\Actions\RowAction;
use App\Dashboard\Tables\DataTable;
use App\Dashboard\Tables\Sources\TableSource;
use App\Site\SiteUrl;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;

/**
 * Lista unui tip de conținut (vinuri, colecții, distincții, articole…):
 * căutare, filtre, ordonare și paginare în baza de date, acțiuni pe rând și
 * pe rândurile selectate. Ce coloane și filtre are spune resursa
 * (App\Admin\Resources); componenta este aceeași pentru toate.
 *
 * Dreptul este verificat la fiecare cerere (și la cele Livewire), nu doar
 * la deschiderea paginii. Cine doar vede nu are nicio acțiune care schimbă ceva.
 */
class ResourceTable extends DataTable
{
    use InteractsWithToasts;

    #[Locked]
    public string $resource = '';

    protected string $view = 'admin.resources.index';

    public function mount(string $resource): void
    {
        $this->resource = Registry::get($resource)::key();
        Gate::authorize($this->definition()::viewPermission()->value);
    }

    /** La fiecare cerere Livewire de după prima. */
    public function hydrate(): void
    {
        Gate::authorize($this->definition()::viewPermission()->value);
    }

    protected function source(): TableSource
    {
        return $this->definition()::source();
    }

    protected function columns(): array
    {
        return $this->definition()::columns();
    }

    protected function filters(): array
    {
        return $this->definition()::filters();
    }

    protected function defaultSort(): string
    {
        return $this->definition()::defaultSort();
    }

    protected function label(): string
    {
        return $this->definition()::label('plural');
    }

    protected function searchPlaceholder(): ?string
    {
        return $this->definition()::label('search');
    }

    protected function emptyState(): array
    {
        return ['icon' => $this->definition()::icon(), 'title' => $this->definition()::label('empty'), 'description' => null];
    }

    protected function rowActions(): array
    {
        $resource = $this->definition();
        $editable = $resource::editable();

        return [
            RowAction::make('edit', __($editable ? 'admin.actions.edit' : 'admin.actions.open'))->icon($editable ? 'pencil' : 'eye')->default()
                ->href(fn (array $row): string => route('resources.edit', ['resource' => $resource::key(), 'record' => $row['id']])),
            RowAction::make('view', __('admin.actions.view_on_site'))->icon('external-link')
                ->visible(fn (array $row): bool => filled($row['public_path'] ?? null))
                ->href(fn (array $row): string => SiteUrl::path($row['public_path'])),
            ...($editable ? [
                RowAction::make('delete', __('admin.actions.delete'))->icon('trash')->danger()
                    ->confirm(
                        fn (array $row): string => __('admin.confirm.delete_title', ['name' => $this->titleOf($row)]),
                        __('admin.confirm.delete_message'),
                        __('admin.actions.delete'),
                    )
                    ->action(fn (array $row): string => $this->remove([$row['id']])),
            ] : []),
        ];
    }

    protected function bulkActions(): array
    {
        if (! $this->definition()::editable()) {
            return [];
        }

        $publishable = in_array('is_published', (new ($this->definition()::model()))->getFillable(), true);

        return [
            ...($publishable ? [
                BulkAction::make('publish', __('admin.actions.publish'))->icon('check-circle')->action(fn (array $ids): string => $this->setPublished($ids, true)),
                BulkAction::make('unpublish', __('admin.actions.unpublish'))->icon('eye-off')->action(fn (array $ids): string => $this->setPublished($ids, false)),
            ] : []),
            BulkAction::make('delete', __('admin.actions.delete'))->icon('trash')->danger()
                ->confirm(fn (int $count): string => trans_choice('admin.confirm.delete_many', $count, ['count' => $count]), __('admin.confirm.delete_message'), __('admin.actions.delete'))
                ->action(fn (array $ids): string => $this->remove($ids)),
        ];
    }

    public function render()
    {
        $resource = $this->definition();

        return parent::render()->with(['definition' => $resource, 'creatable' => $resource::creatable() && $resource::editable()])->title($resource::label('plural'));
    }

    /** @return class-string<\App\Admin\Resources\Resource> */
    private function definition(): string
    {
        return Registry::get($this->resource);
    }

    /** @param array<string, mixed> $row */
    private function titleOf(array $row): string
    {
        $record = $this->definition()::model()::query()->find($row['id']);

        return $record ? $this->definition()::title($record) : '';
    }

    /**
     * Șterge ce se poate șterge și spune de ce a rămas restul.
     *
     * @param  list<int|string>  $ids
     */
    private function remove(array $ids): string
    {
        $resource = $this->definition();
        Gate::authorize($resource::permission()->value);

        $deleted = 0;
        $blocked = [];

        $resource::model()::query()->whereKey($ids)->get()->each(function (Model $record) use ($resource, &$deleted, &$blocked): void {
            $reason = $resource::deletionBlocker($record);

            if ($reason !== null) {
                $blocked[] = $resource::title($record).': '.$reason;

                return;
            }

            $resource::delete($record);
            $deleted++;
        });

        if ($blocked !== []) {
            $this->toast()->warning(__('admin.messages.not_deleted'), implode(' · ', array_slice($blocked, 0, 3)));
        }

        return trans_choice('admin.messages.deleted', $deleted, ['count' => $deleted]);
    }

    /** @param list<int|string> $ids */
    private function setPublished(array $ids, bool $published): string
    {
        Gate::authorize($this->definition()::permission()->value);

        $count = 0;

        // Prin model, nu printr-un update în masă: așa se învechește cache-ul și se creează redirecturile.
        $this->definition()::model()::query()->whereKey($ids)->where('is_published', ! $published)->get()
            ->each(function (Model $record) use ($published, &$count): void {
                $record->update(['is_published' => $published]);
                $count++;
            });

        return trans_choice($published ? 'admin.messages.published' : 'admin.messages.unpublished', $count, ['count' => $count]);
    }
}
