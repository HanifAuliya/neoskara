<?php

declare(strict_types=1);

namespace App\Enums;

enum SubscriberSource: string
{
    case Register = 'register';
    case Newsletter = 'newsletter';
    case Admin = 'admin';

    public function label(): string
    {
        return __('admin.subscribers.source.'.$this->value);
    }
}
