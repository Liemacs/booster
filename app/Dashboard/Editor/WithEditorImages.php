<?php

namespace App\Dashboard\Editor;

use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * For Livewire components with a rich text field that accepts images
 * (<x-forms.rich-editor images>): the editor uploads the picked image into
 * $editorImage, then calls storeEditorImage() for the URL to insert.
 * The component must also use Livewire\WithFileUploads.
 *
 * Override editorImageUrl() to store elsewhere (S3, a media library…).
 */
trait WithEditorImages
{
    public ?TemporaryUploadedFile $editorImage = null;

    public function storeEditorImage(): ?string
    {
        $this->validate(['editorImage' => ['required', 'image', 'max:'.$this->editorImageMaxSize()]]);

        $url = $this->editorImageUrl($this->editorImage);
        $this->editorImage = null;

        return $url;
    }

    /** KB. */
    protected function editorImageMaxSize(): int
    {
        return 2048;
    }

    protected function editorImageUrl(TemporaryUploadedFile $image): string
    {
        return Storage::disk('public')->url($image->store('editor', 'public'));
    }
}
