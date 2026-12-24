<?php

namespace App\Http\Controllers;

use App\Services\UserGuideService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class UserGuidePdfController extends Controller
{
    public function download(UserGuideService $service, string $role = 'all'): Response
    {
        abort_unless(in_array($role, ['all', 'admin', 'wife', 'child'], true), 404);

        $guides      = $service->getGuidesForPdf($role);
        $permissions = $service->getPermissionMatrix();

        $labelMap = [
            'all'   => 'Lengkap-Semua-Role',
            'admin' => 'Admin-Suami',
            'wife'  => 'User-Istri',
            'child' => 'User-Anak',
        ];

        $pdf = Pdf::loadView('exports.user-guide-pdf', [
            'guides'      => $guides,
            'permissions' => $permissions,
            'roleKey'     => $role,
            'generatedAt' => now()->translatedFormat('d F Y H:i'),
        ])->setPaper('a4', 'portrait');

        return $pdf->download("User-Guide-SKK-Digital_{$labelMap[$role]}.pdf");
    }
}
