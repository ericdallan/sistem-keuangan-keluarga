<?php

namespace App\Enums;

enum TransactionStatus: string
{
    case Pending  = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending  => 'Pending',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
        };
    }

    /**
     * Badge visual config consumed by Blade components.
     *
     * @return array{bg: string, color: string, icon: string, label: string}
     */
    public function badge(): array
    {
        return match ($this) {
            self::Approved => [
                'bg'    => '#d1e7dd',
                'color' => '#0a5c36',
                'icon'  => 'bi-check-circle-fill',
                'label' => $this->label(),
            ],
            self::Rejected => [
                'bg'    => '#f8d7da',
                'color' => '#842029',
                'icon'  => 'bi-x-circle-fill',
                'label' => $this->label(),
            ],
            self::Pending => [
                'bg'    => '#fff3cd',
                'color' => '#664d03',
                'icon'  => 'bi-clock-fill',
                'label' => $this->label(),
            ],
        };
    }

    public static function badgeFor(string|self $status): array
    {
        $enum = $status instanceof self
            ? $status
            : (self::tryFrom($status) ?? self::Pending);

        return $enum->badge();
    }
}
