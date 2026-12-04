<?php

namespace App\Http\Controllers\Eo\Concerns;

/** Every EO controller resolves its tenant here, so isolation lives in one place. */
trait OwnsRecords
{
    protected function eoId(): int
    {
        $id = auth()->user()?->ownerEoId();
        abort_unless($id, 403);

        return $id;
    }

    /** Foreign or platform-owned records look like they do not exist (404, not 403). */
    protected function authorizeOwner(?int $recordEoId): void
    {
        abort_unless($recordEoId !== null && $recordEoId === $this->eoId(), 404);
    }
}
