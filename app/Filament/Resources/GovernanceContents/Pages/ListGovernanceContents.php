<?php

namespace App\Filament\Resources\GovernanceContents\Pages;

use App\Enums\PublicationStatus;
use App\Filament\Resources\GovernanceContents\GovernanceContentResource;
use App\Filament\Resources\InvestorDocuments\Concerns\PreparesInvestorDocumentData;
use App\Models\InvestorDocument;
use App\Models\InvestorDocumentType;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Publishing\PublicationRecorder;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ListGovernanceContents extends ListRecords
{
    use PreparesInvestorDocumentData;

    protected static string $resource = GovernanceContentResource::class;

    protected function getHeaderActions(): array
    {
        $maxBytes = (int) config('media.max_file_size', 50 * 1024 * 1024);
        $maxKilobytes = (int) ceil($maxBytes / 1024);
        $maxSizeLabel = number_format($maxBytes / 1024 / 1024, 1).' MB';

        return [
            Action::make('createDocument')
                ->label('Create Document')
                ->icon(Heroicon::OutlinedDocumentPlus)
                ->visible(fn (): bool => Auth::user() instanceof User && Auth::user()->can(Permissions::INVESTOR_DOCUMENTS_CREATE))
                ->form([
                    Select::make('type_id')
                        ->label('Type')
                        ->options(fn (): array => InvestorDocumentType::query()
                            ->whereIn('slug', ['code-of-conduct', 'compliance'])
                            ->orderBy('sort_order')
                            ->pluck('name', 'id')
                            ->all())
                        ->required()
                        ->native(false)
                        ->helperText('The document appears on that section’s public page.'),
                    TextInput::make('title')
                        ->label('Title')
                        ->required()
                        ->maxLength(200)
                        ->placeholder('Code of Conduct For - Chairperson, Board Members, MD or CEO'),
                    FileUpload::make('file_upload')
                        ->label('File')
                        ->acceptedFileTypes(['application/pdf'])
                        ->maxSize($maxKilobytes)
                        ->storeFiles(false)
                        ->required()
                        ->helperText('PDF only, up to '.$maxSizeLabel.'.'),
                ])
                ->action(function (array $data): void {
                    $actor = Auth::user();

                    abort_unless($actor instanceof User, 403);
                    abort_unless($actor->can(Permissions::INVESTOR_DOCUMENTS_CREATE), 403);

                    // The same rule as the Documents form: a user who can
                    // publish and approve publishes directly; anyone else
                    // saves a draft for an approver. The normalize step
                    // enforces both gates, so this only picks the status.
                    $published = $actor->can(Permissions::INVESTOR_DOCUMENTS_PUBLISH)
                        && $actor->can(Permissions::INVESTOR_DOCUMENTS_APPROVE);

                    $data['publication_status'] = $published
                        ? PublicationStatus::Published->value
                        : PublicationStatus::Draft->value;
                    $data['created_by'] = $actor->getKey();

                    $document = DB::transaction(function () use ($data, $actor): InvestorDocument {
                        $normalized = $this->normalizeInvestorDocumentData($data, $actor);

                        /** @var InvestorDocument $document */
                        $document = InvestorDocument::query()->create($normalized);

                        app(PublicationRecorder::class)->recordStatusChange(
                            $document,
                            null,
                            $document->publication_status->value,
                            null,
                            $document->published_at,
                            $actor,
                        );

                        return $document;
                    });

                    if ($document->isPublished()) {
                        Notification::make()
                            ->title('Document published')
                            ->body($document->title.' is now live on the public site.')
                            ->success()
                            ->send();
                    } else {
                        Notification::make()
                            ->title('Document saved as a draft')
                            ->body($document->title.' needs approval by a user with approval permission before it can be published.')
                            ->success()
                            ->send();
                    }
                }),
        ];
    }
}
