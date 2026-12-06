<?php

namespace App\Entity;

use App\Repository\CineUniverseRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CineUniverseRepository::class)]
class CineUniverse
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;
    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    #[Assert\Length(min: 3, max: 120)]
    private string $name = '';
    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank]
    #[Assert\Length(max: 5000)]
    private string $description = '';
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $owner = null;
    /** @var Collection<int, Movie> */
    #[ORM\ManyToMany(targetEntity: Movie::class, inversedBy: 'universes')]
    #[ORM\JoinTable(name: 'cine_universe_movie')]
    private Collection $movies;
    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct() { $this->movies = new ArrayCollection(); $this->createdAt = new \DateTimeImmutable(); }
    public function getId(): ?int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): static { $this->name = $name; return $this; }
    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): static { $this->description = $description; return $this; }
    public function getOwner(): ?User { return $this->owner; }
    public function setOwner(User $owner): static { $this->owner = $owner; return $this; }
    /** @return Collection<int, Movie> */
    public function getMovies(): Collection { return $this->movies; }
    public function addMovie(Movie $movie): static { if (!$this->movies->contains($movie)) { $this->movies->add($movie); } return $this; }
    public function removeMovie(Movie $movie): static { $this->movies->removeElement($movie); return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
