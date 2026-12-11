<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Admin\Fields\Field;
use App\Admin\Fields\Form;
use App\Admin\Fields\Section;
use App\Enums\Permission;
use App\Site\Robots;
use App\Support\Settings;

/**
 * Setările SEO: verificările motoarelor de căutare, măsurarea vizitelor,
 * cheia IndexNow, programul pentru datele structurate și ce roboți sunt
 * permiși în robots.txt. Aceeași pagină de setări ca a site-ului, cu alt
 * formular și alt drept („seo.manage”).
 */
class SeoSettings extends SiteSettings
{
    protected function permission(): Permission
    {
        return Permission::ManageSeo;
    }

    protected function heading(): array
    {
        return ['title' => __('admin.seo.settings.title'), 'description' => __('admin.seo.settings.description')];
    }

    protected function form(): Form
    {
        return new Form([
            Section::make(__('admin.seo.settings.verification'), [
                Field::text('seo__google_verification')->max(120)->rules('nullable', 'regex:/^[A-Za-z0-9_\-]+$/')
                    ->label(__('admin.seo.settings.google'))->hint(__('admin.seo.settings.google_hint')),
                Field::text('seo__bing_verification')->max(120)->rules('nullable', 'regex:/^[A-Za-z0-9_\-]+$/')
                    ->label(__('admin.seo.settings.bing'))->hint(__('admin.seo.settings.bing_hint')),
            ])->description(__('admin.seo.settings.verification_description')),

            Section::make(__('admin.seo.settings.measuring'), [
                Field::text('seo__analytics_id')->max(30)->rules('nullable', 'regex:/^G-[A-Z0-9]{4,20}$/')->placeholder('G-XXXXXXXXXX')
                    ->label(__('admin.seo.settings.analytics'))->hint(__('admin.seo.settings.analytics_hint')),
                Field::text('seo__gtm_id')->max(30)->rules('nullable', 'regex:/^GTM-[A-Z0-9]{4,12}$/')->placeholder('GTM-XXXXXXX')
                    ->label(__('admin.seo.settings.gtm'))->hint(__('admin.seo.settings.gtm_hint')),
                Field::text('seo__indexnow_key')->max(128)->rules('nullable', 'regex:/^[A-Za-z0-9\-]{8,128}$/')
                    ->label(__('admin.seo.settings.indexnow'))->hint(__('admin.seo.settings.indexnow_hint')),
            ]),

            Section::make(__('admin.seo.settings.structured'), [
                Field::text('contact__opening_hours')->max(200)
                    ->rules('nullable', 'regex:/^((Mo|Tu|We|Th|Fr|Sa|Su)([\-,](Mo|Tu|We|Th|Fr|Sa|Su))* \d{2}:\d{2}-\d{2}:\d{2})(\s*;\s*(Mo|Tu|We|Th|Fr|Sa|Su)([\-,](Mo|Tu|We|Th|Fr|Sa|Su))* \d{2}:\d{2}-\d{2}:\d{2})*$/')
                    ->placeholder('Mo-Fr 09:00-18:00; Sa 10:00-14:00')
                    ->label(__('admin.seo.settings.opening_hours'))->hint(__('admin.seo.settings.opening_hours_hint')),
            ])->description(__('admin.seo.settings.structured_description')),

            Section::make(__('admin.seo.settings.robots'), array_map(
                static fn (string $bot): Field => Field::toggle('seo__bots__'.$bot)->label($bot),
                array_keys(config('seo.bots')),
            ))->description(__('admin.seo.settings.robots_description')),
        ]);
    }

    /** Roboții pornesc de la starea lor din oficiu (config/seo.php), nu de la „oprit”. */
    protected function stored(): array
    {
        Settings::forget();

        $values = parent::stored();

        foreach (Robots::bots() as $bot => $allowed) {
            $values['seo__bots__'.$bot] = $allowed;
        }

        return $values;
    }
}
