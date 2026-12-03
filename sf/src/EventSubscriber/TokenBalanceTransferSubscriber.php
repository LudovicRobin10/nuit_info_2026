<?php

namespace App\EventSubscriber;

use App\Entity\User;
use App\Service\TokenService;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

class TokenBalanceTransferSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly TokenService $tokens)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            LoginSuccessEvent::class => 'onLoginSuccess',
        ];
    }

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();
        if ($user instanceof User) {
            $this->tokens->transferSessionBalanceToUser($user);
        }
    }
}
