<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class ChoiceControlsTest extends TestCase
{
    private function render(string $blade): string
    {
        return preg_replace('/\s+/', ' ', Blade::render($blade));
    }

    public function test_a_checkbox_is_a_native_input_inside_its_label(): void
    {
        $html = $this->render('<x-forms.checkbox label="Remember me" wire:model="remember" class="mt-2" />');

        $this->assertMatchesRegularExpression('/<label for="field-remember"/', $html);
        $this->assertMatchesRegularExpression('/<input type="checkbox" id="field-remember" name="remember"/', $html);
        $this->assertStringContainsString('wire:model="remember"', $html);
        $this->assertMatchesRegularExpression('/^ ?<div class="space-y-1.5 mt-2">/', $html, 'class goes on the wrapper.');
        $this->assertStringContainsString('pathLength="1"', $html, 'The check mark is drawn.');
    }

    public function test_group_options_get_unique_ids_and_a_disabled_option_explains_why(): void
    {
        $html = $this->render(<<<'BLADE'
            <x-forms.checkbox-group label="Roles" wire:model="form.roles" variant="card" :options="[
                'admin' => ['label' => 'Administrator', 'disabled' => true, 'reason' => 'You cannot change your own roles.'],
                'editor' => 'Editor',
            ]" />
        BLADE);

        $this->assertStringContainsString('<fieldset', $html);
        $this->assertStringContainsString('<legend', $html);
        $this->assertStringContainsString('id="field-form-roles-admin"', $html);
        $this->assertStringContainsString('id="field-form-roles-editor"', $html);
        $this->assertSame(2, substr_count($html, 'wire:model="form.roles"'), 'The binding is forwarded to every option.');
        $this->assertMatchesRegularExpression('/id="field-form-roles-admin"[^>]*aria-describedby="field-form-roles-admin-description"[^>]*disabled/', $html);
        $this->assertStringContainsString('You cannot change your own roles.', $html);
        $this->assertStringContainsString('has-checked:border-primary', $html);
    }

    public function test_a_group_error_is_linked_to_the_fieldset(): void
    {
        view()->share('errors', (new ViewErrorBag)->put('default', new MessageBag(['plan' => ['Choose a plan.']])));

        $html = $this->render('<x-forms.radio-group label="Plan" wire:model="plan" required :options="[\'a\' => \'A\', \'b\' => \'B\']" />');

        $this->assertStringContainsString('aria-describedby="group-plan-error"', $html);
        $this->assertStringContainsString('role="radiogroup" aria-required="true"', $html);
        $this->assertStringContainsString('id="group-plan-error"', $html);
        $this->assertSame(2, substr_count($html, 'name="plan"'), 'Radios of one choice share a name.');
    }

    public function test_a_switch_has_the_switch_role(): void
    {
        $html = $this->render('<x-forms.switch label="Digest" description="Weekly" wire:model.live="digest" align="between" />');

        $this->assertStringContainsString('role="switch"', $html);
        $this->assertStringContainsString('aria-describedby="field-digest-description"', $html);
        $this->assertStringContainsString('justify-between', $html);
    }

    public function test_the_native_select_renders_placeholder_groups_and_selection(): void
    {
        $html = $this->render(<<<'BLADE'
            <x-forms.select label="Timezone" placeholder="Choose" value="b" :options="['Group' => ['a' => 'A', 'b' => 'B'], 'c' => 'C']" />
        BLADE);

        $this->assertMatchesRegularExpression('/<option value="" disabled\s*>Choose<\/option>/', $html, 'Placeholder not selected: a value is set.');
        $this->assertStringContainsString('<optgroup label="Group">', $html);
        $this->assertStringContainsString('data-ui-select', $html, 'Opts into the styled list (customizable select).');
        $this->assertMatchesRegularExpression('/<option value="b" selected\s*>B<\/option>/', $html);
        $this->assertMatchesRegularExpression('/<option value="c"\s*>C<\/option>/', $html);
    }
}
