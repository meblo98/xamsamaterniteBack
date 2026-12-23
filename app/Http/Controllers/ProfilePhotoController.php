<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ProfilePhotoController extends Controller
{
    public function show(Request $request, User $user): Response
    {
        $this->authorizePhotoAccess($request->user(), $user);

        [$diskName, $path] = $this->resolvePhotoPath($user->photo);
        $disk = Storage::disk($diskName);
        $absolutePath = $disk->path($path);
        $root = realpath($disk->path(''));
        $resolvedPath = realpath($absolutePath);

        abort_unless(
            $root !== false
                && $resolvedPath !== false
                && is_file($resolvedPath)
                && !is_link($absolutePath)
                && str_starts_with($resolvedPath, $root.DIRECTORY_SEPARATOR)
                && filesize($resolvedPath) > 0
                && filesize($resolvedPath) <= 2 * 1024 * 1024,
            Response::HTTP_NOT_FOUND,
        );

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($resolvedPath);
        abort_unless(in_array($mime, ['image/jpeg', 'image/png'], true), Response::HTTP_NOT_FOUND);

        $response = response()->file($resolvedPath, [
            'Content-Type' => $mime,
        ]);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    private function authorizePhotoAccess(User $actor, User $profile): void
    {
        if ($actor->is($profile) || $actor->hasRole('admin')) {
            return;
        }

        if ($patient = $profile->patiente) {
            Gate::forUser($actor)->authorize('view', $patient);

            return;
        }

        if ($midwife = $profile->sageFemme) {
            Gate::forUser($actor)->authorize('view', $midwife);

            return;
        }

        if ($communityWorker = $profile->badienGox) {
            Gate::forUser($actor)->authorize('view', $communityWorker);

            return;
        }

        abort(Response::HTTP_FORBIDDEN);
    }

    /** @return array{0: string, 1: string} */
    private function resolvePhotoPath(?string $storedPath): array
    {
        abort_unless(is_string($storedPath) && $storedPath !== '', Response::HTTP_NOT_FOUND);

        $path = parse_url($storedPath, PHP_URL_PATH);
        $path = is_string($path) ? $path : $storedPath;
        $path = ltrim(str_replace('\\', '/', $path), '/');
        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, strlen('storage/'));
        }

        $segments = explode('/', $path);
        abort_if(
            str_contains($path, "\0")
                || in_array('', $segments, true)
                || in_array('.', $segments, true)
                || in_array('..', $segments, true),
            Response::HTTP_NOT_FOUND,
        );

        if (str_starts_with($path, 'profile-photos/')) {
            return ['private', $path];
        }

        if (str_starts_with($path, 'private-media/')) {
            return ['local', $path];
        }

        if (str_starts_with($path, 'photos/')) {
            return ['public', $path];
        }

        abort(Response::HTTP_NOT_FOUND);
    }
}
