<?php

namespace App\Helpers;

class BadgeHelper
{
    /**
     * Get badge classes for account tier
     */
    public static function tierBadgeClass(string $tier): string
    {
        return match ($tier) {
            'VIP' => 'bg-purple-100 text-purple-800',
            'Premium' => 'bg-blue-100 text-blue-800',
            'Standard' => 'bg-green-100 text-green-800',
            default => 'bg-gray-100 text-gray-800',
        };
    }

    /**
     * Get badge classes for transaction type
     */
    public static function transactionTypeBadgeClass(bool $isLarge): string
    {
        return $isLarge
            ? 'bg-orange-100 text-orange-800'
            : 'bg-gray-100 text-gray-800';
    }

    /**
     * Get transaction type label
     */
    public static function transactionTypeLabel(bool $isLarge): string
    {
        return $isLarge ? 'Large' : 'Regular';
    }
}
