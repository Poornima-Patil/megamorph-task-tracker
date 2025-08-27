<?php

namespace App\Enums;

enum TaskStatusEnum: int
{
    case Pending = 0;
    case Completed = 1;
    case Delayed = 2;
    case Missed = 3;
    case Reassigned = 4;
    case Assigned = 5;
    case Cancelled = 6;
    case Overdue = 7;
    case InProgress = 8;
    case NotStarted = 9;
    case OnHold = 10;
    case Approved = 11;
    case Rejected = 12;
    case ApprovalPending = 13;
    case Finished   = 14;

    case UPDATE_RENEWAL = 15;

    case INFOREQUESTED = 16;

    case INFOPROVIDED = 17;
    case CompletedOntime = 18;



    public function getStringValue(): string
    {
        return match ($this) {
            self::Pending => 'pending',
            self::Completed => 'completed',
            self::Delayed => 'delayed',
            self::Missed => 'missed',
            self::Reassigned => 'reassigned',
            self::Assigned => 'assigned',
            self::Cancelled => 'cancelled',
            self::Overdue => 'overdue',
            self::InProgress => 'in_progress',
            self::NotStarted => 'not_started',
            self::OnHold => 'on_hold',
            self::Approved => 'approved',
            self::Rejected => 'rejected',
            self::ApprovalPending => 'approval_pending',
            self::Finished => 'finished',
            self::UPDATE_RENEWAL => 'update_renewal',
            self::INFOREQUESTED => 'info_requested',
            self::INFOPROVIDED => 'info_provided',
            self::CompletedOntime => 'completed_on_time',
        };
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Completed => 'Completed',
            self::Delayed => 'Delayed',
            self::Missed => 'Missed',
            self::Reassigned => 'Reassigned',
            self::Assigned => 'Assigned',
            self::Cancelled => 'Cancelled',
            self::Overdue => 'Overdue',
            self::InProgress => 'In Progress',
            self::NotStarted => 'Not Started',
            self::OnHold => 'On Hold',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::ApprovalPending => 'Approval Pending',
            self::Finished => 'Finished',
            self::UPDATE_RENEWAL => 'Update Renewal',
            self::INFOREQUESTED => 'Info Requested',
            self::INFOPROVIDED => 'Info Provided',
            self::CompletedOntime => 'Completed On Time',
        };
    }

    public static function getStringValues(): array
    {
        return array_map(fn($case) => $case->getStringValue(), self::cases());
    }

    public static function fromString(string $value): ?self
    {
        foreach (self::cases() as $case) {
            if ($case->getStringValue() === $value) {
                return $case;
            }
        }
        return null;
    }

    public static function options(): array
    {
        return [
            self::Pending->value => 'Pending',
            self::Completed->value => 'Completed',
            self::Delayed->value => 'Delayed',
            self::Missed->value => 'Missed',
            self::Reassigned->value => 'Reassigned',
            self::Assigned->value => 'Assigned',
            self::Cancelled->value => 'Cancelled',
            self::Overdue->value => 'Overdue',
            self::InProgress->value => 'In Progress',
            self::NotStarted->value => 'Not Started',
            self::OnHold->value => 'On Hold',
            self::Approved->value => 'Approved',
            self::Rejected->value => 'Rejected',
            self::ApprovalPending->value => 'Approval Pending',
            self::Finished->value => 'Finished',
            self::UPDATE_RENEWAL->value => 'Update Renewal',
            self::INFOREQUESTED->value => 'Info Requested',
            self::INFOPROVIDED->value => 'Info Provided',
            self::CompletedOntime->value => 'Completed On Time',
        ];
    }

    public static function stringOptions(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->getStringValue()] = $case->getLabel();
        }
        return $options;
    }

    public static function labels(): array
    {
        return [
            self::Pending->name => 'Pending',
            self::Completed->name => 'Completed',
            self::Delayed->name => 'Delayed',
            self::Missed->name => 'Missed',
            self::Reassigned->name => 'Reassigned',
            self::Assigned->name => 'Assigned',
            self::Cancelled->name => 'Cancelled',
            self::Overdue->name => 'Overdue',
            self::InProgress->name => 'In Progress',
            self::NotStarted->name => 'Not Started',
            self::OnHold->name => 'On Hold',
            self::Approved->name => 'Approved',
            self::Rejected->name => 'Rejected',
            self::ApprovalPending->name => 'Approval Pending',
            self::Finished->name => 'Finished',
            self::UPDATE_RENEWAL->name => 'Update Renewal',
            self::INFOREQUESTED->name => 'Info Requested',
            self::INFOPROVIDED->name => 'Info Provided',
            self::CompletedOntime->name => 'Completed On Time',
        ];
    }

    // Role-based options for Filament
    public static function getOptionsForRole(string $role): array
    {
        return match ($role) {
            'Super Admin' => self::options(), // ✅ This already returns integer keys
            'Manager' => [
                self::Reassigned->value => self::Reassigned->getLabel(),        // ✅ Use ->value for integer
                self::Cancelled->value => self::Cancelled->getLabel(),          // ✅ Use ->value for integer
                self::Approved->value => self::Approved->getLabel(),            // ✅ Use ->value for integer
                self::Completed->value => self::Completed->getLabel(),          // ✅ Use ->value for integer
                self::InProgress->value => self::InProgress->getLabel(),        // ✅ Use ->value for integer
                self::OnHold->value => self::OnHold->getLabel(),                // ✅ Use ->value for integer
                self::Rejected->value => self::Rejected->getLabel(),
                self::UPDATE_RENEWAL->value => self::UPDATE_RENEWAL->getLabel(), // ✅ Use ->value for integer
                self::INFOREQUESTED->value => self::INFOREQUESTED->getLabel(), // ✅ Use ->value for integer
            ],
            'Employee' => [
                self::InProgress->value => self::InProgress->getLabel(),        // ✅ Use ->value for integer
                self::OnHold->value => self::OnHold->getLabel(),                // ✅ Use ->value for integer
                self::Completed->value => self::Completed->getLabel(),
                // self::INFOPROVIDED->value => self::INFOPROVIDED->getLabel()    // ✅ Use ->value for integer
            ],
            default => []
        };
    }
}
