<?php

namespace App\Tests\Service;

use App\Entity\TokenWallet;
use App\Entity\User;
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
        $user = new User('member@example.test');
        $wallet = new TokenWallet();
        $user->setTokenWallet($wallet);
        $wallet->addTokens(4);
        $wallets = $this->createMock(TokenWalletRepository::class);
        $wallets->expects(self::once())
            ->method('findForUserIdentifier')
            ->with($user->getUserIdentifier())
            ->willReturn($wallet);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('flush');

        $service = $this->createService($user, $wallets, $entityManager);

        self::assertSame(6, $service->addTokens(2));
        self::assertSame(6, $service->getBalance());
    }

    public function testSessionBalanceIsMergedIntoExistingWalletAndRemovedAfterTransfer(): void
    {
        $user = new User('member@example.test');
        $wallet = new TokenWallet();
        $wallet->addTokens(4);
        $wallets = $this->createMock(TokenWalletRepository::class);
        $wallets->expects(self::once())
            ->method('findForUpdate')
            ->with($user->getUserIdentifier())
            ->willReturn($wallet);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())
            ->method('wrapInTransaction')
            ->willReturnCallback(static fn (callable $operation) => $operation());
        $session = $this->createSessionWithBalance(6);
        $service = $this->createService($user, $wallets, $entityManager, $session);

        $service->transferSessionBalanceToUser($user);

        self::assertSame(10, $wallet->getBalance());
        self::assertSame($wallet, $user->getTokenWallet());
        self::assertFalse($session->has('token_balance'));
    }

    public function testTransferCreatesWalletWhenUserDoesNotHaveOne(): void
    {
        $user = new User('member@example.test');
        $wallets = $this->createMock(TokenWalletRepository::class);
        $wallets->expects(self::once())
            ->method('findForUpdate')
            ->with($user->getUserIdentifier())
            ->willReturn(null);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())
            ->method('wrapInTransaction')
            ->willReturnCallback(static fn (callable $operation) => $operation());
        $entityManager->expects(self::once())
            ->method('persist')
            ->with(self::isInstanceOf(TokenWallet::class));
        $session = $this->createSessionWithBalance(6);
        $service = $this->createService($user, $wallets, $entityManager, $session);

        $service->transferSessionBalanceToUser($user);

        self::assertSame(6, $user->getTokenWallet()?->getBalance());
        self::assertFalse($session->has('token_balance'));
    }

    public function testEmptySessionBalanceDoesNotCreateAWallet(): void
    {
        $user = new User('member@example.test');
        $wallets = $this->createMock(TokenWalletRepository::class);
        $wallets->expects(self::never())->method('findForUpdate');
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('wrapInTransaction');
        $session = $this->createSessionWithBalance(0);
        $service = $this->createService($user, $wallets, $entityManager, $session);

        $service->transferSessionBalanceToUser($user);

        self::assertNull($user->getTokenWallet());
        self::assertSame(0, $session->get('token_balance'));
    }

    public function testSessionBalanceIsKeptWhenTransferFails(): void
    {
        $user = new User('member@example.test');
        $wallets = $this->createMock(TokenWalletRepository::class);
        $wallets->expects(self::once())
            ->method('findForUpdate')
            ->with($user->getUserIdentifier())
            ->willReturn(null);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())
            ->method('wrapInTransaction')
            ->willReturnCallback(static function (callable $operation): mixed {
                $operation();
                throw new \RuntimeException('Database unavailable.');
            });
        $entityManager->expects(self::once())
            ->method('persist')
            ->with(self::isInstanceOf(TokenWallet::class));
        $session = $this->createSessionWithBalance(6);
        $service = $this->createService($user, $wallets, $entityManager, $session);

        try {
            $service->transferSessionBalanceToUser($user);
            self::fail('Expected the transaction failure to be propagated.');
        } catch (\RuntimeException $exception) {
            self::assertSame('Database unavailable.', $exception->getMessage());
        }

        self::assertSame(6, $session->get('token_balance'));
    }

    private function createService(
        ?UserInterface $user = null,
        ?TokenWalletRepository $wallets = null,
        ?EntityManagerInterface $entityManager = null,
        ?Session $session = null,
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
        $request->setSession($session ?? new Session(new MockArraySessionStorage()));
        $requestStack = new RequestStack();
        $requestStack->push($request);

        return new TokenService(
            $security,
            $requestStack,
            $wallets ?? $this->createStub(TokenWalletRepository::class),
            $entityManager ?? $this->createStub(EntityManagerInterface::class),
        );
    }

    private function createSessionWithBalance(int $balance): Session
    {
        $session = new Session(new MockArraySessionStorage());
        $session->set('token_balance', $balance);

        return $session;
    }
}
