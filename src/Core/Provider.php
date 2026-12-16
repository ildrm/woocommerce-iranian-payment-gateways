<?php

declare(strict_types=1);

namespace IranPaymentGateways\Core;

final readonly class Provider
{
    public function __construct(
        public string $id,
        private string $englishName,
        private string $persianName,
        private string $englishBlocker,
        private string $persianBlocker,
        public ?string $documentation,
    ) {
    }

    public function name(): string
    {
        return get_locale() === 'fa_IR' ? $this->persianName : $this->englishName;
    }

    public function blocker(): string
    {
        return get_locale() === 'fa_IR' ? $this->persianBlocker : $this->englishBlocker;
    }
}
