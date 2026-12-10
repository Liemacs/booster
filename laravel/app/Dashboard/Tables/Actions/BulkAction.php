<?php

namespace App\Dashboard\Tables\Actions;

/**
 * An action on the selected rows, from the bar that appears once rows are
 * selected. The callback receives their keys — only keys the table's
 * source contains, every matching row with "Select all results".
 *
 *   BulkAction::make('activate')->icon('user-check')
 *       ->action(fn (array $ids) => User::whereKey($ids)->update(['status' => 'active'])),
 *
 *   BulkAction::make('delete')->icon('trash')->danger()
 *       ->confirm(fn (int $count) => "Delete {$count} users?", 'This cannot be undone.', 'Delete')
 *       ->action(function (array $ids) { … return count($ids).' users deleted.'; }),
 */
class BulkAction extends Action {}
