<?php

namespace App\Tests\Service;

use App\Entity\AchatCarte;
use App\Entity\Carte;
use App\Entity\Categorie;
use App\Entity\Collection;
use App\Entity\TokenWallet;
use App\Entity\User;
use App\Repository\CollectionRepository;
use App\Repository\TokenWalletRepository;
use App\Service\CollectionService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class CollectionServiceTest extends TestCase
{
    public function testBuyingCardDebitsWalletAddsCardAndRecordsPurchase(): void
    {
        [$user, $carte] = $this->createUserAndCard(7);
        $wallet = $this->createWallet($user);
        $wallet->addTokens(20);
        $wallets = $this->createMock(TokenWalletRepository::class);
        $wallets->expects(self::once())
            ->method('findForUpdate')
            ->with($user->getUserIdentifier())
            ->willReturn($wallet);
        $collections = $this->createMock(CollectionRepository::class);
        $collections->expects(self::once())
            ->method('containsCard')
            ->with($user->getCollection(), $carte)
            ->willReturn(false);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())
            ->method('wrapInTransaction')
            ->willReturnCallback(static fn (callable $operation) => $operation());
        $entityManager->expects(self::once())
            ->method('persist')
            ->with(self::isInstanceOf(AchatCarte::class));

        $purchase = (new CollectionService($entityManager, $wallets, $collections))
            ->buyCard($user, $carte);

        self::assertSame(13, $wallet->getBalance());
        self::assertTrue($user->getCollection()->hasCarte($carte));
        self::assertSame(7, $purchase->getPrixJetons());
        self::assertSame($user, $purchase->getUser());
        self::assertSame($carte->getTitre(), $purchase->getCarteTitre());
    }

    public function testInsufficientBalanceDoesNotAddCardOrCreatePurchase(): void
    {
        [$user, $carte] = $this->createUserAndCard(7);
        $wallet = $this->createWallet($user);
        $wallet->addTokens(3);
        $wallets = $this->createStub(TokenWalletRepository::class);
        $wallets->method('findForUpdate')->willReturn($wallet);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())
            ->method('wrapInTransaction')
            ->willReturnCallback(static fn (callable $operation) => $operation());
        $entityManager->expects(self::never())->method('persist');
        $service = new CollectionService(
            $entityManager,
            $wallets,
            $this->createStub(CollectionRepository::class),
        );

        try {
            $service->buyCard($user, $carte);
            self::fail('Expected an insufficient-balance exception.');
        } catch (\DomainException $exception) {
            self::assertSame('Insufficient token balance.', $exception->getMessage());
        }

        self::assertSame(3, $wallet->getBalance());
        self::assertFalse($user->getCollection()->hasCarte($carte));
    }

    public function testAlreadyOwnedCardCannotBePurchasedAgain(): void
    {
        [$user, $carte] = $this->createUserAndCard(7);
        $user->getCollection()->addCarte($carte);
        $wallet = $this->createWallet($user);
        $wallet->addTokens(20);
        $wallets = $this->createStub(TokenWalletRepository::class);
        $wallets->method('findForUpdate')->willReturn($wallet);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())
            ->method('wrapInTransaction')
            ->willReturnCallback(static fn (callable $operation) => $operation());
        $entityManager->expects(self::never())->method('persist');
        $service = new CollectionService(
            $entityManager,
            $wallets,
            $this->createStub(CollectionRepository::class),
        );

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('This card is already in the collection.');
        $service->buyCard($user, $carte);
    }

    public function testZeroPriceCardCanBePurchasedWithoutWallet(): void
    {
        [$user, $carte] = $this->createUserAndCard(0);
        $wallets = $this->createMock(TokenWalletRepository::class);
        $wallets->expects(self::never())->method('findForUpdate');
        $collections = $this->createStub(CollectionRepository::class);
        $collections->method('containsCard')->willReturn(false);
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('wrapInTransaction')
            ->willReturnCallback(static fn (callable $operation) => $operation());

        $purchase = (new CollectionService($entityManager, $wallets, $collections))
            ->buyCard($user, $carte);

        self::assertSame(0, $purchase->getPrixJetons());
        self::assertTrue($user->getCollection()->hasCarte($carte));
    }

    /** @return array{User, Carte} */
    private function createUserAndCard(int $price): array
    {
        $user = new User('member@example.test');
        $carte = new Carte('Carte de test', 'Résumé', 'Description', 2026, new Categorie('Test'));
        $carte->setValeurJetons($price);

        return [$user, $carte];
    }

    private function createWallet(User $user): TokenWallet
    {
        $wallet = new TokenWallet();
        $user->setTokenWallet($wallet);

        return $wallet;
    }
}
