<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use Database\Factories\RegistrationRequestsFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The outbox row for asking the IMS to register an unregistered device.
 *
 * @property int $id
 * @property int $device_id
 * @property string|null $external_ref
 * @property array<string, mixed> $payload
 * @property RegistrationStatus $status
 * @property int|null $ims_request_id
 * @property Carbon|null $submitted_at
 * @property int $attempts
 * @property string|null $last_error
 * @property string|null $reason
 * @property Carbon|null $resolved_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Devices $device
 */
#[Fillable(['device_id', 'external_ref', 'payload', 'status', 'ims_request_id', 'submitted_at', 'attempts', 'last_error', 'reason', 'resolved_at'])]
class RegistrationRequests extends Model
{
    /** @use HasFactory<RegistrationRequestsFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'status' => RegistrationStatus::class,
            'submitted_at' => 'datetime',
            'attempts' => 'integer',
            'resolved_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Devices, $this> */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Devices::class, 'device_id')->withTrashed();
    }
}
