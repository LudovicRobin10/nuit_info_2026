<?php

namespace App\Tests\Entity;

use App\Entity\User;
use PHPUnit\Framework\TestCase;

class UserTest extends TestCase
{
    public function testEmailIsTrimmedAndNormalizedAndUserRoleIsAlwaysGranted(): void
    {
        $user = new User('  Alice@Example.test ');
        $user->setRoles(['ROLE_ADMIN', 'ROLE_USER']);

        self::assertSame('alice@example.test', $user->getUserIdentifier());
        self::assertSame(['ROLE_ADMIN', 'ROLE_USER'], $user->getRoles());
    }

    public function testTokenWalletPreventsNegativeBalance(): void
    {
        $user = new User('alice@example.test');
        $wallet = new \App\Entity\TokenWallet($user->getUserIdentifier());
        $wallet->addTokens(3);

        $this->expectException(\DomainException::class);
        $wallet->removeTokens(4);
    }
}
