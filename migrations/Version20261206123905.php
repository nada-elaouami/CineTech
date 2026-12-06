<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261206123905 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        $user = $schema->createTable('user');
        $user->addColumn('id', 'integer', ['autoincrement' => true]);
        $user->addColumn('email', 'string', ['length' => 180]);
        $user->addColumn('roles', 'json');
        $user->addColumn('password', 'string', ['length' => 255]);
        $user->setPrimaryKey(['id']);
        $user->addUniqueIndex(['email'], 'UNIQ_IDENTIFIER_EMAIL');

        $category = $schema->createTable('category');
        $category->addColumn('id', 'integer', ['autoincrement' => true]);
        $category->addColumn('name', 'string', ['length' => 100]);
        $category->setPrimaryKey(['id']);
        $category->addUniqueIndex(['name']);

        $movie = $schema->createTable('movie');
        $movie->addColumn('id', 'integer', ['autoincrement' => true]);
        $movie->addColumn('title', 'string', ['length' => 180]);
        $movie->addColumn('description', 'text', ['notnull' => false]);
        $movie->addColumn('release_date', 'date_immutable', ['notnull' => false]);
        $movie->addColumn('duration_minutes', 'integer', ['notnull' => false]);
        $movie->addColumn('tag', 'string', ['length' => 100, 'notnull' => false]);
        $movie->addColumn('category_id', 'integer', ['notnull' => false]);
        $movie->setPrimaryKey(['id']);
        $movie->addIndex(['category_id']);
        $movie->addForeignKeyConstraint('category', ['category_id'], ['id'], ['onDelete' => 'SET NULL']);

        $universe = $schema->createTable('cine_universe');
        $universe->addColumn('id', 'integer', ['autoincrement' => true]);
        $universe->addColumn('name', 'string', ['length' => 120]);
        $universe->addColumn('description', 'text');
        $universe->addColumn('created_at', 'datetime_immutable');
        $universe->addColumn('owner_id', 'integer');
        $universe->setPrimaryKey(['id']);
        $universe->addIndex(['owner_id']);
        $universe->addForeignKeyConstraint('user', ['owner_id'], ['id'], ['onDelete' => 'CASCADE']);

        $universeMovie = $schema->createTable('cine_universe_movie');
        $universeMovie->addColumn('cine_universe_id', 'integer');
        $universeMovie->addColumn('movie_id', 'integer');
        $universeMovie->setPrimaryKey(['cine_universe_id', 'movie_id']);
        $universeMovie->addIndex(['cine_universe_id']);
        $universeMovie->addIndex(['movie_id']);
        $universeMovie->addForeignKeyConstraint('cine_universe', ['cine_universe_id'], ['id'], ['onDelete' => 'CASCADE']);
        $universeMovie->addForeignKeyConstraint('movie', ['movie_id'], ['id'], ['onDelete' => 'CASCADE']);

        $review = $schema->createTable('review');
        $review->addColumn('id', 'integer', ['autoincrement' => true]);
        $review->addColumn('rating', 'integer');
        $review->addColumn('comment', 'text');
        $review->addColumn('created_at', 'datetime_immutable');
        $review->addColumn('movie_id', 'integer');
        $review->addColumn('author_id', 'integer');
        $review->setPrimaryKey(['id']);
        $review->addIndex(['movie_id']);
        $review->addIndex(['author_id']);
        $review->addForeignKeyConstraint('movie', ['movie_id'], ['id'], ['onDelete' => 'CASCADE']);
        $review->addForeignKeyConstraint('user', ['author_id'], ['id'], ['onDelete' => 'CASCADE']);

        $messages = $schema->createTable('messenger_messages');
        $messages->addColumn('id', 'integer', ['autoincrement' => true]);
        $messages->addColumn('body', 'text');
        $messages->addColumn('headers', 'text');
        $messages->addColumn('queue_name', 'string', ['length' => 190]);
        $messages->addColumn('created_at', 'datetime_immutable');
        $messages->addColumn('available_at', 'datetime_immutable');
        $messages->addColumn('delivered_at', 'datetime_immutable', ['notnull' => false]);
        $messages->setPrimaryKey(['id']);
        $messages->addIndex(['queue_name', 'available_at', 'delivered_at', 'id']);
    }

    public function down(Schema $schema): void
    {
        foreach (['messenger_messages', 'review', 'cine_universe_movie', 'cine_universe', 'movie', 'category', 'user'] as $table) {
            $schema->dropTable($table);
        }
    }
}
