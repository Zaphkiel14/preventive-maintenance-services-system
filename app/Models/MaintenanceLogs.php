<?php

namespace App\Models;

use App\Enums\DeviceCondition;
use App\Enums\MaintenanceKind;
use App\Enums\MaintenanceLogStatus;
use Carbon\CarbonInterface;
use Database\Factories\MaintenanceLogsFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * One maintenance visit to a device, with its checklist answers and the actions taken.
 *
 * @property int $id
 * @property string|null $number
 * @property MaintenanceKind $kind
 * @property Carbon|null $scheduled_on
 * @property int|null $follow_up_of_id
 * @property string|null $pending_reason
 * @property Carbon|null $pending_at
 * @property string|null $cancelled_reason
 * @property Carbon|null $cancelled_at
 * @property int|null $cancelled_by
 * @property int $device_id
 * @property int|null $checklist_template_id
 * @property int $performed_by
 * @property Carbon|null $performed_at
 * @property MaintenanceLogStatus $status
 * @property DeviceCondition|null $condition_after
 * @property string|null $remarks
 * @property Carbon|null $next_due_on
 * @property Carbon|null $started_at
 * @property string|null $conducted_by_name
 * @property string|null $conducted_by_position
 * @property string|null $verified_by_name
 * @property string|null $verified_by_position
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Devices $device
 * @property-read MaintenanceLogs|null $followUpOf
 * @property-read User|null $canceller
 * @property-read User $performer
 * @property-read ChecklistTemplates|null $checklistTemplate
 */
