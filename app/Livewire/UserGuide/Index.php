<?php

namespace App\Livewire\UserGuide;

use App\Services\UserGuideService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('livewire.layout.app')]
#[Title('Panduan Pengguna')]
class Index extends Component
{
    public string $activeRole = 'admin';

    protected $queryString = [
        'activeRole' => ['except' => ''],
    ];

    public function mount(UserGuideService $service): void
    {
        if (! in_array($this->activeRole, ['admin', 'wife', 'child'], true)) {
            $this->activeRole = $service->resolveDefaultRoleKey(Auth::user());
        } elseif (! request()->has('activeRole')) {
            $this->activeRole = $service->resolveDefaultRoleKey(Auth::user());
        }
    }

    public function setRole(string $role): void
    {
        if (in_array($role, ['admin', 'wife', 'child'], true)) {
            $this->activeRole = $role;
            $label = match ($role) {
                'wife'  => 'User Guide — User (Istri)',
                'child' => 'User Guide — User (Anak)',
                default => 'User Guide — Admin (Suami)',
            };
            $this->dispatch('update-page-title', title: $label);
        }
    }

    public function render(UserGuideService $service)
    {
        $guides      = $service->getGuides();
        $activeGuide = $guides[$this->activeRole] ?? $guides['admin'];
        $permissions = $service->getPermissionMatrix();

        return view('livewire.user-guide.index', [
            'guides'      => $guides,
            'activeGuide' => $activeGuide,
            'permissions' => $permissions,
        ])->layout('livewire.layout.app', ['title' => 'User Guide — ' . $activeGuide['short_title']]);
    }
}
