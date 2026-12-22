<?php

namespace App\Livewire\Concerns;

use App\Enums\MaintenanceLogStatus;
use App\Models\Devices;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The column sorts shared by the lists of devices. Every SQL expression is written in the code, never client input.
 */
trait SortsDevices
{
    /**
     * Orders by one of the columns device, equipment_type, location, next_due or last_maintenance, empty values last.
     *
     * @param  Builder<Devices>  $query
     * @param  'asc'|'desc'  $direction
     * @return Builder<Devices>
     */
    protected function orderDevicesBy(Builder $query, string $column, string $direction): Builder
    {
        return match ($column) {
            'device' => $this->orderEmptyLast($query, $this->deviceNameSql(), [], $direction),
            // The override's name, else the name of the type mapped to the IMS item.
            'equipment_type' => $this->orderEmptyLast($query, 'lower(coalesce('
                .'(select equipment_types.name from equipment_types where equipment_types.id = devices.equipment_type_id), '
                .'(select equipment_types.name from ims_item_type_mappings inner join equipment_types on equipment_types.id = ims_item_type_mappings.equipment_type_id '
                .'where ims_item_type_mappings.ims_inventory_item_id = devices.ims_inventory_item_id)))', [], $direction),
            'location' => $this->orderEmptyLast($query, "lower(nullif(devices.location, ''))", [], $direction),
            'last_maintenance' => $this->orderEmptyLast($query, '(select max(maintenance_logs.performed_at) from maintenance_logs '
                .'where maintenance_logs.device_id = devices.id and maintenance_logs.status = ?)', [MaintenanceLogStatus::Completed->value], $direction),
            default => $this->orderEmptyLast($query, 'devices.next_maintenance_due_on', [], $direction),
        };
    }

    /**
     * Orders by a SQL expression with nulls last in both directions.
     *
     * @param  Builder<Devices>  $query
     * @param  literal-string  $expression
     * @param  list<string>  $bindings
     * @param  'asc'|'desc'  $direction
     * @return Builder<Devices>
     */
    protected function orderEmptyLast(Builder $query, string $expression, array $bindings, string $direction): Builder
    {
        return $query
            ->orderByRaw('case when '.$expression.' is null then 1 else 0 end', $bindings)
            ->orderByRaw($expression.' '.$direction, $bindings);
    }

    /**
     * The name the lists show: the description, else brand and model. MySQL reads || as "or", so it needs concat().
     *
     * @return literal-string
     */
    private function deviceNameSql(): string
    {
        $brandAndModel = in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)
            ? "concat(coalesce(devices.brand, ''), ' ', coalesce(devices.model, ''))"
            : "coalesce(devices.brand, '') || ' ' || coalesce(devices.model, '')";

        return "lower(coalesce(nullif(devices.description, ''), nullif(trim(".$brandAndModel."), '')))";
    }
}
