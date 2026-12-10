<?php

namespace Tests\Feature;

use App\Dashboard\Forms\UploadedFiles;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class UploadsTest extends TestCase
{
    private function render(string $blade, array $data = []): string
    {
        return preg_replace('/\s+/', ' ', Blade::render($blade, $data));
    }

    public function test_file_uploads_put_a_real_input_inside_a_drop_zone(): void
    {
        $html = $this->render('<x-forms.file-upload label="Documents" id="docs" wire:model="docs" multiple accept=".pdf,image/*" :max-size="2048" :max-files="3" />');

        $this->assertStringContainsString('x-data="fileUpload"', $html);
        $this->assertStringContainsString('data-model="docs" data-count="0" data-accept=".pdf,image/*" data-max-size="2048" data-max-files="3"', $html);
        $this->assertStringContainsString('x-on:change.capture="filterPicked($event)"', $html);
        $this->assertStringContainsString('x-on:livewire-upload-progress="uploadProgress($event)"', $html);
        $this->assertMatchesRegularExpression('/<label for="docs"[^>]*x-on:drop="drop\(\$event\)"/', $html);
        $this->assertMatchesRegularExpression('/<input type="file" id="docs" class="sr-only" multiple accept=".pdf,image\/\*"[^>]*wire:model="docs"/', $html);
        $this->assertStringContainsString('Accepted: PDF, Image · up to 2 MB each · at most 3 files', $html);
        $this->assertStringContainsString('role="progressbar"', $html);
        $this->assertStringContainsString('aria-label="Cancel upload"', $html);
    }

    public function test_the_file_list_shows_temporary_and_stored_files(): void
    {
        $html = $this->render('<x-forms.file-upload wire:model="docs" multiple remove="deleteDocument" :files="$files" />', [
            'files' => [
                ['id' => 7, 'name' => 'Offer.pdf', 'size' => 2048],
                UploadedFile::fake()->create('notes.txt', 3, 'text/plain'),
            ],
        ]);

        $this->assertStringContainsString('data-count="2"', $html);
        $this->assertStringContainsString('data-remove="deleteDocument"', $html);
        $this->assertStringContainsString('Offer.pdf', $html);
        $this->assertStringContainsString('2.0 KB', $html);
        $this->assertStringContainsString('aria-label="Remove Offer.pdf"', $html);
        $this->assertStringContainsString('data-file="7"', $html);
        $this->assertStringContainsString('x-on:click="removeStored($event)"', $html);
        $this->assertStringContainsString('notes.txt', $html);
    }

    public function test_rows_are_built_from_every_kind_of_file(): void
    {
        $rows = UploadedFiles::rows([
            ['id' => 'a', 'name' => 'plan.png', 'size' => 1_572_864, 'url' => '/plan.png'],
            ['name' => 'report.pdf'],
            UploadedFile::fake()->create('data.bin', 1),
            'not a file',
        ]);

        $this->assertCount(3, $rows);
        $this->assertSame(['a', 'image', '1.5 MB', '/plan.png', false], [$rows[0]['id'], $rows[0]['icon'], $rows[0]['size'], $rows[0]['preview'], $rows[0]['temporary']]);
        $this->assertSame(['report.pdf', 'file-text', ''], [$rows[1]['id'], $rows[1]['icon'], $rows[1]['size']]);
        $this->assertSame('file', $rows[2]['icon']);
        $this->assertSame([], UploadedFiles::rows(null));
        $this->assertCount(1, UploadedFiles::rows(['name' => 'single.pdf']));
    }

    public function test_image_uploads_show_the_current_image_and_offer_remove(): void
    {
        $empty = $this->render('<x-forms.image-upload label="Avatar" wire:model="avatar" />');
        $filled = $this->render('<x-forms.image-upload label="Logo" wire:model="logo" src="/logo.png" shape="square" size="md" remove="removeLogo" :max-size="512" />');

        $this->assertStringContainsString('x-data="imageUpload"', $empty);
        $this->assertStringContainsString('rounded-full', $empty);
        $this->assertStringContainsString('accept="image/*"', $empty);
        $this->assertStringContainsString('Upload image', $empty);
        $this->assertStringNotContainsString('Remove', $empty);

        $this->assertStringContainsString('<img src="/logo.png"', $filled);
        $this->assertStringContainsString('rounded-xl', $filled);
        $this->assertStringContainsString('size-16', $filled);
        $this->assertStringContainsString('Change', $filled);
        $this->assertStringContainsString('wire:click="removeLogo"', $filled);
        $this->assertStringContainsString('up to 512 KB each', $filled);
    }

    public function test_errors_on_single_files_reach_the_field(): void
    {
        view()->share('errors', (new ViewErrorBag)->put('default', new MessageBag(['docs.1' => 'The attachment must be a PDF.'])));

        $html = $this->render('<x-forms.file-upload wire:model="docs" multiple />');

        $this->assertStringContainsString('The attachment must be a PDF.', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
    }
}
