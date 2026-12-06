<?php

namespace App\Tests\Service;

use App\Entity\CineUniverse;
use App\Entity\Movie;
use App\Service\CineUniverseService;
use PHPUnit\Framework\TestCase;

final class CineUniverseServiceTest extends TestCase
{
    public function testDurationAndChronologicalOrder(): void
    {
        $universe = (new CineUniverse())
            ->addMovie((new Movie())->setTitle('Future')->setDurationMinutes(90)->setReleaseDate(new \DateTimeImmutable('2005-01-01')))
            ->addMovie((new Movie())->setTitle('First')->setDurationMinutes(110)->setReleaseDate(new \DateTimeImmutable('1999-01-01')))
            ->addMovie((new Movie())->setTitle('Unknown date')->setDurationMinutes(null));
        $service = new CineUniverseService();
        self::assertSame(200, $service->totalDuration($universe));
        self::assertSame(['First', 'Future', 'Unknown date'], array_map(static fn (Movie $movie) => $movie->getTitle(), $service->chronologicalOrder($universe)));
    }
}
