<?php

namespace App\Service;

use App\Entity\CineUniverse;

final class CineUniverseService
{
    public function totalDuration(CineUniverse $universe): int
    {
        $minutes = 0;
        foreach ($universe->getMovies() as $movie) {
            $minutes += $movie->getDurationMinutes() ?? 0;
        }
        return $minutes;
    }

    /** @return list<\App\Entity\Movie> */
    public function chronologicalOrder(CineUniverse $universe): array
    {
        $movies = $universe->getMovies()->toArray();
        usort($movies, static function ($a, $b): int {
            $aDate = $a->getReleaseDate()?->format('Y-m-d') ?? '9999-12-31';
            $bDate = $b->getReleaseDate()?->format('Y-m-d') ?? '9999-12-31';
            return [$aDate, $a->getTitle()] <=> [$bDate, $b->getTitle()];
        });
        return $movies;
    }
}
