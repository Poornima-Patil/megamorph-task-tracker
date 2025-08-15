<?php

namespace App\Enums;

enum TaskTemplateStatusEnum: int
{
    case Pending_Approval= 0;
    case Approved = 1;
    case Rejected = 2;
    case Inactive = 3;

    public function label(): string
    {
        return match($this) {
            self::Pending_Approval => 'Pending Approval',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::Inactive => 'Inactive',
        };
    }
}
