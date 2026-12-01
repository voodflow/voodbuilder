<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use Voodflow\Voodbuilder\Support\Editor\EditorCanvas;
use Voodflow\Voodbuilder\Support\ThemePalette;
use Voodflow\Voodbuilder\Tests\TestCase;

/**
 * The canvas stylesheet must survive GrapesJS' CSS parser.
 *
 * Grapes re-reads every stylesheet in the iframe and splits selector lists on
 * commas, so `footer :is(.text-vp-text-1, .text-vp-text-2)` leaked a bare
 * `.text-vp-text-2` rule carrying footer colours: the "Ricordami" label was
 * painted white on the light canvas while the published page stayed readable.
 */
final class CanvasSelectorExpansionTest extends TestCase
{
    #[Test]
    public function is_groups_are_expanded_into_plain_selectors(): void
    {
        $css = ThemePalette::expandIsSelectors(
            'footer :is(.text-vp-text-1,.text-vp-text-2){color:red}',
        );

        $this->assertSame('footer .text-vp-text-1,footer .text-vp-text-2{color:red}', $css);
    }

    #[Test]
    public function nested_is_groups_and_suffixes_are_expanded(): void
    {
        $css = ThemePalette::expandIsSelectors(
            'header :is(a,button).text-vp-text-2:not(:where([role="menu"])){color:blue}',
        );

        $this->assertStringNotContainsString(':is(', $css);
        $this->assertStringContainsString('header a.text-vp-text-2:not(:where([role="menu"]))', $css);
        $this->assertStringContainsString('header button.text-vp-text-2:not(:where([role="menu"]))', $css);
    }

    #[Test]
    public function the_canvas_palette_never_ships_a_bare_text_token_selector(): void
    {
        $css = ThemePalette::cssForCanvas('site');

        $this->assertStringNotContainsString(':is(', $css);
        // The regression: a top-level `.text-vp-text-2` rule inheriting footer colours.
        $this->assertDoesNotMatchRegularExpression('/^\.text-vp-text-2\s*,/m', $css);
        $this->assertMatchesRegularExpression(
            '/footer \.text-vp-text-2\s*\{color:var\(--vx-footer-muted/',
            str_replace(["\n", '  '], '', $css),
        );
    }

    #[Test]
    public function the_canvas_frame_style_never_ships_functional_pseudo_groups(): void
    {
        $this->assertStringNotContainsString(':is(', EditorCanvas::frameStyle('site'));
    }
}
