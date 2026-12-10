<?php

namespace App\Dashboard\Concerns;

/**
 * For Livewire components: ask for confirmation in the app's dialog, then
 * run one of the component's actions.
 *
 *   $this->confirmAction('delete', [$user->id],
 *       title: 'Delete Ana Popescu?',
 *       message: 'Her projects move to you. This cannot be undone.',
 *       confirmLabel: 'Delete user',
 *   );
 *
 *   $this->confirmAction('rotateKeys', password: true);   // rotateKeys(string $password)
 *
 * The dialog stays open, busy, until the action's request is over. When the
 * action refuses (e.g. wrong password), call failConfirmation($message): the
 * dialog stays open with the message and the user can try again.
 *
 * Confirmation is a courtesy, not a guard — the action is a public method
 * anyone can call; it must still check permissions and inputs itself.
 */
trait ConfirmsActions
{
    /**
     * @param  array<int, mixed>  $params  arguments for the action; with `password` the password comes last
     */
    protected function confirmAction(
        string $method,
        array $params = [],
        ?string $title = null,
        ?string $message = null,
        ?string $confirmLabel = null,
        ?string $cancelLabel = null,
        string $tone = 'danger',
        bool $password = false,
        bool $wait = true,
    ): void {
        $this->dispatch(
            'dashboard:confirm',
            componentId: $this->getId(), // not "component": Livewire reserves it (and ref, el, self, to) for routing
            method: $method,
            params: array_values($params),
            title: $title,
            message: $message,
            confirmLabel: $confirmLabel,
            cancelLabel: $cancelLabel,
            tone: $tone,
            password: $password,
            wait: $wait,
        );
    }

    protected function failConfirmation(string $message): void
    {
        $this->dispatch('dashboard:confirm-failed', message: $message);
    }
}
