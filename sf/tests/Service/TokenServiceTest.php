<?php

namespace App\Tests\Service;

use App\Entity\TokenWallet;
use App\Repository\TokenWalletRepository;
use App\Service\TokenService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Security\Core\User\UserInterface;

class TokenServiceTest extends TestCase
{
    public function testAnonymousBalanceIsStoredInSession(): void
    {
        $service = $this->createService();

        self::assertSame(5, $service->addTokens(5));
        self::assertSame(5, $service->getBalance());
        self::assertSame(2, $service->removeTokens(3));
    }

    public function testRemovingMoreTokensThanAvailableIsRejected(): void
    {
        $service = $this->createService();
        $service->addTokens(2);

        $this->expectException(\DomainException::class);
        $service->removeTokens(3);
    }

    public function testAuthenticatedBalanceIsStoredInWallet(): void
    {
        $user = new class implements UserInterface {
            public function getRoles(): array
            {
                return ['ROLE_USER'];
            }

            public function eraseCredentials(): void
            {
            }

            public function getUserIdentifier(): string
            {
                return 'member@example.test';
            }
        };
        $wallet = new TokenWallet($user->getUserIdentifier());
        $wallet->addTokens(4);
        $wallets = $this->createMock(TokenWalletRepository::class);
        $wallets->expects(self::exactly(2))
            ->method('find')
            ->with($user->getUserIdentifier())
            ->willReturn($wallet);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('flush');

        $service = $this->createService($user, $wallets, $entityManager);

        self::assertSame(6, $service->addTokens(2));
        self::assertSame(6, $service->getBalance());
    }

    private function createService(
        ?UserInterface $user = null,
        ?TokenWalletRepository $wallets = null,
        ?EntityManagerInterface $entityManager = null,
    ): TokenService {
        $security = new class($user) extends Security {
            public function __construct(private readonly ?UserInterface $user)
            {
            }

            public function getUser(): ?UserInterface
            {
                return $this->user;
            }
        };

        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));
        $requestStack = new RequestStack();
        $requestStack->push($request);

        return new TokenService(
            $security,
            $requestStack,
            $wallets ?? $this->createStub(TokenWalletRepository::class),
            $entityManager ?? $this->createStub(EntityManagerInterface::class),
        );
    }
}
