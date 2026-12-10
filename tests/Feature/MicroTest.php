<?php

namespace Tests\Feature;

use App\Dashboard\Support\Status;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class MicroTest extends TestCase
{
    private function render(string $blade): string
    {
        return preg_replace('/\s+/', ' ', Blade::render($blade));
    }

    public function test_the_status_ring_states_its_state(): void
    {
        $done = $this->render('<x-micro.status-ring status="done" label="Tests" />');
        $this->assertStringContainsString('<span data-state="done" class="status-ring inline-flex items-center gap-2 text-sm">', $done);
        $this->assertStringContainsString('<svg viewBox="0 0 20 20" class="status-ring-glyph shrink-0 size-5" aria-hidden="true" >', $done);
        $this->assertStringContainsString('<span class="status-ring-label">Tests</span><span class="sr-only"> — Done</span>', $done);

        $alone = $this->render('<x-micro.status-ring status="failed" size="sm" live />');
        $this->assertStringContainsString('data-state="failed" role="status"', $alone);
        $this->assertStringContainsString('role="img" aria-label="Failed"', $alone);
        $this->assertStringContainsString('size-4', $alone);

        // Unknown states fall back to pending.
        $this->assertStringContainsString('data-state="pending"', $this->render('<x-micro.status-ring status="exploded" />'));
    }

    public function test_a_running_ring_can_show_its_progress(): void
    {
        $html = $this->render('<x-micro.status-ring status="running" :progress="64.4" label="Uploading" />');

        $this->assertStringContainsString('data-state="running" data-progress style="--progress: 0.64"', $html);
        $this->assertStringContainsString('<span class="sr-only"> — 64% done</span>', $html);

        // Progress only means something while running.
        $this->assertStringNotContainsString('data-progress', $this->render('<x-micro.status-ring status="done" :progress="100" />'));
    }

    public function test_statuses_map_to_ring_states(): void
    {
        $this->assertSame(
            ['pending', 'running', 'done', 'failed', 'cancelled', 'done', 'failed', 'pending', 'pending'],
            array_map([Status::class, 'ring'], ['queued', 'running', 'completed', 'failed', 'cancelled', 'active', 'suspended', 'pending', 'draft']),
        );

        $html = $this->render('<x-feedback.status status="completed" variant="ring" />');
        $this->assertStringContainsString('data-state="done"', $html);
        $this->assertStringContainsString('data-status="completed"', $html);
        $this->assertStringContainsString('Completed', $html);
    }

    public function test_check_items_are_native_checkboxes(): void
    {
        $html = $this->render('<x-micro.check-item wire:key="task-team" wire:model.live="done.team" label="Invite your team" description="By email." />');

        $this->assertStringContainsString('<label for="field-done-team" data-strike class="check-item', $html);
        $this->assertStringContainsString('has-disabled:opacity-60" wire:key="task-team">', $html);
        $this->assertStringContainsString('<input type="checkbox" id="field-done-team" aria-describedby="field-done-team-description" class="peer sr-only" wire:model.live="done.team">', $html);
        $this->assertStringContainsString('<span class="check-item-label text-sm font-medium">Invite your team</span>', $html);
        $this->assertStringContainsString('<span id="field-done-team-description" class="block text-xs text-muted-foreground">By email.</span>', $html);

        $setting = $this->render('<x-micro.check-item name="digest" :strike="false" checked>Weekly digest</x-micro.check-item>');
        $this->assertStringNotContainsString('data-strike', $setting);
        $this->assertStringContainsString('name="digest"', $setting);
        $this->assertStringContainsString('checked="checked"', $setting);
        $this->assertStringContainsString('Weekly digest', $setting);
    }

    public function test_chip_radios_are_one_group_of_native_radios(): void
    {
        $html = $this->render('<x-micro.chip-radio label="Priority" wire:model.live="form.priority" hint="Pick one." :options="[\'low\' => \'Low\', \'urgent\' => [\'label\' => \'Urgent\', \'tone\' => \'danger\', \'icon\' => \'alert-triangle\'], \'never\' => [\'label\' => \'Never\', \'disabled\' => true]]" />');

        $this->assertStringContainsString('<fieldset x-data="chipRadio" x-on:pointerdown="remember($event)" x-on:change="changed($event)" aria-describedby="field-form-priority-hint"', $html);
        $this->assertStringContainsString('<legend class="text-sm font-medium text-foreground mb-2">Priority</legend>', $html);
        $this->assertSame(3, substr_count($html, 'name="form.priority"'));
        $this->assertSame(3, substr_count($html, 'wire:model.live="form.priority"'));
        $this->assertStringContainsString('value="urgent" class="sr-only"', $html);
        $this->assertStringContainsString('has-checked:bg-danger', $html);
        $this->assertStringContainsString('value="never" class="sr-only" disabled', $html);

        $plain = $this->render('<x-micro.chip-radio label="Plan" name="plan" value="pro" label-hidden :options="[\'free\' => \'Free\', \'pro\' => \'Pro\']" />');
        $this->assertStringContainsString('<legend class="text-sm font-medium text-foreground sr-only">Plan</legend>', $plain);
        $this->assertStringContainsString('value="pro" class="sr-only" checked', $plain);
        $this->assertSame(1, substr_count($plain, ' checked'));
    }

    public function test_segmented_places_the_thumb_on_the_server(): void
    {
        $html = $this->render('<x-micro.segmented label="Period" wire:model.live="period" value="30" :options="[\'7\' => \'7 days\', \'30\' => \'30 days\', \'90\' => \'90 days\', \'365\' => \'12 months\']" />');

        $this->assertStringContainsString('<fieldset x-data="segmented" x-on:pointerdown="remember" x-on:keydown="forget" x-on:change="changed($event)" class="segmented group/segmented min-w-0 [&amp;:not(:has(input:enabled))]:opacity-60">', $html);
        $this->assertStringContainsString('style="--l: 25%; --r: 50%"', $html);
        $this->assertSame(4, substr_count($html, 'name="period"'));
        $this->assertStringContainsString('value="30" class="sr-only" checked', $html);
        $this->assertStringContainsString('<div aria-hidden="true" class="segmented-active', $html);

        $icons = $this->render('<x-micro.segmented label="View" name="view" label-hidden :options="[\'list\' => [\'label\' => \'List\', \'icon\' => \'list\', \'icon-only\' => true], \'grid\' => [\'label\' => \'Grid\', \'icon\' => \'grid\', \'icon-only\' => true]]" />');
        $this->assertStringContainsString('data-empty', $icons);
        $this->assertStringContainsString('style="--l: 0%; --r: 100%"', $icons);
        $this->assertStringContainsString('<span class="truncate sr-only">List</span>', $icons);
        $this->assertStringContainsString('<legend class="text-sm font-medium text-foreground sr-only">View</legend>', $icons);
    }

    public function test_the_select_menu_is_a_select_only_combobox(): void
    {
        $html = $this->render('<x-micro.select-menu label="Group by" wire:model.live="group" value="team" :options="[\'none\' => \'None\', \'team\' => \'Team\', \'owner\' => [\'label\' => \'Owner\', \'icon\' => \'user\', \'disabled\' => true]]" />');

        $this->assertStringContainsString('x-data="selectMenu" x-modelable="value" data-placement="bottom-start"', $html);
        $this->assertStringContainsString('data-value="team"', $html);
        $this->assertMatchesRegularExpression('/x-data="selectMenu"[^>]*wire:model.live="group"/', $html);
        $this->assertStringContainsString('<button x-ref="control" type="button" id="field-group" role="combobox" aria-haspopup="listbox" aria-controls="field-group-listbox" aria-labelledby="field-group-label field-group-value"', $html);
        $this->assertStringContainsString('<span id="field-group-label" class="shrink-0 font-normal text-muted-foreground">Group by:</span>', $html);
        $this->assertStringContainsString('id="field-group-value" x-text="display" class="truncate">Team</span>', $html);
        $this->assertStringContainsString('<div x-ref="panel" id="field-group-listbox" role="listbox" aria-labelledby="field-group-label"', $html);
        $this->assertStringContainsString('role="option" id="field-group-listbox-2" data-value="owner" data-label="Owner" x-bind="option" aria-disabled="true"', $html);

        $plain = $this->render('<x-micro.select-menu label="Rows per page" label-position="outside" name="rows" :options="[10 => \'10\', 25 => \'25\']" />');
        $this->assertStringContainsString('<span id="field-rows-label" class="text-sm text-muted-foreground">Rows per page</span>', $plain);
        $this->assertStringContainsString('class="truncate text-muted-foreground">Choose…</span>', $plain);
        $this->assertStringContainsString('<input type="hidden" name="rows" x-bind:value="value ?? \'\'"', $plain);
    }

    public function test_tooltips_wrap_a_trigger_and_group_neighbours(): void
    {
        $this->assertSame(
            '<span x-tooltip.bottom="Search" data-tooltip-shortcut="mod+k" class="inline-flex"><button>S</button></span>',
            trim($this->render('<x-micro.tooltip text="Search" shortcut="mod+k" side="bottom"><button>S</button></x-micro.tooltip>')),
        );
        $this->assertStringContainsString('<span x-tooltip="Archive" class="inline-flex">', $this->render('<x-micro.tooltip text="Archive">A</x-micro.tooltip>'));

        $group = $this->render('<x-micro.tooltip-group role="toolbar" aria-label="Formatting"><x-ui.icon-button icon="bold" label="Bold" /></x-micro.tooltip-group>');
        $this->assertStringContainsString('<div data-tooltip-group role="toolbar" aria-label="Formatting">', $group);
        $this->assertStringContainsString('x-tooltip="Bold"', $group);
    }

    public function test_the_undo_button_carries_what_it_will_do(): void
    {
        $html = $this->render('<x-micro.undo-button method="revoke" :params="[2]" label="Revoke" icon="log-out" done="Revoked" :window="6000" />');

        $this->assertStringContainsString('x-data="undoButton"', $html);
        $this->assertStringContainsString('data-method="revoke" data-params="[2]" data-window="6000" data-label="Revoke" data-done="Revoked"', $html);
        $this->assertStringContainsString('data-text-pending="Revoke in a few seconds. Press Undo or Escape to cancel."', $html);
        $this->assertStringContainsString('<span data-face="pending" aria-hidden="true"', $html);
        $this->assertStringContainsString('<span data-face="done" aria-hidden="true"', $html);
        $this->assertStringContainsString('<rect x-ref="rim" pathLength="1" />', $html);

        $plain = $this->render('<x-micro.undo-button label="Archive" />');
        $this->assertStringNotContainsString('data-face="done"', $plain);
        $this->assertStringContainsString('data-text-done="Archive: done."', $plain);
    }

    public function test_the_code_input_is_one_real_input_under_the_slots(): void
    {
        $html = $this->render('<x-micro.code-input label="Verification code" verify="verify" wire:model="code" hint="Six digits." />');

        $this->assertSame(1, substr_count($html, '<input'));
        $this->assertStringContainsString('<input x-ref="input" id="field-code" type="text" autocomplete="one-time-code" inputmode="numeric" pattern="[0-9]*" maxlength="6"', $html);
        $this->assertStringContainsString('aria-describedby="field-code-hint"', $html);
        $this->assertStringContainsString('data-verify="verify"', $html);
        $this->assertMatchesRegularExpression('/x-data="codeInput" x-modelable="value"[^>]*wire:model="code"/', $html);
        $this->assertSame(6, substr_count($html, 'data-slot="'));
        $this->assertStringContainsString('<span aria-hidden="true" class="h-0.5 w-2 shrink-0 rounded-full bg-border"></span>', $html);
        $this->assertMatchesRegularExpression('/<label[^>]*for="field-code"/', $html);

        $invite = $this->render('<x-micro.code-input label="Invite" name="invite" :length="8" type="alphanumeric" />');
        $this->assertStringContainsString('inputmode="text"', $invite);
        $this->assertStringContainsString('name="invite"', $invite);
        $this->assertSame(8, substr_count($invite, 'data-slot="'));
        $this->assertStringNotContainsString('pattern=', $invite);
    }

    public function test_task_chips_carry_their_state(): void
    {
        $running = $this->render('<x-micro.task-chip status="running" label="Rebuild index" detail="products" icon="database" :expected="4000" :elapsed="1500" wire:click="run" />');

        $this->assertStringContainsString('<button type="button" x-data="taskChip" data-status="running" data-expected="4000" data-elapsed="1500"', $running);
        $this->assertStringContainsString('aria-disabled="true"', $running);
        $this->assertStringContainsString('wire:click="run"', $running);
        $this->assertStringContainsString('<span class="relative font-mono text-xs font-normal text-muted-foreground">products</span>', $running);
        $this->assertStringContainsString('x-ref="time" wire:ignore', $running);
        $this->assertStringContainsString('<span class="sr-only">— Running</span>', $running);
        $this->assertSame(3, substr_count($running, 'class="task-chip-icon"'));

        $failed = $this->render('<x-micro.task-chip status="error" label="Send webhooks" />');
        $this->assertStringContainsString('data-status="error"', $failed);
        $this->assertStringNotContainsString('aria-disabled="true"', $failed);
        $this->assertStringContainsString('Failed — press to try again', $failed);
        $this->assertStringContainsString('data-status="idle"', $this->render('<x-micro.task-chip status="exploded" label="X" />'));
    }

    public function test_the_process_line_tells_the_state_and_the_steps(): void
    {
        $working = $this->render('<x-micro.process-line label="Importing contacts" :elapsed="1800" :steps="[[\'label\' => \'Reading\', \'detail\' => \'contacts.csv\', \'status\' => \'done\'], [\'label\' => \'Checking\', \'status\' => \'running\']]" open />');

        $this->assertStringContainsString('<div x-data="processLine" data-status="working" data-elapsed="1800" data-open-initially class="process-line', $working);
        $this->assertStringContainsString('aria-controls="process-importing-contacts-steps"', $working);
        $this->assertStringContainsString('<span data-label="working" class="process-line-label process-line-shimmer truncate">Importing contacts…</span>', $working);
        $this->assertStringContainsString('x-ref="time" wire:ignore', $working);
        $this->assertStringContainsString('wire:key="process-importing-contacts-0"', $working);
        $this->assertSame(2, substr_count($working, 'class="process-line-step flex'));
        $this->assertStringContainsString('data-state="running"', $working);
        $this->assertStringContainsString('<span role="status" class="sr-only"></span>', $working);

        $done = $this->render('<x-micro.process-line status="done" label="Syncing" done="Synced" :duration="4200" />');
        $this->assertStringContainsString('data-duration="4200"', $done);
        $this->assertStringContainsString('<span role="status" class="sr-only">Finished in 4.2 seconds.</span>', $done);
        $this->assertStringContainsString('disabled', $done); // no steps: nothing to open
    }

    public function test_the_prompt_input_offers_commands_and_people(): void
    {
        $html = $this->render('<x-micro.prompt-input label="Ask" send="send" stop="stop" wire:model="draft" :commands="[[\'value\' => \'summarize\', \'label\' => \'Summarize\', \'description\' => \'A short summary\']]" :mentions="[[\'value\' => \'ana\', \'label\' => \'Ana Popescu\']]" />');

        $this->assertMatchesRegularExpression('/x-data="promptInput" x-modelable="draft" data-max-rows="5" data-send="send" data-stop="stop"[^>]*wire:model="draft"/', $html);
        $this->assertStringContainsString('<label for="field-draft" class="sr-only">Ask</label>', $html);
        $this->assertStringContainsString('aria-autocomplete="list" aria-controls="field-draft-menu"', $html);
        $this->assertStringContainsString('data-kind="command" data-value="summarize" data-label="Summarize" data-insert="/summarize "', $html);
        $this->assertStringContainsString('data-kind="mention" data-value="ana" data-label="Ana Popescu" data-insert="@Ana Popescu "', $html);
        $this->assertStringContainsString('wire:ignore', $html);
        $this->assertStringContainsString('points="12,4 19,11', $html);

        $busy = $this->render('<x-micro.prompt-input label="Ask" busy />');
        $this->assertStringContainsString('data-busy', $busy);
        $this->assertStringContainsString('points="12,7 17,7', $busy);
        $this->assertStringNotContainsString('role="listbox"', $busy);
    }
}
