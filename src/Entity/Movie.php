<?php

namespace App\Entity;

use App\Repository\MovieRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: MovieRepository::class)]
class Movie
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;
    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 180)]
    private string $title = '';
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;
    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $releaseDate = null;
    #[ORM\Column(nullable: true)]
    #[Assert\Positive]
    private ?int $durationMinutes = null;
    #[ORM\Column(length: 100, nullable: true)]
    private ?string $tag = null;
    #[ORM\ManyToOne(inversedBy: 'movies')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Category $category = null;
    /** @var Collection<int, Review> */
    #[ORM\OneToMany(mappedBy: 'movie', targetEntity: Review::class, orphanRemoval: true)]
    private Collection $reviews;
    /** @var Collection<int, CineUniverse> */
    #[ORM\ManyToMany(targetEntity: CineUniverse::class, mappedBy: 'movies')]
    private Collection $universes;

    public function __construct() { $this->reviews = new ArrayCollection(); $this->universes = new ArrayCollection(); }
    public function getId(): ?int { return $this->id; }
    public function getTitle(): string { return $this->title; }
    public function setTitle(string $title): static { $this->title = $title; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): static { $this->description = $description; return $this; }
    public function getReleaseDate(): ?\DateTimeImmutable { return $this->releaseDate; }
    public function setReleaseDate(?\DateTimeImmutable $releaseDate): static { $this->releaseDate = $releaseDate; return $this; }
    public function getDurationMinutes(): ?int { return $this->durationMinutes; }
    public function setDurationMinutes(?int $durationMinutes): static { $this->durationMinutes = $durationMinutes; return $this; }
    public function getTag(): ?string { return $this->tag; }
    public function setTag(?string $tag): static { $this->tag = $tag; return $this; }
    public function getCategory(): ?Category { return $this->category; }
    public function setCategory(?Category $category): static { $this->category = $category; return $this; }
    /** @return Collection<int, Review> */
    public function getReviews(): Collection { return $this->reviews; }
    /** @return Collection<int, CineUniverse> */
    public function getUniverses(): Collection { return $this->universes; }
}
