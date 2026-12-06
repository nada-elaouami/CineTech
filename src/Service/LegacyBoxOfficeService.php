<?php

namespace App\Service;

final class LegacyBoxOfficeService
{
    public function badge(?string $tag): string
    {
        return $tag === null || trim($tag) === '' ? '[STANDARD]' : '['.strtoupper(trim($tag)).']';
    }

    /** @param list<int|null> $ratings */
    public function averageRating(array $ratings): float
    {
        $valid = array_values(array_filter($ratings, static fn (?int $rating): bool => $rating !== null));
        return $valid === [] ? 0.0 : array_sum($valid) / count($valid);
    }

    public function ticketPrice(float $basePrice, int $age, bool $subscriber): float
    {
        $price = $basePrice;
        if ($age < 18) { $price *= 0.75; }
        if ($age >= 65) { $price *= 0.75; }
        if ($subscriber) { $price *= 0.80; }
        return round($price, 2);
    }
}
