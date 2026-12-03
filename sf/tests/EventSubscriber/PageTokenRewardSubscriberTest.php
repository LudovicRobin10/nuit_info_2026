<?php

namespace App\Tests\EventSubscriber;

use App\Attribute\PageTokenReward;
use App\EventSubscriber\PageTokenRewardSubscriber;
use App\Service\TokenService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

class PageTokenRewardSubscriberTest extends TestCase
{
    public function testRewardsAnEligiblePageOnlyOncePerSession(): void
    {
        $tokens = $this->createMock(TokenService::class);
        $tokens->expects(self::once())
            ->method('addTokens')
            ->with(5);
        $subscriber = new PageTokenRewardSubscriber($tokens);
        $request = new Request();
        $request->attributes->set('_route', 'museum_page');
        $request->setSession(new Session(new MockArraySessionStorage()));
        $event = new ControllerEvent(
            $this->createStub(HttpKernelInterface::class),
            [new PageTokenRewardTestController(), 'museum'],
            $request,
            HttpKernelInterface::MAIN_REQUEST,
        );

        $subscriber->onController($event);
        $subscriber->onController($event);
    }

    public function testDoesNotRewardNonGetRequests(): void
    {
        $tokens = $this->createMock(TokenService::class);
        $tokens->expects(self::never())->method('addTokens');
        $subscriber = new PageTokenRewardSubscriber($tokens);
        $request = Request::create('/museum', Request::METHOD_POST);
        $request->attributes->set('_route', 'museum_page');
        $request->setSession(new Session(new MockArraySessionStorage()));
        $event = new ControllerEvent(
            $this->createStub(HttpKernelInterface::class),
            [new PageTokenRewardTestController(), 'museum'],
            $request,
            HttpKernelInterface::MAIN_REQUEST,
        );

        $subscriber->onController($event);
    }

    public function testRewardAmountMustBePositive(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new PageTokenReward(0);
    }
}

class PageTokenRewardTestController
{
    #[PageTokenReward(5)]
    public function museum(): void
    {
    }
}
