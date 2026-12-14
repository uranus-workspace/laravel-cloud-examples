<?php

namespace Tests\Feature;

use App\Models\Document;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_small_files_go_through_the_app(): void
    {
        Storage::fake();

        $this->post('/documents', ['document' => UploadedFile::fake()->create('receipt.pdf', 200)])
            ->assertRedirect('/');

        $document = Document::sole();
        Storage::assertExists($document->path);
        $this->assertSame('app', $document->uploaded_via);
    }

    public function test_html_files_are_refused(): void
    {
        Storage::fake();

        $this->post('/documents', ['document' => UploadedFile::fake()->create('page.html', 1)])
            ->assertSessionHasErrors('document');
    }

    public function test_confirm_trusts_the_bucket_not_the_browser(): void
    {
        Storage::fake();

        $this->postJson('/documents/confirm', ['path' => 'documents/missing.pdf', 'name' => 'x.pdf'])
            ->assertStatus(422);

        Storage::put('documents/real.pdf', str_repeat('a', 2048));
        $this->postJson('/documents/confirm', ['path' => 'documents/real.pdf', 'name' => 'real.pdf'])
            ->assertCreated();
        $this->assertSame(2048, Document::sole()->size);
    }
}
