<?php

use App\Models\Call;
use App\Models\Note;
use App\Models\Reminder;
use App\Models\SystemEvent;
use App\Models\Task;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $subjectType = '';

    public int $subjectId = 0;

    /** @var array<int, string> */
    public array $typeFilter = ['note', 'reminder', 'task', 'call', 'system_event'];

    public string $dateRange = 'all';

    public int $perPage = 25;

    public int $page = 1;

    public const TYPE_COLORS = [
        'note' => '#6b7280',
        'reminder' => '#3b82f6',
        'task' => '#f59e0b',
        'call' => '#10b981',
        'system_event' => '#9ca3af',
    ];

    public const TYPE_ICONS = [
        'note' => 'heroicon-o-document-text',
        'reminder' => 'heroicon-o-bell',
        'task' => 'heroicon-o-clipboard-document-list',
        'call' => 'heroicon-o-phone',
        'system_event' => 'heroicon-o-list-bullet',
    ];

    public function toggleType(string $type): void
    {
        $this->typeFilter = in_array($type, $this->typeFilter, true)
            ? array_values(array_diff($this->typeFilter, [$type]))
            : [...$this->typeFilter, $type];
        $this->page = 1;
    }

    public function setRange(string $range): void
    {
        $this->dateRange = $range;
        $this->page = 1;
    }

    public function loadMore(): void
    {
        $this->page++;
    }

    public function with(): array
    {
        return [
            'colors' => self::TYPE_COLORS,
            'icons' => self::TYPE_ICONS,
        ];
    }

    private function rangeWindowStart(): ?Carbon
    {
        return match ($this->dateRange) {
            'today' => now()->startOfDay(),
            'week' => now()->subWeek(),
            'month' => now()->subMonth(),
            default => null,
        };
    }

    private function fetch(string $model, string $timestampColumn, string $type): \Illuminate\Support\Collection
    {
        if (! in_array($type, $this->typeFilter, true)) {
            return collect();
        }

        $query = $model::query()
            ->where('subject_type', $this->subjectType)
            ->where('subject_id', $this->subjectId)
            ->orderByDesc($timestampColumn)
            ->limit($this->page * $this->perPage);

        if ($start = $this->rangeWindowStart()) {
            $query->where($timestampColumn, '>=', $start);
        }

        return $query->get()->map(fn ($record) => [
            'id' => $type.':'.$record->getKey(),
            'type' => $type,
            'timestamp' => $record->{$timestampColumn},
            'actor_name' => $record->createdBy?->name
                ?? $record->agent?->name
                ?? $record->actor?->name
                ?? 'System',
            'body_html' => self::extractBody($record, $type),
        ]);
    }

    private static function extractBody(mixed $record, string $type): string
    {
        return match ($type) {
            'note' => (string) $record->body,
            'reminder' => htmlspecialchars((string) $record->body),
            'task' => '<strong>'.htmlspecialchars($record->title).'</strong>'
                .($record->body ? '<br>'.$record->body : ''),
            'call' => '<em>'.htmlspecialchars(ucfirst($record->direction))
                .' · '.htmlspecialchars($record->outcome).'</em>'
                .($record->summary ? '<br>'.$record->summary : ''),
            'system_event' => '<code>'.htmlspecialchars($record->event_code).'</code>',
            default => '',
        };
    }

    #[Computed]
    public function items(): \Illuminate\Support\Collection
    {
        return collect()
            ->merge($this->fetch(Note::class, 'created_at', 'note'))
            ->merge($this->fetch(Reminder::class, 'due_at', 'reminder'))
            ->merge($this->fetch(Task::class, 'created_at', 'task'))
            ->merge($this->fetch(Call::class, 'started_at', 'call'))
            ->merge($this->fetch(SystemEvent::class, 'occurred_at', 'system_event'))
            ->sortByDesc('timestamp')
            ->take($this->page * $this->perPage)
            ->values();
    }

    #[Computed]
    public function totalCount(): int
    {
        $count = 0;

        if (in_array('note', $this->typeFilter, true)) {
            $count += Note::where('subject_type', $this->subjectType)->where('subject_id', $this->subjectId)->count();
        }
        if (in_array('reminder', $this->typeFilter, true)) {
            $count += Reminder::where('subject_type', $this->subjectType)->where('subject_id', $this->subjectId)->count();
        }
        if (in_array('task', $this->typeFilter, true)) {
            $count += Task::where('subject_type', $this->subjectType)->where('subject_id', $this->subjectId)->count();
        }
        if (in_array('call', $this->typeFilter, true)) {
            $count += Call::where('subject_type', $this->subjectType)->where('subject_id', $this->subjectId)->count();
        }
        if (in_array('system_event', $this->typeFilter, true)) {
            $count += SystemEvent::where('subject_type', $this->subjectType)->where('subject_id', $this->subjectId)->count();
        }

        return $count;
    }
};
?>

