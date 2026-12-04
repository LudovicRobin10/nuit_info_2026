<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Les pages HTML (et réponses JSON) dépendent de l'état de connexion (pseudo, jetons) :
 * on interdit leur mise en cache, sinon le bouton « Retour » du navigateur ressert
 * une page « connecté » après la déconnexion. Les fichiers statiques (css, js, images)
 * ne passent pas par Symfony et ne sont pas concernés.
 */
class NoCacheSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        // Priorité très basse : doit passer après l'écouteur de session, qui impose « private, max-age=0 ».
        return [KernelEvents::RESPONSE => ['onResponse', -2000]];
    }

    public function onResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $response = $event->getResponse();
        $type = (string) $response->headers->get('Content-Type', '');
        if (!str_starts_with($type, 'text/html') && !str_starts_with($type, 'application/json')) {
            return;
        }

        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');
    }
}
