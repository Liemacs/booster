{{--
    A labelled group of checkboxes bound to one array (a <fieldset> with a
    <legend>; the group's hint and validation error are announced with it).

    <x-forms.checkbox-group label="Roles" wire:model="form.roles" variant="card" :options="[
        'admin' => ['label' => 'Administrator', 'description' => 'Everything, including users and settings.',
                    'disabled' => true, 'reason' => 'You cannot change your own roles.'],
        'editor' => ['label' => 'Editor', 'description' => 'Creates and edits content.'],
        'viewer' => 'Viewer',
    ]" />

    Props: label, hint, error, required, options (value => label | [label,
    description, disabled, reason]), variant (default | card), columns (1–3).
    The wire:model is forwarded to every checkbox; the slot adds more by hand.
--}}
@props([
    'label' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
    'options' => [],
    'variant' => 'default',
    'columns' => 1,
])

@include('partials.forms.choice-group', ['type' => 'checkbox'])
