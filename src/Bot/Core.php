<?php
declare(strict_types=1);

namespace App\Bot;

/** Runs the feature handlers registered by src/core.php, in their discovered order. */
final class Core
{
    /** @param list<callable(UpdateContext, BotRuntime): bool> $features */
    public function __construct(
        private readonly array $features,
        private readonly BotRuntime $runtime,
    ) {}

    /** Returns true as soon as one feature claims and handles this update. */
    public function dispatch(UpdateContext $context): bool
    {
        foreach ($this->features as $feature) {
            if ($feature($context, $this->runtime) === true) {
                return true;
            }
        }

        return false;
    }
}
