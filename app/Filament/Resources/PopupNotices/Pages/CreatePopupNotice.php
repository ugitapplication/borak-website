<?php

namespace App\Filament\Resources\PopupNotices\Pages;

use App\Filament\Concerns\HandlesPendingEdits;
use App\Filament\Resources\PopupNotices\Concerns\PreparesPopupNoticeData;
use App\Filament\Resources\PopupNotices\PopupNoticeResource;
use App\Models\PopupNotice;
use App\Models\User;
use App\Support\Publishing\PublicationRecorder;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CreatePopupNotice extends CreateRecord
{
    use HandlesPendingEdits;
    use PreparesPopupNoticeData;

    protected static string $resource = PopupNoticeResource::class;

    public static bool $formActionsAreSticky = true;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User, 403);

        $data['created_by'] = $actor->getKey();

        return $this->normalizePopupNoticeData($data, $actor);
    }

    protected function handleRecordCreation(array $data): Model
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User, 403);

        return DB::transaction(function () use ($data, $actor): PopupNotice {
            /** @var PopupNotice $notice */
            $notice = parent::handleRecordCreation($data);

            app(PublicationRecorder::class)->recordStatusChange(
                $notice,
                null,
                $notice->publication_status->value,
                null,
                $notice->published_at,
                $actor,
            );

            return $notice;
        });
    }
}
