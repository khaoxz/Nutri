<?php

namespace App\Services;

use App\Models\WhatsAppLog;

final readonly class WhatsAppShareResult
{
    public function __construct(
        public string $mode,
        public string $status,
        public WhatsAppLog $log,
        public ?string $waUrl = null,
    ) {}

    public function isQuick(): bool
    {
        return $this->mode === 'quick';
    }
}
