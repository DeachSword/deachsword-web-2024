<?php
declare (strict_types = 1);

namespace App\Interfaces;

interface SessionVerificationInterface
{
    public static function findForVerification(string $id): ?static;

    public function getKey();
    public function getKeyForEvent(): string;
    public function isVerified(): bool;
    public function markVerified(): void;
    public function userId(): ?int;
}
