<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\SitePack;

final class ImportReport
{
    /** @var list<array{level: string, message: string}> */
    private array $messages = [];

    public function __construct(
        public int $created = 0,
        public int $updated = 0,
        public int $skipped = 0,
        public int $duplicated = 0,
        public int $failed = 0,
    ) {}

    public function info(string $message): self
    {
        return $this->push('info', $message);
    }

    public function warning(string $message): self
    {
        return $this->push('warning', $message);
    }

    public function error(string $message): self
    {
        $this->failed++;

        return $this->push('error', $message);
    }

    public function merge(self $other): self
    {
        $this->created += $other->created;
        $this->updated += $other->updated;
        $this->skipped += $other->skipped;
        $this->duplicated += $other->duplicated;
        $this->failed += $other->failed;
        $this->messages = array_merge($this->messages, $other->messages);

        return $this;
    }

    /**
     * @return array{created: int, updated: int, skipped: int, duplicated: int, failed: int, messages: list<array{level: string, message: string}>}
     */
    public function toArray(): array
    {
        return [
            'created' => $this->created,
            'updated' => $this->updated,
            'skipped' => $this->skipped,
            'duplicated' => $this->duplicated,
            'failed' => $this->failed,
            'messages' => $this->messages,
        ];
    }

    public function ok(): bool
    {
        return $this->failed === 0;
    }

    private function push(string $level, string $message): self
    {
        $this->messages[] = ['level' => $level, 'message' => $message];

        return $this;
    }
}