<div>
    <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1rem; align-items: center;">
        <strong style="margin-right: 0.5rem;">Type:</strong>
        @foreach (['note', 'reminder', 'task', 'call', 'system_event'] as $type)
            @php $active = in_array($type, $typeFilter, true); @endphp
            <button type="button"
                    wire:click="toggleType('{{ $type }}')"
                    style="padding: 0.25rem 0.625rem; border-radius: 9999px; cursor: pointer; border: 1px solid {{ $colors[$type] }}; background: {{ $active ? $colors[$type] : 'transparent' }}; color: {{ $active ? 'white' : $colors[$type] }}; font-size: 0.75rem;">
                {{ str_replace('_', ' ', $type) }}
            </button>
        @endforeach

        <span style="margin-left: 1.5rem;"><strong>When:</strong></span>
        @foreach (['today' => 'Today', 'week' => 'This week', 'month' => 'This month', 'all' => 'All'] as $key => $label)
            @php $active = $dateRange === $key; @endphp
            <button type="button"
                    wire:click="setRange('{{ $key }}')"
                    style="padding: 0.25rem 0.625rem; border-radius: 9999px; cursor: pointer; border: 1px solid rgba(107,114,128,0.4); background: {{ $active ? '#374151' : 'transparent' }}; color: {{ $active ? 'white' : 'inherit' }}; font-size: 0.75rem;">
                {{ $label }}
            </button>
        @endforeach
    </div>

    @if ($this->items->isEmpty())
        <div style="text-align: center; padding: 2rem; color: rgb(107 114 128);">
            No activity yet — add a note, schedule a reminder, or log your first call.
        </div>
    @else
        <ul style="list-style: none; padding: 0; margin: 0;">
            @foreach ($this->items as $item)
                <li style="display: flex; gap: 0.75rem; padding: 0.75rem 0; border-left: 3px solid {{ $colors[$item['type']] }}; padding-left: 0.75rem; margin-bottom: 0.5rem; background: rgba(107,114,128,0.04); border-radius: 0 0.375rem 0.375rem 0;">
                    <div style="display: flex; flex-direction: column; align-items: center; min-width: 3rem;">
                        @svg($icons[$item['type']], ['style' => 'width: 1.25rem; height: 1.25rem; color: '.$colors[$item['type']].';'])
                        <span style="font-size: 0.625rem; color: rgb(107 114 128); margin-top: 0.25rem;">
                            {{ str_replace('_', ' ', $item['type']) }}
                        </span>
                    </div>
                    <div style="flex: 1;">
                        <div style="font-size: 0.75rem; color: rgb(107 114 128); margin-bottom: 0.25rem;">
                            <strong>{{ $item['actor_name'] }}</strong>
                            ·
                            {{ $item['timestamp']?->diffForHumans() ?? '—' }}
                        </div>
                        <div style="font-size: 0.875rem;">{!! $item['body_html'] !!}</div>
                    </div>
                </li>
            @endforeach
        </ul>

        @if ($this->items->count() < $this->totalCount)
            <div style="text-align: center; margin-top: 1rem;">
                <button type="button"
                        wire:click="loadMore"
                        style="padding: 0.5rem 1rem; border-radius: 0.375rem; background: rgba(107,114,128,0.1); border: 1px solid rgba(107,114,128,0.3); cursor: pointer;">
                    Load more ({{ $this->totalCount - $this->items->count() }} remaining)
                </button>
            </div>
        @endif
    @endif
</div>
