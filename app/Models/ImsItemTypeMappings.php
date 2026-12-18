<?php

namespace App\Models;

use Database\Factories\ImsItemTypeMappingsFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Maps one IMS catalogue item ("Desktop Computer") to an equipment type. Every unit of the item inherits it.
 *
 * @property int $id
 * @property int $ims_inventory_item_id
 * @property string|null $ims_item_code
 * @property string|null $ims_item_name
 * @property int $equipment_type_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read EquipmentTypes $equipmentType
 */
#[Fillable(['ims_inventory_item_id', 'ims_item_code', 'ims_item_name', 'equipment_type_id'])]
class ImsItemTypeMappings extends Model
{
    /** @use HasFactory<ImsItemTypeMappingsFactory> */
    use HasFactory;

    /** @return BelongsTo<EquipmentTypes, $this> */
    public function equipmentType(): BelongsTo
    {
        return $this->belongsTo(EquipmentTypes::class, 'equipment_type_id');
    }

    /** @return HasMany<Devices, $this> */
    public function devices(): HasMany
    {
        return $this->hasMany(Devices::class, 'ims_inventory_item_id', 'ims_inventory_item_id');
    }
}
