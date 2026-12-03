<?php

namespace App\Tests\Entity;

use App\Entity\Collection;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

class CollectionTest extends TestCase
{
    public function testEveryNewUserHasTheirOwnCollection(): void
    {
        $user = new User('alice@example.test');
        $collection = $user->getCollection();

        self::assertInstanceOf(Collection::class, $collection);
        self::assertSame($user, $collection->getUser());
    }

    public function testCardsCanBeAddedAndRemovedWithoutDuplicates(): void
    {
        $collection = (new User('alice@example.test'))->getCollection();
        $card = new \App\Entity\Carte('Titre', 'Résumé', 'Description', 2026, new \App\Entity\Categorie('Test'));

        self::assertTrue($collection->addCarte($card));
        self::assertFalse($collection->addCarte($card));
        self::assertTrue($collection->hasCarte($card));
        self::assertTrue($collection->removeCarte($card));
        self::assertFalse($collection->removeCarte($card));
    }
}
