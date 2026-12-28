<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Settings\ConfigurationStatus;
use App\Settings\SettingDefinitions;
use App\Settings\SettingsStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OperationalController extends Controller
{
    /**
     * Show the operational settings page.
     */
    public function edit(SettingsStore $store): Response
    {
        $snapshot = $store->snapshot();

        return Inertia::render('settings/operasional', [
            'values' => $snapshot->values,
            'overrides' => $store->overrides(),
            'definitions' => $this->definitions(),
            'status' => ConfigurationStatus::resolve()->toArray(),
        ]);
    }

    /**
     * Update the operational settings section.
     */
    public function update(Request $request, SettingsStore $store): RedirectResponse
    {
        $store->saveSection(SettingDefinitions::SECTION_OPERATIONAL, $request->all());

        return redirect()->back()->with('status', 'Setelan operasional disimpan.');
    }

    /**
     * Reset one operational setting to its default value.
     */
    public function reset(SettingsStore $store, string $key): RedirectResponse
    {
        if (SettingDefinitions::findInSection($key, SettingDefinitions::SECTION_OPERATIONAL) === null) {
            abort(404, 'Kunci pengaturan tidak dikenal untuk bagian Operasional.');
        }

        $store->resetKey(SettingDefinitions::SECTION_OPERATIONAL, $key);

        return redirect()->back()->with('status', 'Setelan operasional direset.');
    }

    /**
     * @return list<array{
     *     key: string,
     *     label: string,
     *     unit: string,
     *     type: 'integer'|'decimal',
     *     default: int|string,
     *     min: int|string,
     *     max: int|string
     * }>
     */
    private function definitions(): array
    {
        $definitions = [];

        foreach (SettingDefinitions::definitions() as $definition) {
            $definitions[] = [
                'key' => $definition['key'],
                'label' => $definition['label'],
                'unit' => $definition['unit'],
                'type' => $definition['type'],
                'default' => $definition['default'],
                'min' => $definition['min'],
                'max' => $definition['max'],
            ];
        }

        return $definitions;
    }
}
