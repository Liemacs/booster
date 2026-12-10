<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Admin\Tables\ModelSource;
use App\Dashboard\Concerns\InteractsWithOverlays;
use App\Dashboard\Concerns\InteractsWithToasts;
use App\Dashboard\Tables\Actions\BulkAction;
use App\Dashboard\Tables\Actions\RowAction;
use App\Dashboard\Tables\Column;
use App\Dashboard\Tables\DataTable;
use App\Dashboard\Tables\Filters\SelectFilter;
use App\Dashboard\Tables\Sources\TableSource;
use App\Enums\Permission;
use App\Models\ContactMessage;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;

/**
 * Mesajele din formularul de contact: lista (cele necitite întâi), un mesaj
 * deschis într-un panou lateral (și marcat atunci ca citit), marcare ca
 * citit / necitit și ștergere — câte unul sau mai multe deodată. Cine doar vede
 * citește mesajele fără să le schimbe starea.
 */
class ContactMessages extends DataTable
{
    use InteractsWithOverlays, InteractsWithToasts;

    /** Mesajul deschis în panoul lateral. */
    #[Locked]
    public ?int $openId = null;

    protected string $view = 'admin.messages.index';

    public function mount(): void
    {
        Gate::authorize(Permission::ViewMessages->value);
    }

    public function hydrate(): void
    {
        Gate::authorize(Permission::ViewMessages->value);
    }

    protected function source(): TableSource
    {
        return new ModelSource(
            ContactMessage::query()->select(['id', 'reason', 'name', 'email', 'phone', 'message', 'details', 'locale', 'read_at', 'created_at']),
            static fn (Model $message): array => [
                'id' => $message->getKey(),
                'name' => $message->name,
                'email' => $message->email ?? $message->phone,
                'reason' => $message->reason ?: __('admin.inbox.no_reason'),
                'excerpt' => Str::limit((string) ($message->message ?? implode(' · ', $message->answers())), 90),
                'state' => $message->isRead() ? 'read' : 'unread',
                'created_at' => $message->created_at,
            ],
            // „Starea” nu este o coloană: se deduce din read_at, și pentru filtru, și pentru numărul de pe file.
            ['state' => DB::raw("CASE WHEN read_at IS NULL THEN 'unread' ELSE 'read' END")],
        );
    }

    protected function columns(): array
    {
        return [
            Column::make('name', __('admin.inbox.from'))->user(email: 'email')->primary()->searchable()->sortable(),
            Column::make('email', __('admin.inbox.email'))->searchable()->hidden(),
            Column::make('excerpt', __('admin.inbox.message'))->searchable('message')->visibleFrom('48rem'),
            Column::make('reason', __('admin.inbox.reason'))->visibleFrom('60rem'),
            Column::make('state', __('admin.inbox.state'))->badge(['unread' => 'primary', 'read' => 'neutral'], ['unread' => __('admin.inbox.unread'), 'read' => __('admin.inbox.read')]),
            Column::make('created_at', __('admin.inbox.received'))->date()->sortable(),
        ];
    }

    protected function filters(): array
    {
        return [
            SelectFilter::make('state', __('admin.inbox.state'))->options(['unread' => __('admin.inbox.unread'), 'read' => __('admin.inbox.read')])->tabs(),
        ];
    }

    protected function defaultSort(): string
    {
        return '-created_at';
    }

    protected function label(): string
    {
        return __('admin.inbox.title');
    }

    protected function searchPlaceholder(): ?string
    {
        return __('admin.inbox.search');
    }

    protected function emptyState(): array
    {
        return ['icon' => 'inbox', 'title' => __('admin.inbox.empty'), 'description' => null];
    }

    protected function rowActions(): array
    {
        return [
            RowAction::make('open', __('admin.inbox.open'))->icon('eye')->drawer('message')->default(),
            ...($this->editable() ? $this->changingActions() : []),
        ];
    }

