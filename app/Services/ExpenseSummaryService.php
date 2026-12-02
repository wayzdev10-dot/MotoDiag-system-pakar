<?php

namespace App\Services;

use App\Models\OilChange;
use App\Models\ServiceRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Str;

class ExpenseSummaryService
{
    public function summarize(
        User $user,
        ?int $motorcycleId = null,
        ?string $fromDate = null,
        ?string $toDate = null,
        ?Carbon $asOf = null
    ): array {
        $now = $asOf ? $asOf->copy() : now();
        $userMotoIds = $user->motorcycles()->pluck('id')->all();

        if ($motorcycleId !== null) {
            if (! in_array($motorcycleId, $userMotoIds, true)) {
                abort(403, 'Motor tidak ditemukan pada akun Anda.');
            }
            $targetMotoIds = [$motorcycleId];
        } else {
            $targetMotoIds = $userMotoIds;
        }

        if (empty($targetMotoIds)) {
            return [
                'month_total' => 0.0,
                'year_total' => 0.0,
                'all_time_total' => 0.0,
                'filtered_total' => 0.0,
                'oil_total' => 0.0,
                'service_total' => 0.0,
                'transactions' => [],
            ];
        }

        $monthStart = $now->copy()->startOfMonth()->toDateString();
        $monthEnd = $now->copy()->endOfMonth()->toDateString();
        $yearStart = $now->copy()->startOfYear()->toDateString();
        $yearEnd = $now->copy()->endOfYear()->toDateString();

        // Single conditional aggregate query for oil_changes (replaces 3 separate SUM queries)
        $oilAgg = OilChange::whereIn('motorcycle_id', $targetMotoIds)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN change_date BETWEEN ? AND ? THEN price ELSE 0 END), 0) AS month_sum, '.
                'COALESCE(SUM(CASE WHEN change_date BETWEEN ? AND ? THEN price ELSE 0 END), 0) AS year_sum, '.
                'COALESCE(SUM(price), 0) AS all_sum',
                [$monthStart, $monthEnd, $yearStart, $yearEnd]
            )
            ->first();

        // Single conditional aggregate query for non-cancelled service_records (replaces 3 separate SUM queries)
        $serviceAgg = ServiceRecord::whereIn('motorcycle_id', $targetMotoIds)
            ->where('status', '!=', ServiceRecord::STATUS_CANCELLED)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN service_date BETWEEN ? AND ? THEN cost ELSE 0 END), 0) AS month_sum, '.
                'COALESCE(SUM(CASE WHEN service_date BETWEEN ? AND ? THEN cost ELSE 0 END), 0) AS year_sum, '.
                'COALESCE(SUM(cost), 0) AS all_sum',
                [$monthStart, $monthEnd, $yearStart, $yearEnd]
            )
            ->first();

        // Filtered transaction list
        $oilQuery = OilChange::with('motorcycle:id,brand,model,year')
            ->whereIn('motorcycle_id', $targetMotoIds);
        $serviceQuery = ServiceRecord::with('motorcycle:id,brand,model,year')
            ->whereIn('motorcycle_id', $targetMotoIds)
            ->where('status', '!=', ServiceRecord::STATUS_CANCELLED);

        if ($fromDate) {
            $oilQuery->whereDate('change_date', '>=', $fromDate);
            $serviceQuery->whereDate('service_date', '>=', $fromDate);
        }
        if ($toDate) {
            $oilQuery->whereDate('change_date', '<=', $toDate);
            $serviceQuery->whereDate('service_date', '<=', $toDate);
        }

        $oilItems = $oilQuery->get()->map(fn (OilChange $o) => [
            'id' => $o->id,
            'source' => 'oil',
            'source_label' => 'Penggantian Oli',
            'date' => $o->change_date->toDateString(),
            'date_formatted' => $o->change_date->format('d M Y'),
            'motorcycle_name' => $o->motorcycle?->display_name ?? '-',
            'title' => trim($o->brand.' '.($o->product_name ?? '')),
            'subtitle' => $o->viscosity
                ? "Viskositas {$o->viscosity} • ".number_format($o->odometer_km, 0, ',', '.').' km'
                : number_format($o->odometer_km, 0, ',', '.').' km',
            'amount' => (float) $o->price,
        ]);

        $serviceItems = $serviceQuery->get()->map(fn (ServiceRecord $s) => [
            'id' => $s->id,
            'source' => 'service',
            'source_label' => 'Servis / Perbaikan',
            'date' => $s->service_date->toDateString(),
            'date_formatted' => $s->service_date->format('d M Y'),
            'motorcycle_name' => $s->motorcycle?->display_name ?? '-',
            'title' => $s->service_type,
            'subtitle' => $s->component_name ?: ($s->description ? Str::limit($s->description, 60) : 'Perawatan motor'),
            'amount' => (float) $s->cost,
        ]);

        $transactions = $oilItems->concat($serviceItems)
            ->sortByDesc(fn (array $t) => $t['date'].'-'.str_pad((string) $t['id'], 10, '0', STR_PAD_LEFT))
            ->values()
            ->all();

        $filteredOilTotal = (float) $oilItems->sum('amount');
        $filteredServiceTotal = (float) $serviceItems->sum('amount');

        return [
            'month_total' => round((float) ($oilAgg?->month_sum ?? 0) + (float) ($serviceAgg?->month_sum ?? 0), 2),
            'year_total' => round((float) ($oilAgg?->year_sum ?? 0) + (float) ($serviceAgg?->year_sum ?? 0), 2),
            'all_time_total' => round((float) ($oilAgg?->all_sum ?? 0) + (float) ($serviceAgg?->all_sum ?? 0), 2),
            'filtered_total' => round($filteredOilTotal + $filteredServiceTotal, 2),
            'oil_total' => round($filteredOilTotal, 2),
            'service_total' => round($filteredServiceTotal, 2),
            'transactions' => $transactions,
        ];
    }
}
