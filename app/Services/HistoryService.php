<?php

namespace App\Services;

use App\Models\Diagnosis;
use App\Models\Motorcycle;
use App\Models\ServiceRecord;

/**
 * History Checker (MD-UML-03 §8, MD-ES-06 §11, BR-009, BR-010, BR-015).
 * Operates strictly per motorcycle_id as contextual information AFTER inference;
 * never modifies Forward Chaining facts or conclusions.
 */
class HistoryService
{
    /**
     * Find related historical repairs and prior diagnoses for the SAME motorcycle only.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findRelatedHistory(Diagnosis $diagnosis): array
    {
        $diagnosis->loadMissing(['results.damage']);

        $matchedDamageIds = $diagnosis->results
            ->pluck('damage_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $matchedCategories = $diagnosis->results
            ->map(fn ($r) => strtolower(trim((string) $r->damage?->system_category)))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($matchedDamageIds) && empty($matchedCategories)) {
            return [];
        }

        $items = [];

        // 1. Historical Service / Repair Records on the SAME motorcycle
        $serviceRecords = ServiceRecord::with(['damage'])
            ->where('motorcycle_id', $diagnosis->motorcycle_id)
            ->where(function ($q) use ($diagnosis) {
                $q->whereNull('diagnosis_id')
                    ->orWhere('diagnosis_id', '!=', $diagnosis->id);
            })
            ->where('status', '!=', ServiceRecord::STATUS_CANCELLED)
            ->orderByDesc('service_date')
            ->orderByDesc('id')
            ->get();

        foreach ($serviceRecords as $record) {
            $isSameDamage = $record->damage_id !== null && in_array($record->damage_id, $matchedDamageIds, true);
            $recordCategory = strtolower(trim((string) $record->damage?->system_category));
            $isSameCategory = ! $isSameDamage && $recordCategory !== '' && in_array($recordCategory, $matchedCategories, true);

            if (! $isSameDamage && ! $isSameCategory) {
                continue;
            }

            $verificationLabel = $record->verification_status === ServiceRecord::VERIFICATION_MECHANIC_CONFIRMED
                ? 'Dikonfirmasi Mekanik'
                : 'Catatan Pengguna (Belum Diverifikasi Mekanik)';

            $contextLabel = $isSameDamage
                ? "Pernah ada catatan perbaikan pada komponen/kerusakan ini ({$verificationLabel})"
                : "Riwayat perbaikan pada sistem terkait ({$record->damage?->system_category})";

            $repairStatusLabel = match ($record->status) {
                ServiceRecord::STATUS_COMPLETED => 'Sudah diperbaiki (Selesai)',
                ServiceRecord::STATUS_IN_PROGRESS => 'Sedang dalam perbaikan',
                ServiceRecord::STATUS_PLANNED => 'Belum diperbaiki (Direncanakan)',
                default => ucfirst($record->status),
            };

            $items[] = [
                'record_kind' => 'service_record',
                'record_id' => $record->id,
                'match_level' => $isSameDamage ? 'same_damage' : 'same_system_category',
                'date' => $record->service_date?->format('d M Y') ?? '-',
                'iso_date' => $record->service_date?->toDateString(),
                'component_or_damage' => $record->damage?->name ?? $record->component_name ?? $record->service_type,
                'damage_code' => $record->damage?->code,
                'system_category' => $record->damage?->system_category,
                'service_type' => $record->service_type,
                'summary' => $record->description,
                'repair_status' => $record->status,
                'verification_status' => $record->verification_status,
                'context_label' => $contextLabel,
                'status_label' => $repairStatusLabel,
                'previous_symptoms' => [],
            ];
        }

        // 2. Historical Diagnoses on the SAME motorcycle (excluding current diagnosis)
        $pastDiagnoses = Diagnosis::with(['results.damage', 'details.symptom', 'serviceRecords'])
            ->where('motorcycle_id', $diagnosis->motorcycle_id)
            ->where('id', '!=', $diagnosis->id)
            ->whereIn('status', [Diagnosis::STATUS_COMPLETED, Diagnosis::STATUS_REFERRED])
            ->orderByDesc('diagnosis_date')
            ->orderByDesc('id')
            ->get();

        foreach ($pastDiagnoses as $past) {
            foreach ($past->results->unique('damage_id') as $pastResult) {
                $pastDamage = $pastResult->damage;
                if (! $pastDamage) {
                    continue;
                }

                $isSameDamage = in_array($pastDamage->id, $matchedDamageIds, true);
                $pastCategory = strtolower(trim((string) $pastDamage->system_category));
                $isSameCategory = ! $isSameDamage && $pastCategory !== '' && in_array($pastCategory, $matchedCategories, true);

                if (! $isSameDamage && ! $isSameCategory) {
                    continue;
                }

                $hasCompletedRepair = $past->serviceRecords
                    ->contains(fn (ServiceRecord $sr) => $sr->status === ServiceRecord::STATUS_COMPLETED);

                $yesSymptoms = $past->details
                    ->where('answer', 'yes')
                    ->map(fn ($d) => trim(($d->symptom?->code ?? '').' '.($d->symptom?->name ?? '')))
                    ->filter()
                    ->values()
                    ->all();

                $contextLabel = $isSameDamage
                    ? 'Pernah didiagnosis sebagai kemungkinan terdahulu'
                    : "Diagnosis terdahulu pada sistem terkait ({$pastDamage->system_category})";

                $items[] = [
                    'record_kind' => 'past_diagnosis',
                    'record_id' => $past->id,
                    'match_level' => $isSameDamage ? 'same_damage' : 'same_system_category',
                    'date' => $past->diagnosis_date?->format('d M Y') ?? '-',
                    'iso_date' => $past->diagnosis_date?->toDateString(),
                    'component_or_damage' => $pastDamage->name,
                    'damage_code' => $pastDamage->code,
                    'system_category' => $pastDamage->system_category,
                    'service_type' => null,
                    'summary' => 'Keluhan sebelumnya: '.$past->complaint,
                    'repair_status' => $hasCompletedRepair ? 'repaired' : 'unrepaired',
                    'verification_status' => 'diagnosis_only',
                    'context_label' => $contextLabel,
                    'status_label' => $hasCompletedRepair
                        ? 'Terdapat catatan perbaikan setelah diagnosis ini'
                        : 'Belum ada catatan perbaikan (hanya kemungkinan terdahulu)',
                    'previous_symptoms' => $yesSymptoms,
                ];
            }
        }

        usort($items, fn (array $a, array $b) => strcmp((string) ($b['iso_date'] ?? ''), (string) ($a['iso_date'] ?? '')));

        return $items;
    }

    /**
     * Full structured medical history for one motorcycle (API /api/v1/motorcycles/{id}/history).
     */
    public function getMotorcycleHistory(Motorcycle $motorcycle): array
    {
        $diagnoses = $motorcycle->diagnoses()
            ->with(['results.damage:id,code,name,system_category,severity'])
            ->latest('diagnosis_date')
            ->get()
            ->map(fn (Diagnosis $d) => [
                'id' => $d->id,
                'type' => 'diagnosis',
                'date' => $d->diagnosis_date?->toIso8601String(),
                'complaint' => $d->complaint,
                'km' => $d->km_at_diagnosis,
                'status' => $d->status,
                'label' => 'Kemungkinan Diagnosis',
                'damages' => $d->results->unique('damage_id')->map(fn ($r) => [
                    'code' => $r->damage?->code,
                    'name' => $r->damage?->name,
                    'system_category' => $r->damage?->system_category,
                ])->values()->all(),
            ])->all();

        $services = $motorcycle->serviceRecords()
            ->with(['damage:id,code,name,system_category'])
            ->latest('service_date')
            ->get()
            ->map(fn (ServiceRecord $s) => [
                'id' => $s->id,
                'type' => 'service_record',
                'date' => $s->service_date?->toDateString(),
                'service_type' => $s->service_type,
                'component_name' => $s->component_name,
                'description' => $s->description,
                'km' => $s->odometer_km,
                'cost' => (float) $s->cost,
                'status' => $s->status,
                'verification_status' => $s->verification_status,
                'label' => $s->verification_status === ServiceRecord::VERIFICATION_MECHANIC_CONFIRMED
                    ? 'Perbaikan Dikonfirmasi Mekanik'
                    : 'Perbaikan Tercatat',
                'damage' => $s->damage ? [
                    'code' => $s->damage->code,
                    'name' => $s->damage->name,
                    'system_category' => $s->damage->system_category,
                ] : null,
            ])->all();

        return [
            'motorcycle_id' => $motorcycle->id,
            'motorcycle_name' => $motorcycle->display_name,
            'diagnoses' => $diagnoses,
            'service_records' => $services,
        ];
    }
}