    /** @return list<RowAction> */
    private function changingActions(): array
    {
        return [
            RowAction::make('read', __('admin.inbox.mark_read'))->icon('check')
                ->visible(fn (array $row): bool => $row['state'] === 'unread')
                ->action(fn (array $row): string => $this->mark([$row['id']], true)),
            RowAction::make('unread', __('admin.inbox.mark_unread'))->icon('mail')
                ->visible(fn (array $row): bool => $row['state'] === 'read')
                ->action(fn (array $row): string => $this->mark([$row['id']], false)),
            RowAction::make('delete', __('admin.actions.delete'))->icon('trash')->danger()
                ->confirm(fn (array $row): string => __('admin.inbox.confirm_delete', ['name' => $row['name']]), __('admin.confirm.delete_message'), __('admin.actions.delete'))
                ->action(fn (array $row): string => $this->remove([$row['id']])),
        ];
    }

    protected function bulkActions(): array
    {
        if (! $this->editable()) {
            return [];
        }

        return [
            BulkAction::make('read', __('admin.inbox.mark_read'))->icon('check')->action(fn (array $ids): string => $this->mark($ids, true)),
            BulkAction::make('unread', __('admin.inbox.mark_unread'))->icon('mail')->action(fn (array $ids): string => $this->mark($ids, false)),
            BulkAction::make('delete', __('admin.actions.delete'))->icon('trash')->danger()
                ->confirm(fn (int $count): string => trans_choice('admin.confirm.delete_many', $count, ['count' => $count]), __('admin.confirm.delete_message'), __('admin.actions.delete'))
                ->action(fn (array $ids): string => $this->remove($ids)),
        ];
    }

    /** Panoul se deschide: mesajul (din rând sau din adresă) este marcat ca citit, dacă cititorul poate schimba mesajele. */
    public function load(int|string|null $id): void
    {
        $message = is_numeric($id) ? ContactMessage::query()->find((int) $id) : null;

        if ($message === null) {
            $this->openId = null;
            $this->closeOverlay('message');
            $this->toast()->warning(__('admin.messages.gone'));

            return;
        }

        if ($this->editable()) {
            $message->markAsRead();
        }

        $this->openId = $message->getKey();
    }

    public function deleteOpen(bool $confirmed = false): void
    {
        Gate::authorize(Permission::ManageMessages->value);

        $message = $this->openId !== null ? ContactMessage::query()->find($this->openId) : null;

        if ($message === null) {
            return;
        }

        if (! $confirmed) {
            $this->confirmAction('deleteOpen', [true], title: __('admin.inbox.confirm_delete', ['name' => $message->name]),
                message: __('admin.confirm.delete_message'), confirmLabel: __('admin.actions.delete'));

            return;
        }

        $this->toast()->success($this->remove([$message->getKey()]));
        $this->openId = null;
        $this->closeOverlay('message');
    }

    public function render()
    {
        return parent::render()->with([
            'editable' => $this->editable(),
            'open' => $this->openId ? ContactMessage::query()->find($this->openId) : null,
        ])->title(__('admin.inbox.title'));
    }

    /** Contul poate schimba mesajele, nu doar să le citească? */
    private function editable(): bool
    {
        return Gate::allows(Permission::ManageMessages->value);
    }

    /** @param list<int|string> $ids */
    private function mark(array $ids, bool $read): string
    {
        Gate::authorize(Permission::ManageMessages->value);

        $count = ContactMessage::query()->whereKey($ids)
            ->when($read, fn ($query) => $query->whereNull('read_at'), fn ($query) => $query->whereNotNull('read_at'))
            ->update(['read_at' => $read ? Carbon::now() : null]);

        return trans_choice($read ? 'admin.inbox.marked_read' : 'admin.inbox.marked_unread', $count, ['count' => $count]);
    }

    /** @param list<int|string> $ids */
    private function remove(array $ids): string
    {
        Gate::authorize(Permission::ManageMessages->value);

        $count = ContactMessage::query()->whereKey($ids)->delete();

        return trans_choice('admin.inbox.deleted', $count, ['count' => $count]);
    }

    /** Numele limbii în care a scris vizitatorul. */
    public static function languageName(?string $locale): string
    {
        return $locale ? Locales::name($locale) : '—';
    }
}
