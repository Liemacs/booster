<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class OverlaysTest extends TestCase
{
    private function render(string $blade): string
    {
        return preg_replace('/\s+/', ' ', Blade::render($blade));
    }

    public function test_modals_are_named_teleported_labelled_dialogs(): void
    {
        $html = $this->render(<<<'BLADE'
            <x-overlays.modal name="invite" title="Invite a teammate" description="They get an email." size="sm" url="invite" class="extra">
                Body
                <x-slot:footer><button data-close-overlay>Cancel</button></x-slot:footer>
            </x-overlays.modal>
        BLADE);

        $this->assertStringContainsString('x-data="overlay" x-modelable="open" data-overlay="invite"', $html);
        $this->assertStringContainsString('data-url="invite"', $html);
        $this->assertStringContainsString('<template x-teleport="body">', $html);
        $this->assertStringContainsString('x-trap.inert.noscroll.noreturn="trapped" role="dialog" aria-modal="true"', $html);
        $this->assertStringContainsString('aria-labelledby="overlay-invite-title"', $html);
        $this->assertStringContainsString('<h2 id="overlay-invite-title"', $html);
        $this->assertStringContainsString('aria-describedby="overlay-invite-description"', $html);
        $this->assertStringContainsString('sm:max-w-sm', $html);
        $this->assertStringContainsString('extra', $html);
        $this->assertStringContainsString('aria-label="Close"', $html);
        $this->assertStringContainsString('<button data-close-overlay>Cancel</button>', $html);
        $this->assertStringNotContainsString('data-persistent', $html);
    }

    public function test_persistent_modals_without_title_use_their_label(): void
    {
        $html = $this->render('<x-overlays.modal name="terms" persistent :closeable="false" label="Accept the terms">Read me</x-overlays.modal>');

        $this->assertStringContainsString('data-persistent', $html);
        $this->assertStringContainsString('aria-label="Accept the terms"', $html);
        $this->assertStringNotContainsString('aria-labelledby', $html);
        $this->assertStringNotContainsString('aria-label="Close"', $html);
    }

    public function test_drawers_slide_from_their_side_and_show_a_skeleton_while_loading(): void
    {
        $right = $this->render('<x-overlays.drawer name="user" title="Edit user" loading="load" size="lg">Fields</x-overlays.drawer>');
        $bottom = $this->render('<x-overlays.drawer name="keys" side="bottom" title="Shortcuts">List</x-overlays.drawer>');

        $this->assertStringContainsString('sm:right-4', $right);
        $this->assertStringContainsString('sm:max-w-xl', $right);
        $this->assertStringContainsString('translate-x-[calc(100%+1rem)]', $right);
        $this->assertStringContainsString('wire:loading.block wire:target="load"', $right);
        $this->assertStringContainsString('wire:loading.remove wire:target="load"', $right);
        $this->assertStringContainsString('translate-y-[calc(100%+1rem)]', $bottom);
        $this->assertStringContainsString('max-h-[85dvh]', $bottom);
    }

    public function test_the_layouts_render_one_confirmation_dialog(): void
    {
        $html = $this->get('/admin/dashboard')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'x-data="confirmDialog"'));
        $this->assertStringContainsString('role="alertdialog"', $html);
        $this->assertStringContainsString('data-default-title="Are you sure?"', $html);
        $this->assertStringContainsString('data-confirm-password', $html);
    }

    public function test_dropdowns_wire_their_button_and_menu_items(): void
    {
        $html = $this->render(<<<'BLADE'
            <x-overlays.dropdown label="Options" align="end" position="top">
                <x-overlays.dropdown.label>Project</x-overlays.dropdown.label>
                <x-overlays.dropdown.item icon="pencil" shortcut="mod+e">Rename</x-overlays.dropdown.item>
                <x-overlays.dropdown.item href="/docs">Docs</x-overlays.dropdown.item>
                <x-overlays.dropdown.item disabled href="/nope">Archive</x-overlays.dropdown.item>
                <x-overlays.dropdown.separator />
                <x-overlays.dropdown.item variant="danger" keep-open>Delete</x-overlays.dropdown.item>
                <x-overlays.dropdown.checkbox-item checked>Pinned</x-overlays.dropdown.checkbox-item>
            </x-overlays.dropdown>
        BLADE);

        $this->assertStringContainsString('x-data="dropdown" data-placement="top-end"', $html);
        $this->assertStringContainsString("x-id=\"['overlay-trigger', 'overlay-panel']\"", $html);
        $this->assertMatchesRegularExpression('/<button [^>]*x-bind="trigger"[^>]*>.*Options/', $html);
        $this->assertStringContainsString('role="menu"', $html);
        $this->assertStringContainsString('role="presentation"', $html);
        $this->assertStringContainsString('role="separator"', $html);
        $this->assertSame(4, substr_count($html, 'role="menuitem"'));
        $this->assertStringContainsString('<a role="menuitem" tabindex="-1" href="/docs"', $html);
        $this->assertStringContainsString('<button role="menuitem" tabindex="-1" type="button" disabled aria-disabled="true"', $html);
        $this->assertStringNotContainsString('href="/nope"', $html);
        $this->assertStringContainsString('data-keep-open', $html);
        $this->assertStringContainsString('text-danger-ink', $html);
        $this->assertStringContainsString('role="menuitemcheckbox"', $html);
        $this->assertStringContainsString('data-checked="true"', $html);
        $this->assertStringContainsString('<kbd', $html);
    }

    public function test_icon_only_and_custom_triggers_are_bound_in_place(): void
    {
        $iconOnly = $this->render('<x-overlays.dropdown label="Row actions" icon="more-horizontal" icon-only><x-overlays.dropdown.item>View</x-overlays.dropdown.item></x-overlays.dropdown>');
        $custom = $this->render('<x-overlays.dropdown><x-slot:trigger><span class="me"><a href="#profile">Ana</a></span></x-slot:trigger> <x-overlays.dropdown.item>Profile</x-overlays.dropdown.item></x-overlays.dropdown>');
        $wrapped = $this->render('<x-overlays.popover label="Unused"> <x-slot:trigger><span>Info</span></x-slot:trigger> Details </x-overlays.popover>');

        $this->assertMatchesRegularExpression('/<button [^>]*aria-label="Row actions"[^>]*x-bind="trigger"/', $iconOnly);
        $this->assertStringContainsString('<span class="me"><a x-bind="trigger" href="#profile">Ana</a></span>', $custom);
        $this->assertStringContainsString('<button type="button" x-bind="trigger" class="inline-flex rounded-md"><span>Info</span></button>', $wrapped);
        $this->assertStringNotContainsString('Unused', $wrapped);
        $this->assertStringNotContainsString('@endslot', $wrapped.$custom);
    }

    public function test_popovers_are_labelled_non_modal_dialogs_that_can_trap_focus(): void
    {
        $html = $this->render('<x-overlays.popover label="Filters" title="Filter users" trap>Fields</x-overlays.popover>');

        $this->assertStringContainsString('x-data="popover" data-placement="bottom-start" data-offset="8"', $html);
        $this->assertStringContainsString('data-trap', $html);
        $this->assertStringContainsString('x-trap="open"', $html);
        $this->assertMatchesRegularExpression('/aria-labelledby="(popover-\w+)".*<h3 id="\1"/', $html);
        $this->assertStringNotContainsString('aria-modal', $html);
    }
}
