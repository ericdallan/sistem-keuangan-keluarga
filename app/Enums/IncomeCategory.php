<?php

namespace App\Enums;

enum IncomeCategory: string
{
    case Salary      = 'salary';
    case Bonus       = 'bonus';
    case FundRequest = 'fund_request';
    case Other       = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Salary      => 'Gaji',
            self::Bonus       => 'Bonus',
            self::FundRequest => 'Pengajuan Dana',
            self::Other       => 'Lainnya',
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
            self::Salary      => ['bg' => '#d1e7dd', 'color' => '#0a5c36', 'icon' => 'bi-briefcase', 'label' => $this->label()],
            self::Bonus       => ['bg' => '#fff3cd', 'color' => '#856404', 'icon' => 'bi-star', 'label' => $this->label()],
            self::FundRequest => ['bg' => '#cff4fc', 'color' => '#055160', 'icon' => 'bi-cash-coin', 'label' => $this->label()],
            self::Other       => ['bg' => '#e2e3e5', 'color' => '#383d41', 'icon' => 'bi-tag', 'label' => $this->label()],
        };
    }

    public static function badgeFor(string|self $category): array
    {
        $enum = $category instanceof self
            ? $category
            : (self::tryFrom($category) ?? self::Other);

        return $enum->badge();
    }
}