#[Fillable([
    'device_id', 'checklist_template_id', 'performed_by', 'performed_at', 'status', 'condition_after', 'remarks',
    'next_due_on', 'started_at', 'conducted_by_name', 'conducted_by_position', 'verified_by_name', 'verified_by_position',
    'kind', 'scheduled_on', 'follow_up_of_id', 'pending_reason', 'pending_at',
    'cancelled_reason', 'cancelled_at', 'cancelled_by',
])]
class MaintenanceLogs extends Model
{
    /** @use HasFactory<MaintenanceLogsFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = ['kind' => 'scheduled'];

    protected static function booted(): void
    {
        // From the id, so two people starting at once can never get the same number.
        static::created(function (MaintenanceLogs $log): void {
            $log->forceFill(['number' => sprintf('PM-%d-%05d', ($log->created_at ?? now())->year, $log->id)])->saveQuietly();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'performed_at' => 'datetime',
            'status' => MaintenanceLogStatus::class,
            'condition_after' => DeviceCondition::class,
            'next_due_on' => 'date',
            'started_at' => 'datetime',
            'kind' => MaintenanceKind::class,
            'scheduled_on' => 'date',
            'pending_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Devices, $this> */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Devices::class, 'device_id')->withTrashed();
    }

    /** @return BelongsTo<ChecklistTemplates, $this> */
    public function checklistTemplate(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplates::class, 'checklist_template_id');
    }

    /** @return BelongsTo<User, $this> */
    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    /**
     * Who called off a cancelled log.
     *
     * @return BelongsTo<User, $this>
     */
    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /**
     * The completed log a follow-up was opened from.
     *
     * @return BelongsTo<MaintenanceLogs, $this>
     */
    public function followUpOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'follow_up_of_id');
    }

    /** @return HasMany<MaintenanceLogItems, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(MaintenanceLogItems::class, 'maintenance_log_id')->orderBy('id');
    }

    /** @return HasMany<MaintenanceLogFields, $this> */
    public function fields(): HasMany
    {
        return $this->hasMany(MaintenanceLogFields::class, 'maintenance_log_id')->orderBy('id');
    }

    /**
     * The answers grouped as the checklist prints them: items without a section first, then each section in order.
     *
     * @return Collection<int, array{section: ChecklistTemplateSections|null, items: Collection<int, MaintenanceLogItems>}>
     */
    public function itemGroups(): Collection
    {
        $this->loadMissing('items.checklistTemplateItem.section');

        return $this->items
            ->toBase()
            ->groupBy(fn (MaintenanceLogItems $item): int => (int) $item->checklistTemplateItem?->section_id)
            ->map(fn (Collection $items): array => [
                'section' => $items->first()?->checklistTemplateItem?->section,
                'items' => $items->values(),
            ])
            ->sortBy(fn (array $group): array => [$group['section']->sort_order ?? -1, $group['section']->id ?? 0])
            ->values();
    }

    /** True when the log's checklist prints a document and the log is completed. */
    public function hasDocument(): bool
    {
        return $this->status === MaintenanceLogStatus::Completed && $this->checklistTemplate?->document_template_id !== null;
    }

    /** @return HasMany<MaintenanceActions, $this> */
    public function actions(): HasMany
    {
        return $this->hasMany(MaintenanceActions::class, 'maintenance_log_id');
    }

    /** When a finished log was closed: cancelled_at if it was called off, else performed_at; null while unfinished. */
    public function closedAt(): ?CarbonInterface
    {
        return match ($this->status) {
            MaintenanceLogStatus::Cancelled => $this->cancelled_at,
            MaintenanceLogStatus::Completed => $this->performed_at,
            default => null,
        };
    }

    /**
     * The one date a record is listed and filtered by: when it was finished, else cancelled, else set aside, else
     * started. recordedAt() is the same rule in PHP. The status decides, as a cancelled log may carry a finish time.
     */
    private const RECORDED_AT_SQL = "coalesce(case maintenance_logs.status when 'completed' then maintenance_logs.performed_at "
        ."when 'cancelled' then maintenance_logs.cancelled_at when 'pending' then maintenance_logs.pending_at end, "
        .'maintenance_logs.started_at, maintenance_logs.created_at)';

    public function recordedAt(): ?CarbonInterface
    {
        return $this->closedAt()
            ?? ($this->status === MaintenanceLogStatus::Pending ? $this->pending_at : null)
            ?? $this->started_at
            ?? $this->created_at;
    }

    /**
     * Records dated on or after the day (Y-m-d).
     *
     * @param  Builder<MaintenanceLogs>  $query
     * @return Builder<MaintenanceLogs>
     */
    public function scopeRecordedFrom(Builder $query, string $day): Builder
    {
        return $query->whereRaw('date('.self::RECORDED_AT_SQL.') >= ?', [$day]);
    }

    /**
     * Records dated on or before the day (Y-m-d), the whole day included.
     *
     * @param  Builder<MaintenanceLogs>  $query
     * @return Builder<MaintenanceLogs>
     */
    public function scopeRecordedTo(Builder $query, string $day): Builder
    {
        return $query->whereRaw('date('.self::RECORDED_AT_SQL.') <= ?', [$day]);
    }

    /**
     * @param  Builder<MaintenanceLogs>  $query
     * @param  'asc'|'desc'  $direction
     * @return Builder<MaintenanceLogs>
     */
    public function scopeOrderByRecordedAt(Builder $query, string $direction = 'desc'): Builder
    {
        return $query->orderByRaw(self::RECORDED_AT_SQL.($direction === 'asc' ? ' asc' : ' desc'));
    }

    /**
     * Completed or cancelled.
     *
     * @param  Builder<MaintenanceLogs>  $query
     * @return Builder<MaintenanceLogs>
     */
    public function scopeClosed(Builder $query): Builder
    {
        return $query->whereIn('status', [MaintenanceLogStatus::Completed, MaintenanceLogStatus::Cancelled]);
    }

    /**
     * Newest first by closedAt().
     *
     * @param  Builder<MaintenanceLogs>  $query
     * @return Builder<MaintenanceLogs>
     */
    public function scopeLatestClosedFirst(Builder $query): Builder
    {
        return $query
            // A cancelled log may still carry a typed finish time, so go by the status.
            ->orderByRaw('case when status = ? then cancelled_at else performed_at end desc', [MaintenanceLogStatus::Cancelled->value])
            ->orderByDesc('id');
    }

    /**
     * @param  Builder<MaintenanceLogs>  $query
     * @return Builder<MaintenanceLogs>
     */
    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', MaintenanceLogStatus::Completed);
    }

    /**
     * @param  Builder<MaintenanceLogs>  $query
     * @return Builder<MaintenanceLogs>
     */
    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', MaintenanceLogStatus::Draft);
    }

    /**
     * @param  Builder<MaintenanceLogs>  $query
     * @return Builder<MaintenanceLogs>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', MaintenanceLogStatus::Pending);
    }

    /**
     * Unfinished: in progress or pending. A device has at most one.
     *
     * @param  Builder<MaintenanceLogs>  $query
     * @return Builder<MaintenanceLogs>
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [MaintenanceLogStatus::Draft, MaintenanceLogStatus::Pending]);
    }
}
