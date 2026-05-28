<?php

namespace App\Concerns;

use App\Models\Call;
use App\Models\Note;
use App\Models\Reminder;
use App\Models\SystemEvent;
use App\Models\Task;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait PolymorphicSubject
{
    public function notes(): MorphMany
    {
        return $this->morphMany(Note::class, 'subject');
    }

    public function reminders(): MorphMany
    {
        return $this->morphMany(Reminder::class, 'subject');
    }

    public function tasks(): MorphMany
    {
        return $this->morphMany(Task::class, 'subject');
    }

    public function calls(): MorphMany
    {
        return $this->morphMany(Call::class, 'subject');
    }

    public function systemEvents(): MorphMany
    {
        return $this->morphMany(SystemEvent::class, 'subject');
    }
}
