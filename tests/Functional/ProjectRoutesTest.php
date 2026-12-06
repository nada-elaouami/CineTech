<?php

namespace App\Tests\Functional;

use App\Entity\CineUniverse;
use App\Entity\Category;
use App\Entity\Movie;
use App\Entity\User;
use App\Repository\CineUniverseRepository;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ProjectRoutesTest extends WebTestCase
{
    private static ?int $movieId = null;
    private static ?int $categoryId = null;
    private static ?int $ownerId = null;
    private static ?int $otherUserId = null;
    private static ?int $adminId = null;
    private static ?int $universeId = null;

    public static function setUpBeforeClass(): void
    {
        $kernel = new \App\Kernel('test', true);
        $kernel->boot();
        $em = $kernel->getContainer()->get('doctrine')->getManager();
        $connectionParams = $em->getConnection()->getParams();
        $projectDirectory = realpath(dirname(__DIR__, 2));
        $varDirectory = dirname(__DIR__, 2).'/var';
        $varDirectoryIsSymlink = is_link($varDirectory);
        $databasePath = $varDirectory.'/cinetech_test.db';
        $databaseIsSymlink = is_link($databasePath);
        $canonicalVarDirectory = realpath($varDirectory);
        $canonicalDatabasePath = realpath($databasePath);

        if (false === $canonicalDatabasePath && false !== $canonicalVarDirectory && !$databaseIsSymlink) {
            // SQLite may not have created its file yet; its canonical location
            // is still unambiguous once the containing directory is resolved.
            $canonicalDatabasePath = $canonicalVarDirectory.'/cinetech_test.db';
        }

        $expectedDatabasePath = false !== $projectDirectory
            ? $projectDirectory.'/var/cinetech_test.db'
            : null;
        $databaseFileIsRegular = !file_exists($databasePath) || is_file($databasePath);

        if ('test' !== $kernel->getEnvironment()
            || 'pdo_sqlite' !== ($connectionParams['driver'] ?? null)
            || $varDirectoryIsSymlink
            || $databaseIsSymlink
            || false === $projectDirectory
            || false === $canonicalVarDirectory
            || $canonicalVarDirectory !== $projectDirectory.'/var'
            || !$databaseFileIsRegular
            || null === $expectedDatabasePath
            || $expectedDatabasePath !== $canonicalDatabasePath
            || $canonicalDatabasePath !== ($connectionParams['path'] ?? null)
        ) {
            $environment = $kernel->getEnvironment();
            $kernel->shutdown();

            throw new \RuntimeException(sprintf(
                'Refusing destructive test schema setup: expected APP_ENV=test and canonical SQLite database "%s" with non-symlink paths; got environment "%s", driver "%s", DBAL path "%s", canonical path "%s", var symlink "%s", database symlink "%s".',
                $expectedDatabasePath ?? 'unresolvable',
                $environment,
                $connectionParams['driver'] ?? 'unknown',
                $connectionParams['path'] ?? 'unknown',
                $canonicalDatabasePath ?? 'unresolvable',
                $varDirectoryIsSymlink ? 'yes' : 'no',
                $databaseIsSymlink ? 'yes' : 'no',
            ));
        }

        $tool = new SchemaTool($em);
        $tool->dropSchema($em->getMetadataFactory()->getAllMetadata());
        $tool->createSchema($em->getMetadataFactory()->getAllMetadata());
        $owner = (new User())->setEmail('owner@example.test');
        $other = (new User())->setEmail('other@example.test');
        $admin = (new User())->setEmail('admin@example.test')->setRoles(['ROLE_ADMIN']);
        $hash = password_hash('correct-horse-battery-staple', PASSWORD_BCRYPT, ['cost' => 4]);
        $owner->setPassword($hash);
        $other->setPassword($hash);
        $admin->setPassword($hash);
        $category = (new Category())->setName('Drama');
        $movie = (new Movie())->setTitle('Test Movie')->setDescription('A test film')->setDurationMinutes(120)->setReleaseDate(new \DateTimeImmutable('2000-01-01'))->setCategory($category);
        $secondMovie = (new Movie())->setTitle('Second Test Movie')->setDescription('Another test film')->setDurationMinutes(95)->setReleaseDate(new \DateTimeImmutable('2002-01-01'));
        $universe = (new CineUniverse())->setName('Public Universe')->setDescription("Visible description <script>alert('XSS')</script>")->setOwner($owner)->addMovie($movie)->addMovie($secondMovie);
        $em->persist($owner); $em->persist($other); $em->persist($admin); $em->persist($category); $em->persist($movie); $em->persist($secondMovie); $em->persist($universe); $em->flush();
        self::$movieId = $movie->getId(); self::$categoryId = $category->getId(); self::$ownerId = $owner->getId(); self::$otherUserId = $other->getId(); self::$adminId = $admin->getId(); self::$universeId = $universe->getId();
        $em->clear(); $kernel->shutdown();
    }

    public function testLegacyCatalogueAndMoviePagesReturn200(): void
    {
        $client = static::createClient();
        self::assertResponseIsSuccessfulAfterGet($client, '/legacy/rapport');
        self::assertResponseIsSuccessfulAfterGet($client, '/catalogue');
        self::assertResponseIsSuccessfulAfterGet($client, '/catalogue/'.self::$movieId);
    }

    public function testUnknownMovieReturns404(): void
    {
        $client = static::createClient(); $client->request('GET', '/catalogue/999999');
        self::assertResponseStatusCodeSame(404);
    }

    public function testCatalogueFiltersMoviesByCategory(): void
    {
        $client = static::createClient();
        $client->request('GET', '/catalogue?category='.self::$categoryId);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.film-card h3', 'Test Movie');
        self::assertSelectorTextNotContains('.film-card h3', 'Second Test Movie');
    }

    public function testLogoutInvalidatesSessionAndRedirectsHome(): void
    {
        $client = static::createClient();
        $client->loginUser($this->user(self::$ownerId));

        $crawler = $client->request('GET', '/');
        self::assertSelectorTextContains('nav', 'owner@example.test');
        $logoutForm = $crawler->selectButton('Déconnexion')->form();
        $client->submit($logoutForm);

        self::assertResponseRedirects('/');
        $client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextNotContains('nav', 'owner@example.test');
    }

    public function testCommunityUniverseQueryFetchesOwnerAndMoviesWithoutDuplicateRoots(): void
    {
        $client = static::createClient();
        $repository = static::getContainer()->get(CineUniverseRepository::class);
        $universes = $repository->findCommunityUniverses();

        self::assertCount(1, $universes);
        self::assertSame('owner@example.test', $universes[0]->getOwner()->getEmail());
        self::assertCount(2, $universes[0]->getMovies());
        $client->request('GET', '/univers');
        self::assertResponseIsSuccessful();
    }

    public function testOtherUserCannotEditOrDeleteUniverseAndGetDeleteIs405(): void
    {
        $client = static::createClient();
        $client->loginUser($this->user(self::$otherUserId));
        $client->request('GET', '/cine-universes/'.self::$universeId.'/modifier');
        self::assertResponseStatusCodeSame(403);
        $client->request('POST', '/cine-universes/'.self::$universeId.'/supprimer', ['_token' => 'invalid']);
        self::assertResponseStatusCodeSame(403);
        $client->request('GET', '/cine-universes/'.self::$universeId.'/supprimer');
        self::assertResponseStatusCodeSame(405);
    }

    public function testRegularUserIsForbiddenAndAdminCanCreateMovie(): void
    {
        $client = static::createClient(); $client->loginUser($this->user(self::$otherUserId));
        $client->request('GET', '/catalogue/nouveau'); self::assertResponseStatusCodeSame(403);
        $client->loginUser($this->user(self::$adminId));
        $client->request('GET', '/catalogue/nouveau'); self::assertResponseIsSuccessful();
    }

    public function testUniverseFormRejectsBlankDescription(): void
    {
        $client = static::createClient(); $client->loginUser($this->user(self::$ownerId));
        $crawler = $client->request('GET', '/cine-universes/nouveau');
        $form = $crawler->selectButton('Enregistrer')->form([
            'cine_universe[name]' => 'New Universe',
            'cine_universe[description]' => '',
        ]);
        $client->submit($form);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('#cine_universe_description_error1');
    }

    public function testOwnerCanCreateEditAndDeleteUniverse(): void
    {
        $client = static::createClient();
        $client->loginUser($this->user(self::$ownerId));

        $crawler = $client->request('GET', '/cine-universes/nouveau');
        self::assertResponseIsSuccessful();
        $form = $crawler->selectButton('Enregistrer l’univers')->form([
            'cine_universe[name]' => 'Universe CRUD Test',
            'cine_universe[description]' => 'Collection créée pendant le test fonctionnel.',
        ]);
        $client->submit($form);
        self::assertResponseRedirects();

        $universe = static::getContainer()->get('doctrine')->getRepository(CineUniverse::class)->findOneBy(['name' => 'Universe CRUD Test']);
        self::assertNotNull($universe);
        $universeId = $universe->getId();

        $crawler = $client->request('GET', '/cine-universes/'.$universeId.'/modifier');
        self::assertResponseIsSuccessful();
        $form = $crawler->selectButton('Enregistrer l’univers')->form([
            'cine_universe[name]' => 'Universe CRUD Updated',
            'cine_universe[description]' => 'Collection modifiée pendant le test fonctionnel.',
        ]);
        $client->submit($form);
        self::assertResponseRedirects('/cine-universes/'.$universeId);
        self::assertSame('Universe CRUD Updated', static::getContainer()->get('doctrine')->getRepository(CineUniverse::class)->find($universeId)?->getName());

        $crawler = $client->request('GET', '/cine-universes/'.$universeId);
        $form = $crawler->selectButton('Supprimer')->form();
        $client->submit($form);
        self::assertResponseRedirects('/cine-universes');
        self::assertNull(static::getContainer()->get('doctrine')->getRepository(CineUniverse::class)->find($universeId));
    }

    public function testReviewPostUsesTheAuthenticatedAuthorAndMovie(): void
    {
        $client = static::createClient(); $client->loginUser($this->user(self::$ownerId));
        $crawler = $client->request('GET', '/catalogue/'.self::$movieId);
        self::assertSelectorNotExists('[name="review[author]"]');
        $form = $crawler->selectButton('Publier')->form([
            'review[rating]' => '4',
            'review[comment]' => 'Un bon film.',
        ]);
        $client->submit($form);
        self::assertResponseRedirects('/catalogue/'.self::$movieId);
        $review = static::getContainer()->get('doctrine')->getRepository(\App\Entity\Review::class)->findOneBy(['comment' => 'Un bon film.']);
        self::assertNotNull($review);
        self::assertSame(self::$ownerId, $review->getAuthor()->getId());
        self::assertSame(self::$movieId, $review->getMovie()->getId());
    }

    public function testUniverseEscapesUserSuppliedText(): void
    {
        $client = static::createClient(); $client->request('GET', '/cine-universes/'.self::$universeId);
        self::assertResponseIsSuccessful();
        self::assertStringContainsString("&lt;script&gt;alert(&#039;XSS&#039;)&lt;/script&gt;", (string) $client->getResponse()->getContent());
        self::assertStringNotContainsString('<script>alert(\'XSS\')</script>', (string) $client->getResponse()->getContent());
    }

    private function user(?int $id): User
    {
        return static::getContainer()->get('doctrine')->getRepository(User::class)->find($id);
    }

    private static function assertResponseIsSuccessfulAfterGet($client, string $url): void
    {
        $client->request('GET', $url); self::assertResponseIsSuccessful();
    }
}
