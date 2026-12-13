<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasLabel
{
    /** Full access, including visitors and users. */
    case Admin = 'admin';

    /** Blog posts only. */
    case Editor = 'editor';

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }
}
