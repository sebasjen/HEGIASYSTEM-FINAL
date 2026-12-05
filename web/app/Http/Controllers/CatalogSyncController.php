<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;

final class CatalogSyncController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        $exitCode = Artisan::call('catalog:sync-from-tidb');
        $output = trim(Artisan::output());

        if ($exitCode !== 0) {
            return redirect()
                ->route('home')
                ->with('sync_error', $output !== '' ? $output : 'No se pudo sincronizar el catálogo.');
        }

        return redirect()
            ->route('home')
            ->with('sync_status', 'Catálogo sincronizado correctamente desde TiDB.');
    }
}
