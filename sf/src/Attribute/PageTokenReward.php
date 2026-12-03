<?php

namespace App\Attribute;

#[\Attribute(\Attribute::TARGET_METHOD)]
final class PageTokenReward
{
    /*
     * USAGE :

     use App\Attribute\PageTokenReward;

     #[PageTokenReward(5)]


     */
    public function __construct(public readonly int $amount)
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('A page token reward must be greater than zero.');
        }
    }
}
