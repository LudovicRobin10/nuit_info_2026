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
}
