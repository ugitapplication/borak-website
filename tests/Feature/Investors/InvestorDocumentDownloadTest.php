<?php

namespace Tests\Feature\Investors;

use App\Models\InvestorDocument;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InvestorDocumentDownloadTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_published_document_downloads_without_sign_in(): void
    {
        Storage::fake('local');

        $document = $this->documentWithFile();

        $response = $this->get($document->downloadUrl())->assertOk();

        $this->assertStringContainsString(
            'attachment',
            (string) $response->headers->get('Content-Disposition'),
        );
    }

    public function test_gated_document_is_forbidden_for_guests_but_downloads_for_signed_in_users(): void
    {
        Storage::fake('local');

        $document = $this->documentWithFile(['is_gated' => true]);

        $this->get($document->downloadUrl())->assertForbidden();

        $this->actingAs(User::factory()->create());

        $this->get($document->downloadUrl())->assertOk();
    }

    public function test_draft_document_download_returns_404_even_for_signed_in_users(): void
    {
        Storage::fake('local');

        $document = $this->documentWithFile(['publication_status' => 'draft']);

        $this->actingAs(User::factory()->create());

        $this->get($document->downloadUrl())->assertNotFound();
    }

    public function test_private_file_on_published_document_is_forbidden_for_guests(): void
    {
        Storage::fake('local');

        $document = $this->documentWithFile([], false);

        $this->get($document->downloadUrl())->assertForbidden();
    }

    public function test_private_file_on_published_document_is_forbidden_for_signed_in_users(): void
    {
        Storage::fake('local');

        $document = $this->documentWithFile([], false);

        $this->actingAs(User::factory()->create());

        $this->get($document->downloadUrl())->assertForbidden();
    }

    public function test_published_document_without_a_file_returns_404(): void
    {
        $document = InvestorDocument::factory()->published()->create([
            'media_id' => null,
        ]);

        $this->get($document->downloadUrl())->assertNotFound();
    }

    public function test_published_document_whose_file_is_missing_from_storage_returns_404(): void
    {
        Storage::fake('local');

        $media = Media::factory()->document()->state(['visibility' => Media::VISIBILITY_PUBLIC])->create();

        $document = InvestorDocument::factory()->published()->create([
            'media_id' => $media->getKey(),
        ]);

        // The media row exists, but no file was stored on the disk.
        $this->get($document->downloadUrl())->assertNotFound();
    }

    public function test_public_published_meeting_notice_downloads_without_sign_in(): void
    {
        Storage::fake('local');

        $document = $this->meetingWithNotice();

        $response = $this->get($document->noticeDownloadUrl())->assertOk();

        $this->assertStringContainsString(
            'attachment',
            (string) $response->headers->get('Content-Disposition'),
        );
    }

    public function test_gated_meeting_notice_is_forbidden_for_guests_but_downloads_for_signed_in_users(): void
    {
        Storage::fake('local');

        $document = $this->meetingWithNotice(['is_gated' => true]);

        $this->get($document->noticeDownloadUrl())->assertForbidden();

        $this->actingAs(User::factory()->create());

        $this->get($document->noticeDownloadUrl())->assertOk();
    }

    public function test_draft_meeting_notice_download_returns_404_even_for_signed_in_users(): void
    {
        Storage::fake('local');

        $document = $this->meetingWithNotice(['publication_status' => 'draft']);

        $this->actingAs(User::factory()->create());

        $this->get($document->noticeDownloadUrl())->assertNotFound();
    }

    public function test_private_notice_file_on_published_meeting_is_forbidden_for_guests(): void
    {
        Storage::fake('local');

        $document = $this->meetingWithNotice([], false);

        $this->get($document->noticeDownloadUrl())->assertForbidden();
    }

    public function test_meeting_without_a_notice_download_returns_404(): void
    {
        $document = InvestorDocument::factory()->published()->create([
            'notice_media_id' => null,
        ]);

        $this->get($document->noticeDownloadUrl())->assertNotFound();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function documentWithFile(array $overrides = [], bool $publicFile = true): InvestorDocument
    {
        $media = Media::factory()->document()->state([
            'visibility' => $publicFile ? Media::VISIBILITY_PUBLIC : Media::VISIBILITY_PRIVATE,
        ])->create();

        Storage::disk('local')->put($media->path, 'fake pdf content');

        return InvestorDocument::factory()->published()->create(array_merge([
            'media_id' => $media->getKey(),
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function meetingWithNotice(array $overrides = [], bool $publicNotice = true): InvestorDocument
    {
        $notice = Media::factory()->document()->state([
            'visibility' => $publicNotice ? Media::VISIBILITY_PUBLIC : Media::VISIBILITY_PRIVATE,
        ])->create();

        Storage::disk('local')->put($notice->path, 'fake pdf content');

        return InvestorDocument::factory()->published()->create(array_merge([
            'notice_media_id' => $notice->getKey(),
        ], $overrides));
    }
}
