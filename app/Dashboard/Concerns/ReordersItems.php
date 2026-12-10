<?php

namespace App\Dashboard\Concerns;

/**
 * For Livewire components with a <x-data-display.sortable-list>: move an
 * item inside an ordered list of ids, then tell the user what happened
 * and keep keyboard focus on the moved item.
 *
 *   public function reorder(string $item, int $position): void
 *   {
 *       $this->order = $this->moveItem($this->order, $item, $position);
 *       $this->moved($this->titles[$item], $position, count($this->order), "sortable-$item");
 *   }
 *
 * Needs InteractsWithFocus as well.
 */
trait ReordersItems
{
    /**
     * @param  list<int|string>  $ids
     * @return list<int|string>
     */
    protected function moveItem(array $ids, int|string $item, int $position): array
    {
        $index = array_search((string) $item, array_map('strval', $ids), true);

        if ($index === false) {
            return array_values($ids);
        }

        $moving = $ids[$index];
        array_splice($ids, $index, 1);
        array_splice($ids, max(0, min($position, count($ids))), 0, [$moving]);

        return array_values($ids);
    }

    protected function moved(string $label, int $position, int $count, string $focusId): void
    {
        $this->announce(__('dashboard.data.moved', ['label' => $label, 'position' => $position + 1, 'count' => $count]));
        $this->focusOn($focusId);
    }
}
