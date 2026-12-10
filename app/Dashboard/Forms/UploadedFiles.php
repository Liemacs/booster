<?php

namespace App\Dashboard\Forms;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Number;
use Illuminate\View\ComponentAttributeBag;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * The file list of <x-forms.file-upload> / <x-forms.image-upload>: what
 * the component was given, as rows it can show.
 *
 *   - Livewire temporary uploads (this session) — removed through Livewire;
 *   - classic UploadedFile objects;
 *   - files stored earlier, as arrays: ['id' => 7, 'name' => 'offer.pdf',
 *     'size' => 48213, 'url' => …(optional image preview), 'mime' => …] —
 *     removed by the component's own method (the `remove` prop).
 */
final class UploadedFiles
{
    /**
     * @return list<array{id: string, name: string, size: string, temporary: bool, preview: ?string, icon: string}>
     */
    public static function rows(mixed $files): array
    {
        $files = match (true) {
            $files === null => [],
            is_iterable($files) && ! is_array($files) && ! $files instanceof UploadedFile => iterator_to_array($files),
            is_array($files) && self::isStoredFile($files) => [$files],
            is_array($files) => $files,
            default => [$files],
        };

        return array_values(array_filter(array_map(self::row(...), $files)));
    }

    /**
     * Root attributes of the upload components (resources/js/forms/file-drop.js):
     * limits, translated messages and Livewire's upload events. Built here, not
     * with @if in the markup: inside a Livewire render, Blade conditionals get
     * morph markers that would land in the middle of the tag.
     */
    public static function attributes(?string $model, ?string $accept, ?int $maxSize, ?int $maxFiles, int $count, ?string $remove): ComponentAttributeBag
    {
        return new ComponentAttributeBag(array_filter([
            'data-model' => $model,
            'data-count' => (string) $count,
            'data-accept' => $accept,
            'data-max-size' => $maxSize,
            'data-max-files' => $maxFiles,
            'data-remove' => $remove,
            'data-wrong-type' => __('dashboard.forms.upload.wrong_type', ['name' => ':name']),
            'data-too-large' => __('dashboard.forms.upload.too_large', ['name' => ':name', 'size' => ':size']),
            'data-too-many' => __('dashboard.forms.upload.too_many', ['count' => ':count']),
            'data-uploaded' => __('dashboard.forms.upload.uploaded'),
            'x-on:change.capture' => 'filterPicked($event)',
            'x-on:livewire-upload-start' => 'uploadStarted',
            'x-on:livewire-upload-progress' => 'uploadProgress($event)',
            'x-on:livewire-upload-finish' => 'uploadFinished',
            'x-on:livewire-upload-error' => 'uploadFailed',
            'x-on:livewire-upload-cancel' => 'uploadCancelled',
        ], fn ($value) => $value !== null && $value !== ''));
    }

    private static function row(mixed $file): ?array
    {
        if ($file instanceof TemporaryUploadedFile) {
            return self::make(
                id: $file->getFilename(),
                name: $file->getClientOriginalName(),
                size: $file->getSize(),
                mime: $file->getMimeType(),
                temporary: true,
                preview: $file->isPreviewable() ? $file->temporaryUrl() : null,
            );
        }

        if ($file instanceof UploadedFile) {
            return self::make($file->getFilename(), $file->getClientOriginalName(), $file->getSize(), $file->getMimeType() ?: '', false, null);
        }

        if (is_array($file) && self::isStoredFile($file)) {
            return self::make((string) ($file['id'] ?? $file['name']), $file['name'], $file['size'] ?? null, $file['mime'] ?? '', false, $file['url'] ?? null);
        }

        return null;
    }

    private static function make(string $id, string $name, ?int $size, string $mime, bool $temporary, ?string $preview): array
    {
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        return [
            'id' => $id,
            'name' => $name,
            'size' => $size === null ? '' : Number::fileSize($size, precision: 1),
            'temporary' => $temporary,
            'preview' => $preview,
            'icon' => match (true) {
                str_starts_with($mime, 'image/'), in_array($extension, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'avif']) => 'image',
                $mime === 'application/pdf', str_starts_with($mime, 'text/'), in_array($extension, ['pdf', 'txt', 'md', 'doc', 'docx', 'odt']) => 'file-text',
                default => 'file',
            },
        ];
    }

    private static function isStoredFile(array $file): bool
    {
        return isset($file['name']) && is_string($file['name']);
    }
}
