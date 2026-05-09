<?php

namespace App\Repositories\Interfaces;

use App\Models\QRCode;

interface QRCodeRepositoryInterface
{
    public function store(array $data): QRCode;
    public function findByPayload(string $payload): ?QRCode;
    public function markAsUsed(string $id): bool;
    public function deactivateBySession(string $sessionId): void;
}