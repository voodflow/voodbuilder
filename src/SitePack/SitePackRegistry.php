<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\SitePack;

use InvalidArgumentException;
use Voodflow\Voodbuilder\Models\ApiDataSource;
use Voodflow\Voodbuilder\Models\BuilderComponent;
use Voodflow\Voodbuilder\Models\BuilderGlobalClass;
use Voodflow\Voodbuilder\Models\ModelIntegration;
use Voodflow\Voodbuilder\SitePack\Modules\ApiDataSourcesModule;
use Voodflow\Voodbuilder\SitePack\Modules\ChromeLayoutsModule;
use Voodflow\Voodbuilder\SitePack\Modules\ComponentsModule;
use Voodflow\Voodbuilder\SitePack\Modules\FontsModule;
use Voodflow\Voodbuilder\SitePack\Modules\GlobalClassesModule;
use Voodflow\Voodbuilder\SitePack\Modules\MenusModule;
use Voodflow\Voodbuilder\SitePack\Modules\ModelIntegrationsModule;
use Voodflow\Voodbuilder\SitePack\Modules\PagesModule;
use Voodflow\Voodbuilder\SitePack\Modules\PageTemplatesModule;
use Voodflow\Voodbuilder\SitePack\Modules\SettingsModule;

/**
 * The VoodBuilder entity modules a site pack can carry.
 *
 * Optional modules are only registered when their package is installed, so a
 * site without the components library exports exactly the same pack minus that
 * file.
 */
final class SitePackRegistry
{
    /** @var array<string, SitePackModule> */
    private array $modules = [];

    public function __construct()
    {
        $this->registerDefaults();
    }

    public function register(SitePackModule $module): void
    {
        $key = $module->key();

        if (! preg_match('/^[a-z0-9][a-z0-9_-]{1,63}$/', $key)) {
            throw new InvalidArgumentException("Invalid site pack module key [{$key}].");
        }

        $this->modules[$key] = $module;
    }

    /**
     * @return array<string, SitePackModule>
     */
    public function all(): array
    {
        return $this->modules;
    }

    public function get(string $key): ?SitePackModule
    {
        return $this->modules[$key] ?? null;
    }

    /**
     * Modules in dependency order (dependencies first).
     *
     * @return list<SitePackModule>
     */
    public function ordered(): array
    {
        $sorted = [];
        $visiting = [];

        $visit = function (string $key) use (&$visit, &$sorted, &$visiting): void {
            if (isset($visiting[$key]) || ! isset($this->modules[$key])) {
                return;
            }

            $visiting[$key] = true;

            foreach ($this->modules[$key]->dependencies() as $dependency) {
                $visit($dependency);
            }

            unset($visiting[$key]);
            $sorted[$key] = $this->modules[$key];
        };

        foreach (array_keys($this->modules) as $key) {
            $visit($key);
        }

        return array_values($sorted);
    }

    /**
     * @return list<SitePackUnit>
     */
    public function units(?string $search = null, int $limit = 50): array
    {
        $units = [];

        foreach ($this->ordered() as $module) {
            foreach ($module->listUnits($search, $limit) as $unit) {
                $units[] = $unit;
            }
        }

        return $units;
    }

    /**
     * Units of the running site, grouped by module for the picker.
     *
     * Only modules that actually have selectable rows are returned, so the
     * export tab of the admin page never shows an empty accordion.
     *
     * @return array<string, array{label: string, units: list<SitePackUnit>}>
     */
    public function unitGroups(?string $search = null, int $limit = 200): array
    {
        $groups = [];

        foreach ($this->ordered() as $module) {
            $units = $module->listUnits($search, $limit);

            if ($units === []) {
                continue;
            }

            $groups[$module->key()] = [
                'label' => $module->label(),
                'units' => $units,
            ];
        }

        return $groups;
    }

    private function registerDefaults(): void
    {
        $this->register(new SettingsModule);
        $this->register(new ChromeLayoutsModule);
        $this->register(new PageTemplatesModule);
        $this->register(new PagesModule);
        $this->register(new MenusModule);
        $this->register(new FontsModule);

        if (class_exists(ApiDataSource::class)) {
            $this->register(new ApiDataSourcesModule);
        }

        if (class_exists(ModelIntegration::class)) {
            $this->register(new ModelIntegrationsModule);
        }

        if (class_exists(BuilderComponent::class)) {
            $this->register(new ComponentsModule);
        }

        if (class_exists(BuilderGlobalClass::class)) {
            $this->register(new GlobalClassesModule);
        }
    }
}
