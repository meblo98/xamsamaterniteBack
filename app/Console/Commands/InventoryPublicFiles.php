<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use FilesystemIterator;

class InventoryPublicFiles extends Command
{
    protected $signature = 'security:inventory-public-files {--with-database : Read only the known file-reference columns}';

    protected $description = 'Inventorie les fichiers publics sans les modifier';

    public function handle(): int
    {
        $references = $this->option('with-database')
            ? $this->databaseReferences()
            : null;

        $rows = [];
        foreach ($this->publicFiles() as $path => $absolutePath) {
            $hash = hash_file('sha256', $absolutePath);
            $matches = $references === null ? null : ($references[$path] ?? []);
            $rows[] = [
                $path,
                $this->classify($path),
                (string) filesize($absolutePath),
                $hash === false ? 'illisible' : $hash,
                $references === null
                    ? 'base non lue'
                    : ($matches === [] ? 'orphelin' : implode(', ', $matches)),
            ];
        }

        if ($references !== null) {
            $existingPaths = array_column($rows, 0);
            foreach ($references as $path => $matches) {
                if (!in_array($path, $existingPaths, true)) {
                    $rows[] = [$path, 'référence sans fichier', '0', 'absent', implode(', ', $matches)];
                }
            }
        }

        $this->table(['Chemin relatif', 'Catégorie', 'Octets', 'SHA-256', 'Références DB'], $rows);
        $this->info(sprintf('%d fichier(s) public(s) inventorié(s). Aucun fichier ni enregistrement modifié.', count($rows)));
        if ($references === null) {
            $this->comment('Références DB ignorées. Relancer avec --with-database dans un environnement autorisé pour les lire.');
        }

        return self::SUCCESS;
    }

    /** @return array<string, string> */
    private function publicFiles(): array
    {
        $files = [];
        $publicRoot = public_path();
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($publicRoot, FilesystemIterator::SKIP_DOTS),
        );

        foreach ($iterator as $file) {
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($publicRoot) + 1));
            if ($relative === 'storage' || str_starts_with($relative, 'storage/')) {
                continue;
            }
            if ($file->isFile() && !$file->isLink()) {
                $files['public/'.$relative] = $file->getPathname();
            }
        }

        foreach (Storage::disk('public')->allFiles() as $relative) {
            $absolutePath = Storage::disk('public')->path($relative);
            if (is_file($absolutePath)) {
                $files['storage/'.$relative] = $absolutePath;
            }
        }

        ksort($files);

        return $files;
    }

    /** @return array<string, list<string>> */
    private function databaseReferences(): array
    {
        $references = [];
        foreach ([
            'users' => 'photo',
            'conseils' => 'image',
            'campagnes' => 'image',
        ] as $table => $column) {
            if (!Schema::hasTable($table) || !Schema::hasColumn($table, $column)) {
                continue;
            }

            foreach (DB::table($table)->select('id', $column)->whereNotNull($column)->cursor() as $record) {
                $relative = $this->normalizeReference((string) $record->{$column});
                $publicPath = 'storage/'.$relative;
                $references[$publicPath][] = $table.':'.$record->id;
            }
        }

        return $references;
    }

    private function normalizeReference(string $reference): string
    {
        $reference = parse_url($reference, PHP_URL_PATH) ?: $reference;
        $reference = ltrim(str_replace('\\', '/', $reference), '/');

        return str_starts_with($reference, 'storage/')
            ? substr($reference, strlen('storage/'))
            : $reference;
    }

    private function classify(string $path): string
    {
        return match (true) {
            str_starts_with($path, 'storage/conseils/') => 'image conseil',
            str_starts_with($path, 'storage/campagnes/') => 'image campagne',
            str_starts_with($path, 'storage/photos/') => 'photo profil',
            str_starts_with($path, 'storage/documents/') => 'document utilisateur',
            str_starts_with($path, 'storage/') => 'autre stockage public',
            default => 'ressource publique applicative',
        };
    }
}
