<?php

namespace Tests\Feature\Investors;

use App\Models\InvestorDocument;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Preview opens the same PDF the download serves, inline in the
 * browser's own viewer (new tab) — with the exact same server-side
 * checks as download: published, public file, and the sign-in gate.
 * Preview is never a way around the gate.
 */
class InvestorDocumentPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_published_document_previews_inline_without_sign_in(): void
    {
        Storage::fake('local');

        $document = $this->documentWithFile();

        $response = $this->get($document->previewUrl())->assertOk();

        $this->assertStringContainsString(
            'inline',
            (string) $response->headers->get('Content-Disposition'),
        );
        $this->assertStringContainsString(
            'application/pdf',
            (string) $response->headers->get('Content-Type'),
        );
    }

    public function test_gated_document_preview_is_forbidden_for_guests_but_ok_for_signed_in_users(): void
    {
        Storage::fake('local');

        $document = $this->documentWithFile(['is_gated' => true]);

        $this->get($document->previewUrl())->assertForbidden();

        $this->actingAs(User::factory()->create());

        $this->get($document->previewUrl())->assertOk();
    }

    public function test_draft_document_preview_returns_404_even_for_signed_in_users(): void
    {
        Storage::fake('local');

        $document = $this->documentWithFile(['publication_status' => 'draft']);

        $this->actingAs(User::factory()->create());

        $this->get($document->previewUrl())->assertNotFound();
    }

    public function test_private_file_preview_is_forbidden_for_guests_and_signed_in_users(): void
    {
        Storage::fake('local');

        $document = $this->documentWithFile([], false);

        $this->get($document->previewUrl())->assertForbidden();

        $this->actingAs(User::factory()->create());

        $this->get($document->previewUrl())->assertForbidden();
    }

    public function test_published_document_without_a_file_preview_returns_404(): void
    {
        $document = InvestorDocument::factory()->published()->create([
            'media_id' => null,
        ]);

        $this->get($document->previewUrl())->assertNotFound();
    }

    public function test_published_document_whose_file_is_missing_from_storage_preview_returns_404(): void
    {
        Storage::fake('local');

        $media = Media::factory()->document()->state(['visibility' => Media::VISIBILITY_PUBLIC])->create();

        $document = InvestorDocument::factory()->published()->create([
            'media_id' => $media->getKey(),
        ]);

        // The media row exists, but no file was stored on the disk.
        $this->get($document->previewUrl())->assertNotFound();
    }

    public function test_public_published_meeting_notice_previews_inline_without_sign_in(): void
    {
        Storage::fake('local');

        $document = $this->meetingWithNotice();

        $response = $this->get($document->noticePreviewUrl())->assertOk();

        $this->assertStringContainsString(
            'inline',
            (string) $response->headers->get('Content-Disposition'),
        );
        $this->assertStringContainsString(
            'application/pdf',
            (string) $response->headers->get('Content-Type'),
        );
    }

    public function test_gated_meeting_notice_preview_is_forbidden_for_guests_but_ok_for_signed_in_users(): void
    {
        Storage::fake('local');

        $document = $this->meetingWithNotice(['is_gated' => true]);

        $this->get($document->noticePreviewUrl())->assertForbidden();

        $this->actingAs(User::factory()->create());

        $this->get($document->noticePreviewUrl())->assertOk();
    }

    public function test_draft_meeting_notice_preview_returns_404_even_for_signed_in_users(): void
    {
        Storage::fake('local');

        $document = $this->meetingWithNotice(['publication_status' => 'draft']);

        $this->actingAs(User::factory()->create());

        $this->get($document->noticePreviewUrl())->assertNotFound();
    }

    public function test_meeting_without_a_notice_preview_returns_404(): void
    {
        $document = InvestorDocument::factory()->published()->create([
            'notice_media_id' => null,
        ]);

        $this->get($document->noticePreviewUrl())->assertNotFound();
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
