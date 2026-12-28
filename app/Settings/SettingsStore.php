<?php

namespace App\Settings;

use App\Models\Setting;
use App\Models\SettingVersion;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SettingsStore
{
    private ?SettingsSnapshot $snapshot = null;

    /**
     * @return array<string, int|string>
     */
    public function overrides(): array
    {
        return $this->readOverrides(false);
    }

    /**
     * @return array<string, int|string>
     */
    private function readOverrides(bool $lockForUpdate): array
    {
        $query = Setting::query()->whereIn('key', SettingDefinitions::allKeys());

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        $overrides = $query
            ->get()
            ->mapWithKeys(fn (Setting $setting): array => [$setting->key => $setting->value])
            ->all();

        ksort($overrides);

        return $overrides;
    }

    /**
     * @return array<string, int|string>
     */
    public function values(): array
    {
        return $this->snapshot()->values;
    }

    public function snapshot(): SettingsSnapshot
    {
        return $this->snapshot ??= SettingsSnapshot::fromOverrides($this->overrides());
    }

    /**
     * @param  array<array-key, mixed>  $input
     */
    public function saveSection(string $section, array $input): SettingsSnapshot
    {
        $snapshot = DB::transaction(function () use ($section, $input): SettingsSnapshot {
            $defaults = SettingDefinitions::defaults();
            $normalized = SettingsValidator::validateSection($section, $input, $this->readOverrides(true));

            foreach ($normalized as $key => $value) {
                if ($value === $defaults[$key]) {
                    Setting::query()->whereKey($key)->delete();

                    continue;
                }

                Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
            }

            return $this->writeVersion();
        });

        $this->snapshot = $snapshot;

        return $snapshot;
    }

    public function resetKey(string $section, string $key): SettingsSnapshot
    {
        $definition = SettingDefinitions::find($key);

        if ($definition === null || $definition['section'] !== $section) {
            throw new InvalidArgumentException('Kunci pengaturan tidak dikenal untuk bagian ini.');
        }

        $snapshot = DB::transaction(function () use ($key): SettingsSnapshot {
            $values = SettingDefinitions::defaults();

            foreach ($this->readOverrides(true) as $overrideKey => $value) {
                if ($overrideKey !== $key) {
                    $values[$overrideKey] = $value;
                }
            }

            SettingsValidator::validateValues($values);

            Setting::query()->whereKey($key)->delete();

            return $this->writeVersion();
        });

        $this->snapshot = $snapshot;

        return $snapshot;
    }

    private function writeVersion(): SettingsSnapshot
    {
        $snapshot = SettingsSnapshot::fromOverrides($this->overrides());

        SettingVersion::query()->create([
            'snapshot' => $snapshot->values,
            'snapshot_hash' => $snapshot->snapshotHash,
            'rules_hash' => $snapshot->rulesHash,
        ]);

        return $snapshot;
    }
}
