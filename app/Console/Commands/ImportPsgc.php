<?php

namespace App\Console\Commands;

use App\Models\PsgcDatasetVersion;
use App\Models\PsgcPlace;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ImportPsgc extends Command
{
    protected $signature = 'psgc:import {--path= : Override the normalized PSGC CSV path}';
    protected $description = 'Import the versioned PSA PSGC Second Quarter 2026 snapshot';

    private const VERSION = '2026-Q2';
    private const AS_OF_DATE = '2026-06-30';
    private const SOURCE_URL = 'https://psa.gov.ph/system/files/scd/PSGC-2Q-2026-Publication-Datafile.xlsx';
    private const SOURCE_SHA256 = '31892bc2bdde3ea0682562d9412b5bab4d45a0be5e5a5b4f6c9d7714b94bca5d';
    private const EXPECTED_COUNTS = [
        'region' => 18,
        'province' => 82,
        'city' => 149,
        'municipality' => 1493,
        'submunicipality' => 14,
        'barangay' => 42010,
    ];

    public function handle(): int
    {
        $path = $this->option('path') ?: database_path('data/psgc/psgc-2026-q2.csv');

        try {
            $records = $this->readAndValidate($path);
            DB::transaction(function () use ($records): void {
                $version = PsgcDatasetVersion::updateOrCreate(
                    ['version' => self::VERSION],
                    [
                        'as_of_date' => self::AS_OF_DATE,
                        'source_url' => self::SOURCE_URL,
                        'source_sha256' => self::SOURCE_SHA256,
                        'record_count' => count($records),
                        'imported_at' => now(),
                    ]
                );

                PsgcPlace::query()->update(['is_active' => false]);
                $timestamp = now();
                foreach (array_chunk($records, 500) as $chunk) {
                    $rows = array_map(fn (array $record) => $record + [
                        'dataset_version_id' => $version->id,
                        'is_active' => true,
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ], $chunk);
                    PsgcPlace::upsert($rows, ['code'], [
                        'name', 'geographic_level', 'parent_code', 'city_class',
                        'dataset_version_id', 'is_active', 'updated_at',
                    ]);
                }
            });
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        }

        $this->info('PSGC 2026-Q2 imported successfully ('.count($records).' records).');
        foreach (self::EXPECTED_COUNTS as $level => $count) {
            $this->line("{$level}: {$count}");
        }

        return self::SUCCESS;
    }

    private function readAndValidate(string $path): array
    {
        if (!is_file($path) || ($handle = fopen($path, 'rb')) === false) {
            throw new RuntimeException("PSGC CSV not found or unreadable: {$path}");
        }

        $header = fgetcsv($handle);
        $expectedHeader = ['code', 'name', 'geographic_level', 'parent_code', 'city_class'];
        if ($header !== $expectedHeader) {
            fclose($handle);
            throw new RuntimeException('PSGC CSV header does not match the expected normalized structure.');
        }

        $records = [];
        $codes = [];
        $counts = [];
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) !== 5) {
                fclose($handle);
                throw new RuntimeException('PSGC CSV contains a malformed row.');
            }
            [$code, $name, $level, $parentCode, $cityClass] = $row;
            if (!preg_match('/^\d{10}$/', $code) || $name === '' || isset($codes[$code])) {
                fclose($handle);
                throw new RuntimeException("Invalid or duplicate PSGC code: {$code}");
            }
            $codes[$code] = true;
            $counts[$level] = ($counts[$level] ?? 0) + 1;
            $records[] = [
                'code' => $code,
                'name' => $name,
                'geographic_level' => $level,
                'parent_code' => $parentCode !== '' ? $parentCode : null,
                'city_class' => $cityClass !== '' ? $cityClass : null,
            ];
        }
        fclose($handle);

        ksort($counts);
        $expectedCounts = self::EXPECTED_COUNTS;
        ksort($expectedCounts);
        if ($counts !== $expectedCounts) {
            throw new RuntimeException('PSGC level counts failed the official 2026-Q2 integrity check.');
        }
        foreach ($records as $record) {
            if ($record['parent_code'] !== null && !isset($codes[$record['parent_code']])) {
                throw new RuntimeException("Missing PSGC parent {$record['parent_code']} for {$record['code']}.");
            }
        }

        return $records;
    }
}
