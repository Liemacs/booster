<?php

namespace Tests\Feature;

use App\Dashboard\Forms\Field;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\ComponentAttributeBag;
use Tests\TestCase;

class FormControlsTest extends TestCase
{
    private function render(string $blade): string
    {
        return preg_replace('/\s+/', ' ', Blade::render($blade));
    }

    private function shareErrors(array $errors): void
    {
        view()->share('errors', (new ViewErrorBag)->put('default', new MessageBag($errors)));
    }

    public function test_the_field_is_derived_from_any_wire_model_variant(): void
    {
        $field = Field::for(new ComponentAttributeBag(['wire:model.live.blur' => 'form.first_name']));

        $this->assertSame('form.first_name', $field->model);
        $this->assertSame('field-form-first-name', $field->id);
        $this->assertSame('field-form-first-name-error', $field->errorId());
        $this->assertSame('custom', Field::for(new ComponentAttributeBag(['wire:model' => 'x', 'id' => 'custom']))->id);
        $this->assertSame('plain', Field::model(new ComponentAttributeBag(['name' => 'plain'])));
    }

    public function test_a_labelled_input_is_wired_to_its_label_hint_and_error(): void
    {
        $this->shareErrors(['form.email' => ['Enter a valid email address.']]);

        $html = $this->render('<x-forms.input label="Email" hint="We never share it." wire:model="form.email" required />');

        $this->assertMatchesRegularExpression('/<label [^>]*for="field-form-email"/', $html);
        $this->assertStringContainsString('id="field-form-email"', $html);
        $this->assertStringNotContainsString('name="form.email"', $html, 'Dotted Livewire paths get no automatic name (PHP would mangle it).');
        $this->assertStringContainsString('name="email"', $this->render('<x-forms.input wire:model="email" />'));
        $this->assertStringContainsString('required', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('aria-describedby="field-form-email-hint field-form-email-error"', $html);
        $this->assertStringContainsString('id="field-form-email-error"', $html);
        $this->assertStringContainsString('Enter a valid email address.', $html);
        $this->assertStringContainsString('data-invalid', $html);
    }

    public function test_controls_without_a_label_still_render(): void
    {
        // Regression: a component tag split across @if blocks swallowed label-less controls.
        foreach (['<x-forms.input />', '<x-forms.textarea />', '<x-forms.search />', '<x-forms.number />', '<x-forms.password />'] as $blade) {
            $html = $this->render($blade);
            $this->assertMatchesRegularExpression('/<(input|textarea) /', $html, "$blade rendered nothing.");
            $this->assertStringNotContainsString('<label', $html);
        }
    }

    public function test_input_add_ons_and_behaviours(): void
    {
        $html = $this->render('<x-forms.input prefix="https://" suffix="EUR" icon="mail" clearable shortcut="/" class="max-w-sm" />');

        $this->assertStringContainsString('https://', $html);
        $this->assertStringContainsString('EUR', $html);
        $this->assertStringContainsString('x-data="textField" data-shortcut="/"', $html);
        $this->assertStringContainsString('aria-label="Clear"', $html);
        $this->assertMatchesRegularExpression('/<div data-field class="[^"]*max-w-sm/', $html, 'class goes on the field wrapper.');
    }

    public function test_textarea_password_number_and_search_add_their_behaviour(): void
    {
        $textarea = $this->render('<x-forms.textarea maxlength="280" counter autosize />');
        $password = $this->render('<x-forms.password strength />');
        $number = $this->render('<x-forms.number min="1" max="5" />');
        $search = $this->render('<x-forms.search shortcut="/" />');

        $this->assertStringContainsString('x-data="textArea" data-autosize', $textarea);
        $this->assertStringContainsString('x-text="counterText"', $textarea);
        $this->assertStringContainsString('x-data="passwordField"', $password);
        $this->assertStringContainsString('type="password"', $password);
        $this->assertStringContainsString('autocomplete="current-password"', $password);
        $this->assertStringContainsString('data-strength', $password);
        $this->assertStringContainsString('aria-label="Show password"', $password);
        $this->assertStringContainsString('x-data="numberField"', $number);
        $this->assertStringContainsString('aria-label="Increase"', $number);
        $this->assertStringContainsString('type="search"', $search);
        $this->assertStringContainsString('aria-label="Search"', $search);
    }
}
