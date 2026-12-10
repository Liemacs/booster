{{--
    A labelled set of radios bound to one value (a <fieldset> with a
    <legend>; arrow keys move between options).

    <x-forms.radio-group label="Plan" wire:model.live="form.plan" variant="card" :columns="3" :options="[
        'starter' => ['label' => 'Starter', 'description' => 'Up to 3 seats'],
        'pro' => ['label' => 'Pro', 'description' => '€29 per seat'],
        'enterprise' => ['label' => 'Enterprise', 'description' => 'Custom contract'],
    ]" />

    Same props as <x-forms.checkbox-group>.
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

@include('partials.forms.choice-group', ['type' => 'radio'])
