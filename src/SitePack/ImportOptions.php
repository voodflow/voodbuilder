<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\SitePack;

final class ImportOptions
{
    /**
     * @param  list<string>|null  $unitKeys  flat "module:key" filter, null = everything
     */
    public function __construct(
        public readonly ImportMode $mode = ImportMode::Skip,
        public readonly bool $dryRun = false,
        public readonly ?array $unitKeys = null,
        public readonly bool $importFiles = true,
        public readonly ?string $actor = null,
    ) {}

    public function unitKeysFor(string $module): ?array
    {
        if ($this->unitKeys === null) {
            return null;
        }

        return ExportScope::stripPrefix($this->unitKeys, $module);
    }

    public function withDryRun(bool $dryRun = true): self
    {
        return new self(
            mode: $this->mode,
            dryRun: $dryRun,
            unitKeys: $this->unitKeys,
            importFiles: $this->importFiles,
            actor: $this->actor,
        );
    }
}
