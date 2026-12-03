<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Tests\Unit;

use Symfony\Component\Finder\Finder;
use Voodflow\Voodbuilder\Tests\TestCase;

/**
 * `php artisan view:cache` — the `views` step of `optimize` — compiles every
 * Blade file of every registered namespace, including views no page renders.
 * A component tag that resolves to nothing therefore breaks the production
 * optimize even when nothing uses it (that is how the unregistered
 * `x-ink::post-card` in `blocks/latest-news` reached a deploy).
 *
 * Compiling the bundled views here reproduces that step.
 */
class BundledViewsCompileTest extends TestCase
{
    public function test_every_bundled_view_compiles(): void
    {
        $compiler = $this->app['view']->getEngineResolver()->resolve('blade')->getCompiler();

        $views = (new Finder())
            ->files()
            ->in(__DIR__ . '/../../resources/views')
            ->name('*.blade.php');

        $this->assertGreaterThan(0, $views->count());

        foreach ($views as $file) {
            try {
                $compiler->compile($file->getRealPath());
            } catch (\Throwable $exception) {
                $this->fail(
                    'View [' . $file->getRelativePathname() . '] does not compile: ' . $exception->getMessage()
                );
            }
        }

        $this->addToAssertionCount(1);
    }
}
