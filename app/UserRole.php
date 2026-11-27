<?php

namespace App;

enum UserRole: string
{
    case Admin = 'admin';
    case Staff = 'staff';

    public function canManageAssets(): bool
    {
        return $this === self::Admin || $this === self::Staff;
    }

    public function canManageInventory(): bool
    {
        return $this === self::Admin || $this === self::Staff;
    }

    public function canManageProcurement(): bool
    {
        return $this === self::Admin || $this === self::Staff;
    }

    public function canApprovePurchaseRequests(): bool
    {
        return $this === self::Admin;
    }

    public function canExportReports(): bool
    {
        return $this === self::Admin;
    }

    public function canDeleteAssets(): bool
    {
        return $this === self::Admin;
    }

    public function canManageStaff(): bool
    {
        return $this === self::Admin;
    }

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Staff => 'Staff',
        };
    }
}
