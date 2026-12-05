<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class SyncCatalogFromTidb extends Command
{
    protected $signature = 'catalog:sync-from-tidb {--dry-run : Show the import plan without changing local data}';

    protected $description = 'Import the active TiDB catalog and stock into the local HegiaStock database';

    public function handle(): int
    {
        $caPath = config('database.connections.tidb.ssl_ca');
        if (! is_string($caPath) || $caPath === '' || ! is_file($caPath)) {
            $this->error('The TiDB TLS CA certificate is missing or unreadable.');

            return self::FAILURE;
        }

        $sourceProducts = DB::connection('tidb')
            ->table('productos as p')
            ->leftJoin('categorias as c', 'c.id_categoria', '=', 'p.id_categoria')
            ->where('p.EstadoRegistro', 1)
            ->orderBy('p.id_producto')
            ->get([
                'p.id_producto as source_id',
                'p.nombre as name',
                'p.stock as stock',
                'p.unidad_medida as unit',
                'c.nombre as category',
            ]);

        if ($sourceProducts->isEmpty()) {
            $this->error('TiDB returned no active products; the local catalog was not changed.');

            return self::FAILURE;
        }

        $products = [];
        $sourceSkus = [];
        foreach ($sourceProducts as $sourceProduct) {
            $sourceId = filter_var($sourceProduct->source_id, FILTER_VALIDATE_INT);
            $stock = filter_var($sourceProduct->stock, FILTER_VALIDATE_INT);
            $name = trim((string) $sourceProduct->name);
            $unit = trim((string) $sourceProduct->unit);
            $category = trim((string) ($sourceProduct->category ?? ''));

            if (
                $sourceId === false
                || $sourceId < 1
                || $stock === false
                || $stock < 0
                || $name === ''
                || $unit === ''
                || $category === ''
            ) {
                throw new InvalidArgumentException(
                    'TiDB returned an active product with invalid catalog data.',
                );
            }

            $sku = sprintf('WEB-%04d', $sourceId);
            if (isset($sourceSkus[$sku])) {
                throw new InvalidArgumentException('TiDB returned duplicate product identifiers.');
            }

            $sourceSkus[$sku] = true;
            $products[] = [
                'sku' => $sku,
                'nombre_comercial' => $name,
                'cantidad_disponible' => $stock,
                'unit' => $unit,
                'category' => $category,
            ];
        }

        $skus = array_keys($sourceSkus);
        $local = DB::connection('mysql');
        $existingCount = $local->table('producto')->whereIn('sku', $skus)->count();
        $toArchiveCount = $local->table('producto')
            ->where('activo', 1)
            ->whereNotIn('sku', $skus)
            ->count();

        $this->line('Active TiDB products: '.count($products));
        $this->line('Local products to add: '.(count($products) - $existingCount));
        $this->line('Existing TiDB products to update: '.$existingCount);
        $this->line('Existing active local products to archive: '.$toArchiveCount);

        if ($this->option('dry-run')) {
            $this->info('Dry run complete; no local data was changed.');

            return self::SUCCESS;
        }

        $addedCount = 0;
        $updatedCount = 0;
        $archivedCount = 0;

        $local->transaction(function () use (
            $local,
            $products,
            $skus,
            &$addedCount,
            &$updatedCount,
            &$archivedCount,
        ): void {
            $categoryIds = [];
            foreach (array_unique(array_column($products, 'category')) as $categoryName) {
                $categoryId = $local->table('categoria')
                    ->where('nombre', $categoryName)
                    ->value('id_categoria');

                if ($categoryId === null) {
                    $categoryId = $local->table('categoria')->insertGetId([
                        'nombre' => $categoryName,
                        'descripcion' => null,
                        'activo' => 1,
                    ]);
                } else {
                    $local->table('categoria')
                        ->where('id_categoria', $categoryId)
                        ->update(['activo' => 1]);
                }

                $categoryIds[$categoryName] = (int) $categoryId;
            }

            $unitIds = [];
            foreach (array_unique(array_column($products, 'unit')) as $unitSymbol) {
                $unitId = $local->table('unidad_medida')
                    ->where('simbolo', $unitSymbol)
                    ->value('id_unidad');

                if ($unitId === null) {
                    $unitId = $local->table('unidad_medida')->insertGetId([
                        'simbolo' => $unitSymbol,
                        'descripcion' => null,
                    ]);
                }

                $unitIds[$unitSymbol] = (int) $unitId;
            }

            $archivedCount = $local->table('producto')
                ->where('activo', 1)
                ->whereNotIn('sku', $skus)
                ->update(['activo' => 0]);

            $local->table('categoria')
                ->whereNotIn('id_categoria', array_values($categoryIds))
                ->update(['activo' => 0]);

            foreach ($products as $product) {
                $exists = $local->table('producto')->where('sku', $product['sku'])->exists();
                $local->table('producto')->updateOrInsert(
                    ['sku' => $product['sku']],
                    [
                        'nombre_comercial' => $product['nombre_comercial'],
                        'id_categoria' => $categoryIds[$product['category']],
                        'id_unidad' => $unitIds[$product['unit']],
                        'cantidad_disponible' => $product['cantidad_disponible'],
                        'activo' => 1,
                    ],
                );

                if ($exists) {
                    $updatedCount++;
                } else {
                    $addedCount++;
                }
            }
        });

        $this->info(
            "Catalog imported: {$addedCount} added, {$updatedCount} updated, {$archivedCount} archived.",
        );
        $this->line('Old local records and their locations were preserved; imported products have no location assigned.');

        return self::SUCCESS;
    }
}
