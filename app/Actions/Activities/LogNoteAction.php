<?php

namespace App\Actions\Activities;

use App\Models\Note;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class LogNoteAction
{
    public function __construct(
        private readonly RecordSystemEventAction $recordSystemEvent,
    ) {
    }

    public function execute(Model $subject, User $creator, string $body, bool $pinned = false): Note
    {
        $note = Note::create([
            'brand_id' => $subject->brand_id ?? $creator->brands->first()?->getKey(),
            'subject_type' => $subject::class,
            'subject_id' => $subject->getKey(),
            'created_by_user_id' => $creator->getKey(),
            'body' => $body,
            'pinned_at' => $pinned ? now() : null,
        ]);

        $this->recordSystemEvent->record(
            eventCode: 'note.created',
            subject: $subject,
            actor: $creator,
            context: ['note_id' => $note->getKey(), 'pinned' => $pinned],
        );

        return $note;
    }
}
