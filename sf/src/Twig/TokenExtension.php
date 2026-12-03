<?php

namespace App\Twig;

use App\Service\TokenService;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class TokenExtension extends AbstractExtension
{
    public function __construct(private readonly TokenService $tokens)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('token_balance', [$this->tokens, 'getBalance']),
        ];
    }
}
