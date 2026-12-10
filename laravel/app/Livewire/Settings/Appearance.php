<?php

namespace App\Livewire\Settings;

use App\Dashboard\Navigation\Sidebar;
use App\Dashboard\Theme\ThemeState;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Settings › Appearance (/settings/appearance): theme, accent, corner
 * radius, density, text size, motion and the sidebar. Every change shows
 * at once — the browser previews it (settings/appearance.js), no request
 * — and Save keeps it: the theme store writes its cookie, the sidebar its
 * own. Leaving without saving puts the saved look back.
 */
class Appearance extends Component
{
    public const SIDEBAR = ['expanded', 'collapsed'];

    public string $mode = 'system';

    public int $hue = 262;

    public int $radius = 8;

    public string $density = 'comfortable';

    public bool $reduceMotion = false;

    public string $fontSize = 'md';

    public string $sidebar = 'expanded';

    /** @var array<string, mixed> what is saved (the page compares with it) */
    #[Locked]
    public array $stored = [];

    #[Locked]
    public ?string $savedAt = null;

    public function mount(ThemeState $theme, Request $request): void
    {
        $this->stored = [
            'mode' => $theme->mode,
            'hue' => $theme->hue,
            'radius' => $theme->radius,
            'density' => $theme->density,
            'reduceMotion' => $theme->motion === 'reduce',
            'fontSize' => $theme->fontSize,
            'sidebar' => $request->cookie(Sidebar::COOKIE) === 'collapsed' ? 'collapsed' : 'expanded',
        ];
        $this->fill($this->stored);
    }

    protected function rules(): array
    {
        return [
            'mode' => ['required', Rule::in(ThemeState::MODES)],
            'hue' => ['required', 'integer', 'between:0,359'],
            'radius' => ['required', 'integer', 'between:0,16'],
            'density' => ['required', Rule::in(ThemeState::DENSITIES)],
            'reduceMotion' => ['boolean'],
            'fontSize' => ['required', Rule::in(ThemeState::FONT_SIZES)],
            'sidebar' => ['required', Rule::in(self::SIDEBAR)],
        ];
    }

    public function save(): void
    {
        $this->validate();

        $this->stored = $this->values();
        $this->savedAt = Carbon::now()->toIso8601String();

        // The browser keeps it: the theme store and the sidebar write their cookies.
        $this->dispatch('dashboard:appearance-saved', theme: [
            'mode' => $this->mode,
            'hue' => $this->hue,
            'radius' => $this->radius,
            'density' => $this->density,
            'motion' => $this->reduceMotion ? 'reduce' : 'system',
            'fontSize' => $this->fontSize,
        ], collapsed: $this->sidebar === 'collapsed');
    }

    public function discard(): void
    {
        $this->resetValidation();
        $this->fill($this->stored);
    }

    public function render()
    {
        return view('livewire.settings.appearance', [
            'dirty' => $this->values() != $this->stored,
            'presets' => config('dashboard.theme.presets', []),
        ])->title(__('menu.settings_appearance'));
    }

    /** @return array<string, mixed> */
    private function values(): array
    {
        return array_intersect_key(get_object_vars($this), array_flip(['mode', 'hue', 'radius', 'density', 'reduceMotion', 'fontSize', 'sidebar']));
    }
}
