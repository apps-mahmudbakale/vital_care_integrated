<?php

namespace App\Livewire\Dialysis\Concerns;

/**
 * Shared add/remove behaviour for the dialysis `rows[]` repeaters.
 * Each component supplies its own empty-row shape and validation/sync logic.
 */
trait ManagesSessionRows
{
    /** @var array<int, array<string, mixed>> */
    public array $rows = [];

    public function addRow(): void
    {
        $this->rows[] = $this->emptyRow();
    }

    public function removeRow(int $index): void
    {
        if (!array_key_exists($index, $this->rows)) {
            return;
        }

        unset($this->rows[$index]);
        $this->rows = array_values($this->rows);

        // Keep at least one editable row on screen.
        if ($this->rows === []) {
            $this->rows[] = $this->emptyRow();
        }
    }

    /** @return array<string, mixed> */
    abstract protected function emptyRow(): array;
}
