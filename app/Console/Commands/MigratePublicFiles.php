<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class MigratePublicFiles extends Command
{
    protected $signature = 'security:migrate-public-files
        {--with-database : Read the known media reference columns}
        {--apply : Copy files, update references, and archive public originals}
        {--restore= : Restore a completed batch by its identifier}';

    protected $description = 'Prépare ou exécute une migration réversible des médias publics connus';

    public function handle(): int
    {
        if (!$this->option('with-database')) {
            $this->error('Cette commande exige --with-database pour lire ou modifier les références.');

            return self::FAILURE;
        }

        if ($this->option('restore')) {
            return $this->restore((string) $this->option('restore'));
        }

        $candidates = $this->candidates();
        if (!$this->option('apply')) {
            $this->table(['Références', 'Ancien chemin', 'SHA-256', 'Cible privée'], array_map(
                fn (array $item) => [implode(', ', array_map(
                    fn (array $reference) => $reference['table'].':'.$reference['id'],
                    $item['references'],
                )), $item['source'], $item['sha256'] ?? 'fichier absent', $item['target'] ?? '—'],
                $candidates,
            ));
            $this->info(sprintf('Dry-run : %d référence(s) inspectée(s), aucun fichier ni enregistrement modifié.', count($candidates)));

            return self::SUCCESS;
        }

        return $this->apply($candidates);
    }

    /** @return list<array{source:string,sha256:?string,target:?string,archive:?string,references:list<array{table:string,id:int,column:string,old:string}>}> */
    private function candidates(): array
    {
        $items = [];
        foreach ([['users', 'photo'], ['conseils', 'image'], ['campagnes', 'image']] as [$table, $column]) {
            if (!Schema::hasTable($table) || !Schema::hasColumn($table, $column)) {
                continue;
            }

            foreach (DB::table($table)->select('id', $column)->whereNotNull($column)->cursor() as $row) {
                $old = (string) $row->{$column};
                $source = $this->publicRelativePath($old);
                if ($source === null) {
                    continue;
                }

                $disk = Storage::disk('public');
                $absolutePath = $disk->path($source);
                $hash = $disk->exists($source) && is_file($absolutePath) && !is_link($absolutePath)
                    ? hash_file('sha256', $absolutePath)
                    : false;
                $extension = strtolower(pathinfo($source, PATHINFO_EXTENSION));
                if (!preg_match('/^[a-z0-9]{1,8}$/', $extension)) {
                    $extension = 'bin';
                }

                if (!isset($items[$source])) {
                    $items[$source] = [
                        'source' => $source,
                        'sha256' => $hash === false ? null : $hash,
                        'target' => $hash === false ? null : 'private-media/'.$hash.'.'.$extension,
                        'archive' => null,
                        'references' => [],
                    ];
                } elseif ($items[$source]['sha256'] !== ($hash === false ? null : $hash)) {
                    $items[$source]['sha256'] = null;
                    $items[$source]['target'] = null;
                }
                $items[$source]['references'][] = [
                    'table' => $table,
                    'id' => (int) $row->id,
                    'column' => $column,
                    'old' => $old,
                ];
            }
        }

        $items = array_values($items);
        $targetsByHash = [];
        $existingTargets = [];
        foreach (Storage::disk('local')->allFiles('private-media') as $privatePath) {
            $absolutePath = Storage::disk('local')->path($privatePath);
            if (is_file($absolutePath) && !is_link($absolutePath)) {
                $existingTargets[hash_file('sha256', $absolutePath)] ??= $privatePath;
            }
        }
        foreach ($items as &$item) {
            if ($item['sha256'] === null) {
                continue;
            }
            $item['target'] = $targetsByHash[$item['sha256']]
                ??= ($existingTargets[$item['sha256']] ?? $item['target']);
        }
        unset($item);

        return $items;
    }

    private function apply(array $items): int
    {
        $missing = array_filter($items, fn (array $item) => $item['sha256'] === null);
        if ($missing !== []) {
            $this->error('Des fichiers référencés sont absents ou illisibles; aucune migration démarrée.');

            return self::FAILURE;
        }

        $batch = (string) str()->uuid();
        $manifestPath = 'private-file-migrations/'.$batch.'.json';
        $manifest = [
            'batch_id' => $batch,
            'created_at' => now()->toIso8601String(),
            'status' => 'in_progress',
            'entries' => $items,
        ];
        $this->saveManifest($manifestPath, $manifest);

        try {
            foreach ($manifest['entries'] as $index => $item) {
                $private = Storage::disk('local');
                $public = Storage::disk('public');
                $target = $item['target'];
                $private->makeDirectory(dirname($target));

                if ($private->exists($target)) {
                    if (hash_file('sha256', $private->path($target)) !== $item['sha256']) {
                        throw new RuntimeException('Collision de contenu dans le stockage privé.');
                    }
                } else {
                    $stream = $public->readStream($item['source']);
                    if ($stream === false) {
                        throw new RuntimeException('Lecture source impossible.');
                    }
                    try {
                        $private->put($target, $stream);
                    } finally {
                        if (is_resource($stream)) {
                            fclose($stream);
                        }
                    }
                    if (hash_file('sha256', $private->path($target)) !== $item['sha256']) {
                        throw new RuntimeException('Échec de vérification SHA-256 après copie.');
                    }
                }

                $archive = 'private-file-archive/'.$batch.'/'.$item['source'];
                $archiveAbsolutePath = $private->path($archive);
                File::ensureDirectoryExists(dirname($archiveAbsolutePath));
                if (!rename($public->path($item['source']), $archiveAbsolutePath)) {
                    throw new RuntimeException('Archivage hors webroot impossible; référence conservée.');
                }
                if (hash_file('sha256', $archiveAbsolutePath) !== $item['sha256']) {
                    rename($archiveAbsolutePath, $public->path($item['source']));
                    throw new RuntimeException('Échec de vérification SHA-256 de l’archive.');
                }

                try {
                    DB::transaction(function () use ($item, $target) {
                        foreach ($item['references'] as $reference) {
                            $updated = DB::table($reference['table'])
                                ->where('id', $reference['id'])
                                ->where($reference['column'], $reference['old'])
                                ->update([$reference['column'] => $target]);
                            if ($updated !== 1) {
                                throw new RuntimeException('La référence a changé pendant la migration.');
                            }
                        }
                    });
                } catch (Throwable $exception) {
                    rename($archiveAbsolutePath, $public->path($item['source']));
                    throw $exception;
                }

                $manifest['entries'][$index]['archive'] = $archive;
                $manifest['entries'][$index]['completed'] = true;
                $this->saveManifest($manifestPath, $manifest);
            }
        } catch (Throwable $exception) {
            $manifest['status'] = 'interrupted';
            $manifest['error'] = $exception::class;
            $this->saveManifest($manifestPath, $manifest);
            $this->error('Migration interrompue; un administrateur peut restaurer les éléments du batch indiqués par le manifeste privé.');

            return self::FAILURE;
        }

        $manifest['status'] = 'completed';
        $manifest['completed_at'] = now()->toIso8601String();
        $this->saveManifest($manifestPath, $manifest);
        Log::info('public-files.migration.completed', ['batch_id' => $batch, 'count' => count($items)]);
        $this->info('Migration terminée. Batch: '.$batch);
        $this->comment('Les originaux sont archivés hors webroot; aucune donnée n’a été supprimée.');

        return self::SUCCESS;
    }

    private function restore(string $batch): int
    {
        if (!preg_match('/^[0-9a-f-]{36}$/i', $batch)) {
            $this->error('Identifiant de batch invalide.');

            return self::FAILURE;
        }

        $manifestPath = 'private-file-migrations/'.$batch.'.json';
        $private = Storage::disk('local');
        if (!$private->exists($manifestPath)) {
            $this->error('Manifeste de migration introuvable.');

            return self::FAILURE;
        }

        $manifest = json_decode($private->get($manifestPath), true);
        if (!is_array($manifest) || !in_array($manifest['status'] ?? null, ['completed', 'interrupted'], true)) {
            $this->error('Seul un batch terminé ou interrompu peut être restauré.');

            return self::FAILURE;
        }

        foreach (array_reverse(array_keys($manifest['entries'])) as $index) {
            $item = $manifest['entries'][$index];
            if (!is_array($item)) {
                continue;
            }
            $archive = $item['archive'] ?? 'private-file-archive/'.$batch.'/'.$item['source'];
            $public = Storage::disk('public');
            $archiveExists = $private->exists($archive);
            $publicExists = $public->exists($item['source']);

            if (!$archiveExists && !$publicExists) {
                $this->error('Fichier source et archive absents; restauration arrêtée.');

                return self::FAILURE;
            }

            if ($publicExists && hash_file('sha256', $public->path($item['source'])) !== $item['sha256']) {
                $this->error('Le chemin public est occupé par un contenu différent; restauration arrêtée.');

                return self::FAILURE;
            }

            $referenceStates = [];
            foreach ($item['references'] as $reference) {
                $current = DB::table($reference['table'])
                    ->where('id', $reference['id'])
                    ->value($reference['column']);
                if ($current !== $item['target'] && $current !== $reference['old']) {
                    $this->error('Une référence a changé depuis la migration; restauration arrêtée.');

                    return self::FAILURE;
                }
                $referenceStates[] = [$reference, $current];
            }

            if ($archiveExists) {
                if ($publicExists) {
                    $this->error('Le fichier existe déjà dans public et dans l’archive; restauration arrêtée.');

                    return self::FAILURE;
                }
                $public->makeDirectory(dirname($item['source']));
                if (!rename($private->path($archive), $public->path($item['source']))) {
                    $this->error('Impossible de restaurer le fichier public.');

                    return self::FAILURE;
                }
            }

            try {
                DB::transaction(function () use ($referenceStates, $item) {
                    foreach ($referenceStates as [$reference, $current]) {
                        if ($current === $item['target']) {
                            $updated = DB::table($reference['table'])
                                ->where('id', $reference['id'])
                                ->where($reference['column'], $item['target'])
                                ->update([$reference['column'] => $reference['old']]);
                            if ($updated !== 1) {
                                throw new RuntimeException('La référence privée a changé depuis la migration.');
                            }
                        }
                    }
                });
            } catch (Throwable) {
                if ($archiveExists && is_file($public->path($item['source']))) {
                    File::ensureDirectoryExists(dirname($private->path($archive)));
                    rename($public->path($item['source']), $private->path($archive));
                }
                $this->error('La référence a changé; la restauration a été annulée.');

                return self::FAILURE;
            }

            $item['restored'] = true;
            $item['archive'] = $archive;
            $manifest['entries'][$index] = $item;
            $manifest['status'] = 'restoring';
            $this->saveManifest($manifestPath, $manifest);
        }

        $manifest['status'] = 'restored';
        $manifest['restored_at'] = now()->toIso8601String();
        $this->saveManifest($manifestPath, $manifest);
        Log::info('public-files.migration.restored', ['batch_id' => $batch]);
        $this->info('Batch restauré; copie privée conservée comme sauvegarde.');

        return self::SUCCESS;
    }

    private function publicRelativePath(string $reference): ?string
    {
        $path = parse_url($reference, PHP_URL_PATH) ?: $reference;
        $path = ltrim(str_replace('\\', '/', $path), '/');
        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, strlen('storage/'));
        }
        if ($path === ''
            || str_contains($path, '..')
            || str_starts_with($path, 'private-media/')
            || str_starts_with($path, 'profile-photos/')) {
            return null;
        }

        return $path;
    }

    private function saveManifest(string $path, array $manifest): void
    {
        Storage::disk('local')->put($path, json_encode($manifest, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    }
}
