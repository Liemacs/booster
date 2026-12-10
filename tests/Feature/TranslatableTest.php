<?php

namespace Tests\Feature;

use App\Dashboard\Forms\Translatable;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class TranslatableTest extends TestCase
{
    private function render(string $blade): string
    {
        return preg_replace('/\s+/', ' ', Blade::render($blade));
    }

    public function test_rules_require_the_main_language_by_default(): void
    {
        $this->assertSame([
            'bio' => ['array:en,ro,ru'],
            'bio.en' => ['required', 'string', 'max:10'],
            'bio.ro' => ['nullable', 'string', 'max:10'],
            'bio.ru' => ['nullable', 'string', 'max:10'],
        ], Translatable::rules('bio', rules: ['string', 'max:10']));

        $this->assertSame(['required', 'required', 'required'], array_map(fn ($rules) => $rules[0], array_values(array_slice(Translatable::rules('bio', required: true), 1))));
        $this->assertSame(['nullable', 'nullable', 'nullable'], array_map(fn ($rules) => $rules[0], array_values(array_slice(Translatable::rules('bio', required: false), 1))));
        $this->assertSame(['required', 'required', 'nullable'], array_map(fn ($rules) => $rules[0], array_values(array_slice(Translatable::rules('bio', required: ['en', 'ro']), 1))));
    }

    public function test_validation_names_each_language_and_refuses_unknown_ones(): void
    {
        $validator = Validator::make(
            ['bio' => ['en' => '', 'ro' => 'Salut', 'xx' => 'Hack']],
            Translatable::rules('bio'),
            attributes: Translatable::attributes('bio', 'Bio'),
        );

        $this->assertTrue($validator->fails());
        $this->assertSame('The Bio (English) field is required.', $validator->errors()->first('bio.en'));
        $this->assertTrue($validator->errors()->has('bio'));
        $this->assertFalse($validator->errors()->has('bio.ro'));
    }

    public function test_values_are_filled_for_every_language(): void
    {
        $this->assertSame(['en' => '', 'ro' => '', 'ru' => ''], Translatable::blank());
        $this->assertSame(['en' => 'Chair', 'ro' => '', 'ru' => ''], Translatable::fill(['en' => 'Chair', 'de' => 'Stuhl']));
        $this->assertSame(['en', 'ru'], Translatable::filled(['en' => 'Chair', 'ro' => '<p></p>', 'ru' => 'Стул']));
    }

    public function test_one_control_per_language_bound_to_its_key(): void
    {
        $html = $this->render('<x-forms.translatable label="Name" wire:model.live.blur="name" required placeholder="Name" />');

        $this->assertStringContainsString('<fieldset x-data="translatable" data-primary="en" data-needed="en" data-errors=""', $html);
        $this->assertStringContainsString('<legend class="mb-1.5 inline-flex items-baseline gap-1 text-sm font-medium text-foreground"> Name <span aria-hidden="true" class="text-danger-ink">*</span>', $html);

        foreach (['en' => 'English', 'ro' => 'Română', 'ru' => 'Русский'] as $locale => $language) {
            $this->assertStringContainsString('wire:model.live.blur="name.'.$locale.'" lang="'.$locale.'" data-locale-control="'.$locale.'" aria-label="Name ('.$language.')"', $html);
        }

        // Only the main language is required; the others can copy from it.
        $this->assertSame(1, substr_count($html, ' required '));
        $this->assertSame(2, substr_count($html, 'x-on:click="copyInto($el.dataset.locale)"'));
        $this->assertStringContainsString('@xl/translatable:grid-cols-3', $html);
    }

    public function test_classic_forms_post_one_value_per_language(): void
    {
        $html = $this->render('<x-forms.translatable label="Title" name="title" :locales="[\'en\', \'ro\']" type="textarea" layout="stacked" />');

        $this->assertStringContainsString('name="title[en]"', $html);
        $this->assertStringContainsString('name="title[ro]"', $html);
        $this->assertStringNotContainsString('title[ru]', $html);
        $this->assertStringContainsString('<textarea id="field-title-ro"', $html);
        $this->assertStringNotContainsString('grid-cols-2', $html);
    }

    public function test_tabs_mark_and_show_the_language_with_an_error(): void
    {
        view()->share('errors', (new ViewErrorBag)->put('default', new MessageBag(['summary.ro' => ['The Summary (Română) field is required.']])));

        $html = $this->render('<x-forms.translatable label="Summary" type="textarea" layout="tabs" wire:model="summary" />');

        $this->assertStringContainsString('data-errors="ro"', $html);
        $this->assertStringContainsString('data-selected="ro"', $html);
        $this->assertStringContainsString('<span class="sr-only">(has an error)</span>', $html);
        $this->assertStringContainsString('The Summary (Română) field is required.', $html);
        // Every language stays in the page, hidden or not: switching never loses text.
        $this->assertSame(3, substr_count($html, 'role="tabpanel"'));
        $this->assertSame(3, substr_count($html, 'data-locale-control='));
    }
}
