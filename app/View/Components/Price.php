<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Support\Rupiah;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Price extends Component
{
    public function __construct(
        public int $amount,
        public ?int $compareAt = null,
    ) {}

    public function formatted(): string
    {
        return Rupiah::format($this->amount);
    }

    public function formattedCompareAt(): ?string
    {
        if ($this->compareAt === null || $this->compareAt <= $this->amount) {
            return null;
        }

        return Rupiah::format($this->compareAt);
    }

    public function render(): View
    {
        return view('components.price');
    }
}
