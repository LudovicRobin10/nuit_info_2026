<?php

namespace App\EventSubscriber;

use App\Attribute\PageTokenReward;
use App\Service\TokenService;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;

final class PageTokenRewardSubscriber implements EventSubscriberInterface
{
    private const SESSION_KEY = 'page_token_rewards';

    public function __construct(private readonly TokenService $tokens)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::CONTROLLER => 'onController',
        ];
    }

    public function onController(ControllerEvent $event): void
    {
        $request = $event->getRequest();
        if (
            $event->getRequestType() !== HttpKernelInterface::MAIN_REQUEST
            || $request->getMethod() !== Request::METHOD_GET
        ) {
            return;
        }

        $reward = $event->getAttributes(PageTokenReward::class)[0] ?? null;
        $route = $request->attributes->get('_route');
        if (!$reward instanceof PageTokenReward || !is_string($route)) {
            return;
        }

        $session = $request->getSession();
        $claimedRoutes = $session->get(self::SESSION_KEY, []);
        if (!is_array($claimedRoutes)) {
            throw new \UnexpectedValueException('The page token reward session data is invalid.');
        }

        if (isset($claimedRoutes[$route])) {
            return;
        }

        $this->tokens->addTokens($reward->amount);
        $claimedRoutes[$route] = true;
        $session->set(self::SESSION_KEY, $claimedRoutes);
    }
}
