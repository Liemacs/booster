<x-ui.settings-page>
    <form wire:submit="save" x-data="appearanceSettings" x-effect="preview" data-sidebar="{{ $stored['sidebar'] }}" class="space-y-6">
        {{-- Theme: three cards, each a small picture of the interface. --}}
        <x-ui.section :title="__('demo.settings.theme')">
            <fieldset>
                <legend class="sr-only">{{ __('demo.settings.theme') }}</legend>
                <div class="grid grid-cols-3 gap-2 sm:gap-3">
                    @foreach (['light', 'dark', 'system'] as $option)
                        <label wire:key="mode-{{ $option }}" class="group/mode cursor-pointer space-y-2">
                            <input type="radio" value="{{ $option }}" wire:model="mode" class="peer sr-only">
                            <span aria-hidden="true" @class([
                                'theme-preview block aspect-[16/10] overflow-hidden rounded-lg border ring-2 ring-transparent ring-offset-2 ring-offset-card transition-shadow duration-fast',
                                'peer-checked:ring-primary peer-focus-visible:outline-2 peer-focus-visible:outline-offset-4 peer-focus-visible:outline-ring',
                            ]) data-preview="{{ $option }}">
                                <span class="theme-preview-sidebar"></span>
                                <span class="theme-preview-card">
                                    <span class="theme-preview-line w-2/3"></span>
                                    <span class="theme-preview-line w-1/2"></span>
                                    <span class="theme-preview-button"></span>
                                </span>
                            </span>
                            <span class="flex items-center gap-2 text-sm font-medium">
                                <x-ui.icon :name="['light' => 'sun', 'dark' => 'moon', 'system' => 'monitor'][$option]" size="sm" class="text-muted-foreground" />
                                {{ __("demo.settings.modes.$option") }}
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        </x-ui.section>

        {{-- Accent: presets, or any hue. --}}
        <x-ui.section :title="__('demo.settings.accent')">
            <div class="space-y-4">
                <fieldset>
                    <legend class="sr-only">{{ __('demo.settings.accent') }}</legend>
                    <div class="flex flex-wrap items-center gap-2.5">
                        @foreach ($presets as $name => $preset)
                            <label wire:key="preset-{{ $name }}" class="cursor-pointer" x-tooltip="{{ __("demo.settings.accents.$name") }}">
                                <input type="radio" value="{{ $preset }}" wire:model="hue" class="peer sr-only">
                                <span class="sr-only">{{ __("demo.settings.accents.$name") }}</span>
                                <span aria-hidden="true" style="background-color: oklch(0.55 0.2 {{ $preset }})"
                                      class="block size-8 rounded-full ring-offset-2 ring-offset-card transition-transform duration-fast hover:scale-110 peer-checked:ring-2 peer-checked:ring-foreground peer-focus-visible:outline-2 peer-focus-visible:outline-offset-4 peer-focus-visible:outline-ring"></span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <div class="space-y-1.5">
                    <div class="flex items-baseline justify-between gap-3">
                        <label for="appearance-hue" class="text-sm font-medium">{{ __('demo.settings.hue') }}</label>
                        <span class="text-xs tabular-nums text-muted-foreground" x-text="$wire.hue">{{ $hue }}</span>
                    </div>
                    <input id="appearance-hue" type="range" min="0" max="359" step="1" wire:model="hue" class="range-slider hue-slider w-full">
                </div>
            </div>
        </x-ui.section>

        <x-ui.section :title="__('demo.settings.layout')">
            <div class="space-y-5">
                <div class="space-y-1.5">
                    <div class="flex items-baseline justify-between gap-3">
                        <label for="appearance-radius" class="text-sm font-medium">{{ __('demo.settings.radius') }}</label>
                        <span class="text-xs tabular-nums text-muted-foreground"><span x-text="$wire.radius">{{ $radius }}</span> px</span>
                    </div>
                    <input id="appearance-radius" type="range" min="0" max="16" step="1" wire:model="radius" class="range-slider w-full">
                </div>
                <div class="grid gap-5 @lg/main:grid-cols-2">
                    <x-micro.segmented :label="__('demo.settings.density')" wire:model="density" full
                                       :options="['comfortable' => __('demo.settings.densities.comfortable'), 'compact' => __('demo.settings.densities.compact')]" />
                    <x-micro.segmented :label="__('demo.settings.font_size')" wire:model="fontSize" full
                                       :options="['sm' => __('demo.settings.font_sizes.sm'), 'md' => __('demo.settings.font_sizes.md'), 'lg' => __('demo.settings.font_sizes.lg')]" />
                </div>
                <div class="space-y-1.5">
                    <x-micro.segmented :label="__('demo.settings.sidebar')" wire:model="sidebar"
                                       :options="['expanded' => ['label' => __('demo.settings.sidebars.expanded'), 'icon' => 'sidebar'], 'collapsed' => ['label' => __('demo.settings.sidebars.collapsed'), 'icon' => 'columns']]" />
                    <x-forms.hint>{{ __('demo.settings.sidebar_hint') }}</x-forms.hint>
                </div>
            </div>
        </x-ui.section>

        <x-ui.section :title="__('demo.settings.motion')">
            <x-forms.switch :label="__('demo.settings.reduce_motion')" :description="__('demo.settings.reduce_motion_description')"
                            wire:model="reduceMotion" align="between" />
        </x-ui.section>

        <x-ui.save-bar save="save" discard="discard" :dirty="$dirty" :saved-at="$savedAt" />
    </form>
</x-ui.settings-page>
