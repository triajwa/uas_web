<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WorldPortSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/world_ports.json');
        if (! file_exists($path)) {
            $this->command?->warn("World ports file not found at {$path}.");
            return;
        }

        $json = json_decode(file_get_contents($path), true);
        $ports = $json['ports'] ?? [];

        if (empty($ports)) {
            return;
        }

        $existingCodes = DB::table('locations')->pluck('code')->flip()->toArray();
        $now = now()->toDateTimeString();
        $batch = [];
        $inserted = 0;

        foreach ($ports as $index => $port) {
            $lat = $port['latitude'] ?? null;
            $lng = $port['longitude'] ?? null;
            if ($lat === null || $lng === null) {
                continue;
            }

            $wpiId = $port['wpi_port_id'] ?? null;
            $code = $wpiId ? "WPI-{$wpiId}" : 'WPI-U' . ($index + 1);

            if (isset($existingCodes[$code])) {
                continue;
            }
            $existingCodes[$code] = true;

            $rawName = trim((string) ($port['wpi_port_name'] ?? $port['point_of_interest'] ?? 'Unknown Port'));
            $name = mb_substr(ucwords(strtolower($rawName)), 0, 150);
            $city = mb_substr(trim((string) ($port['point_of_interest'] ?? $port['state'] ?? $name)), 0, 100);
            $country = mb_substr(trim((string) ($port['country'] ?? 'International')), 0, 100);

            $batch[] = [
                'name' => $name ?: 'Port',
                'code' => mb_substr($code, 0, 20),
                'city' => $city ?: $name,
                'country' => $country ?: 'International',
                'type' => 'PORT',
                'latitude' => (float) $lat,
                'longitude' => (float) $lng,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($batch) >= 500) {
                DB::table('locations')->insert($batch);
                $inserted += count($batch);
                $batch = [];
            }
        }

        if (! empty($batch)) {
            DB::table('locations')->insert($batch);
            $inserted += count($batch);
        }

        $this->command?->info("Imported {$inserted} world ports into locations table.");
    }
}
