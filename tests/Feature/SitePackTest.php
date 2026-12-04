<?php

declare(strict_types=1);

namespace Voodflow\Voodbuilder\Tests\Feature;

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Voodflow\Vmedia\Models\MediaGallery;
use Voodflow\Vmedia\Models\MediaItem;
use Voodflow\Vmedia\Models\MediaVault;
use Voodflow\Voodbuilder\Enums\PageBuilder;
use Voodflow\Voodbuilder\Models\ChromeLayout;
use Voodflow\Voodbuilder\Models\CustomFont;
use Voodflow\Voodbuilder\Models\ModelIntegration;
use Voodflow\Voodbuilder\Models\NavigationMenu;
use Voodflow\Voodbuilder\Models\NavigationMenuItem;
use Voodflow\Voodbuilder\Models\PageTemplate;
use Voodflow\Voodbuilder\Models\SitePage;
use Voodflow\Voodbuilder\Models\VoodbuilderSettings;
use Voodflow\Voodbuilder\SitePack\ExportScope;
use Voodflow\Voodbuilder\SitePack\ImportMode;
use Voodflow\Voodbuilder\SitePack\ImportOptions;
use Voodflow\Voodbuilder\SitePack\SitePack;
use Voodflow\Voodbuilder\SitePack\SitePackExporter;
use Voodflow\Voodbuilder\SitePack\SitePackImporter;
use Voodflow\Voodbuilder\SitePack\SitePackRegistry;
use Voodflow\Voodbuilder\Support\ThemePresetManager;
use Voodflow\Voodbuilder\Tests\TestCase;

class SitePackTest extends TestCase
{
    private string $workspace;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->workspace = sys_get_temp_dir() . '/voodbuilder-site-pack-' . bin2hex(random_bytes(4));
        File::ensureDirectoryExists($this->workspace);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->workspace);

        parent::tearDown();
    }

    public function test_export_and_import_restore_the_whole_site(): void
    {
        $this->seedSite();

        $zip = $this->workspace . '/site.zip';
        $this->sitePack()->exportZip($zip, ExportScope::all());

        $this->assertFileExists($zip);

        $this->wipeContent();

        $report = $this->sitePack()->importZip($zip, new ImportOptions);

        $this->assertTrue($report->ok());
        $this->assertSame('LED Home', SitePage::query()->where('slug', 'home')->value('title'));

        $page = SitePage::query()->where('slug', 'home')->firstOrFail();
        $this->assertSame('visual', $page->builder->value);
        $this->assertSame('Ciao LED', $page->builder_payload['html']);
        $this->assertSame('default', ChromeLayout::query()->findOrFail($page->chrome_layout_id)->slug);

        $menu = NavigationMenu::query()->where('slug', 'main')->where('locale', 'it')->firstOrFail();
        $items = NavigationMenuItem::query()->where('menu_id', $menu->getKey())->get();

        $this->assertCount(3, $items);
        $this->assertSame(['Home', 'Laboratori'], $items->whereNull('parent_id')->sortBy('sort_order')->pluck('label')->values()->all());

        $lab = $items->firstWhere('label', 'Laboratori');
        $this->assertNotNull($lab);
        $this->assertSame('LED 01', $items->firstWhere('parent_id', $lab->getKey())?->label);
        $this->assertSame('/laboratori/led01', $items->firstWhere('parent_id', $lab->getKey())?->link);

        $this->assertSame('Hero', PageTemplate::query()->value('name'));
        $this->assertSame('LED Site', VoodbuilderSettings::query()->firstOrFail()->data['site_title']);
        $this->assertSame(User::class, ModelIntegration::query()->value('model_class'));
        $this->assertSame('Poppins', CustomFont::query()->value('family'));
        $this->assertTrue(Storage::disk('public')->exists('voodbuilder/fonts/poppins/poppins.woff2'));
    }

    public function test_a_selective_export_only_carries_the_requested_units(): void
    {
        $this->seedSite();

        $zip = $this->workspace . '/selective.zip';
        $result = $this->sitePack()->exportZip($zip, ExportScope::forUnits(['pages:home@it']));

        $this->assertSame(1, $result['counts']['pages']);
        $this->assertArrayNotHasKey('menus', $result['counts']);

        $this->wipeContent();

        $this->sitePack()->importZip($zip, new ImportOptions);

        $this->assertSame(1, SitePage::query()->count());
        $this->assertSame(0, NavigationMenu::query()->count());
    }

    public function test_skip_never_overwrites_and_update_does(): void
    {
        $this->seedSite();

        $zip = $this->workspace . '/site.zip';
        $this->sitePack()->exportZip($zip, ExportScope::all());

        SitePage::query()->where('slug', 'home')->update(['title' => 'Titolo locale']);

        $this->sitePack()->importZip($zip, new ImportOptions(mode: ImportMode::Skip));
        $this->assertSame('Titolo locale', SitePage::query()->where('slug', 'home')->value('title'));

        $this->sitePack()->importZip($zip, new ImportOptions(mode: ImportMode::Update));
        $this->assertSame('LED Home', SitePage::query()->where('slug', 'home')->value('title'));
    }

    public function test_a_dry_run_writes_nothing_but_reports_what_it_would_create(): void
    {
        $this->seedSite();

        $zip = $this->workspace . '/site.zip';
        $this->sitePack()->exportZip($zip, ExportScope::all());

        $this->wipeContent();

        $report = $this->sitePack()->importZip($zip, new ImportOptions(dryRun: true));

        $this->assertGreaterThan(0, $report->created);
        $this->assertSame(0, SitePage::query()->count());
        $this->assertSame(0, NavigationMenu::query()->count());
        $this->assertSame(0, PageTemplate::query()->count());
    }

    public function test_a_page_loses_the_chrome_layout_reference_when_the_layout_is_absent(): void
    {
        $this->seedSite();

        $zip = $this->workspace . '/site.zip';
        $this->sitePack()->exportZip($zip, ExportScope::forUnits(['pages:home@it']));

        SitePage::query()->delete();
        ChromeLayout::query()->delete();

        $report = $this->sitePack()->importZip($zip, new ImportOptions);

        $this->assertTrue($report->ok());
        $this->assertNull(SitePage::query()->where('slug', 'home')->value('chrome_layout_id'));
        $this->assertNotEmpty(array_filter(
            $report->toArray()['messages'],
            static fn (array $message): bool => $message['level'] === 'warning',
        ));
    }

    public function test_duplicate_mode_creates_a_copy_instead_of_overwriting(): void
    {
        $this->seedSite();

        $zip = $this->workspace . '/site.zip';
        $this->sitePack()->exportZip($zip, ExportScope::forUnits(['pages:home@it']));

        $this->sitePack()->importZip($zip, new ImportOptions(mode: ImportMode::Duplicate));

        $this->assertSame(2, SitePage::query()->count());

        $copy = SitePage::query()->where('slug', 'like', 'home-copia%')->firstOrFail();
        $this->assertFalse((bool) $copy->is_home);
    }

    public function test_the_shared_importer_honours_dry_run_and_mode(): void
    {
        $this->seedSite();

        $zip = $this->workspace . '/site.zip';
        $this->sitePack()->exportZip($zip, ExportScope::all());

        SitePage::query()->where('slug', 'home')->update(['title' => 'Titolo locale']);

        $importer = new SitePackImporter($this->sitePack());

        $preview = $importer->import($zip, ImportMode::Update, dryRun: true);
        $this->assertGreaterThan(0, $preview->updated);
        $this->assertSame('Titolo locale', SitePage::query()->where('slug', 'home')->value('title'));

        $applied = $importer->import($zip, ImportMode::Update);
        $this->assertTrue($applied->ok());
        $this->assertSame('LED Home', SitePage::query()->where('slug', 'home')->value('title'));
    }

    public function test_checksums_are_written_with_the_pack(): void
    {
        $this->seedSite();

        $work = $this->workspace . '/tree';
        $this->sitePack()->exportToDirectory($work, ExportScope::all());

        $this->assertFileExists($work . '/manifest.json');
        $this->assertFileExists($work . '/checksums.json');
        $this->assertFileExists($work . '/packages/voodbuilder/pages.json');

        /** @var array<string, string> $checksums */
        $checksums = json_decode((string) file_get_contents($work . '/checksums.json'), true);

        $this->assertArrayHasKey('packages/voodbuilder/pages.json', $checksums);
    }

    /**
     * The import picker lists the units of an archive coming from another
     * installation, so it has to read the pack and not the local database.
     */
    public function test_the_units_of_a_pack_can_be_listed_without_touching_the_database(): void
    {
        $this->seedSite();

        $zip = $this->workspace . '/site.zip';
        $this->sitePack()->exportZip($zip, ExportScope::all());

        $this->wipeContent();

        $groups = $this->sitePack()->unitsInZip($zip);

        $this->assertArrayHasKey('pages', $groups);
        $this->assertSame('Pagine', $groups['pages']['label']);
        $this->assertSame(['pages:home@it'], array_map(
            static fn ($unit): string => $unit->key,
            $groups['pages']['units'],
        ));
        $this->assertSame('LED Home', $groups['pages']['units'][0]->label);

        $this->assertArrayHasKey('menus', $groups);
        $this->assertSame('Main', $groups['menus']['units'][0]->label);
        $this->assertArrayHasKey('fonts', $groups);
        $this->assertSame('Poppins', $groups['fonts']['units'][0]->label);
    }

    public function test_the_units_of_the_running_site_are_grouped_by_module(): void
    {
        $this->seedSite();

        $groups = $this->sitePack()->unitGroups();

        $this->assertArrayHasKey('pages', $groups);
        $this->assertSame(['pages:home@it'], array_map(
            static fn ($unit): string => $unit->key,
            $groups['pages']['units'],
        ));

        // An empty module never shows an empty accordion in the picker.
        foreach ($groups as $group) {
            $this->assertNotSame([], $group['units']);
        }
    }

    public function test_the_exporter_shared_with_the_admin_page_builds_the_pack(): void
    {
        $this->seedSite();

        $path = $this->workspace . '/shared.zip';

        $result = (new SitePackExporter($this->sitePack()))->export(
            unitKeys: ['pages:home@it'],
            label: 'led',
            zipPath: $path,
        );

        $this->assertFileExists($path);
        $this->assertSame(1, $result['counts']['pages']);
        $this->assertArrayNotHasKey('menus', $result['counts']);
    }

    public function test_referenced_media_travel_with_the_pack_and_rewrite_src_on_import(): void
    {
        $this->seedSite();

        $media = $this->storeVaultImage('hero.jpg', 'fake-jpeg-bytes');
        $uuid = (string) $media->uuid;
        $sourceUrl = 'https://source.example/storage/old/' . $uuid . '/hero.jpg';

        SitePage::query()->where('slug', 'home')->update([
            'builder_payload' => [
                'html' => '<img src="' . $sourceUrl . '" data-vb-media-uuid="' . $uuid . '" alt="Hero">',
                'css' => '',
                'js' => '',
            ],
        ]);

        $work = $this->workspace . '/with-media';
        $result = $this->sitePack()->exportToDirectory($work, ExportScope::all());

        $this->assertTrue($result['manifest']['media']['included']);
        $this->assertSame(1, $result['manifest']['media']['reference_count']);
        $this->assertSame('vmedia', $result['manifest']['media']['bridge']);
        $this->assertFileExists($work . '/media/catalog.json');

        /** @var array{items: list<array{uuid: string, pack_path: string}>} $catalog */
        $catalog = json_decode((string) file_get_contents($work . '/media/catalog.json'), true);
        $this->assertCount(1, $catalog['items']);
        $this->assertSame($uuid, $catalog['items'][0]['uuid']);
        $this->assertFileExists($work . '/' . $catalog['items'][0]['pack_path']);

        $zip = $this->workspace . '/with-media.zip';
        $this->sitePack()->exportZip($zip, ExportScope::all());

        $this->wipeContent();
        MediaItem::query()->forceDelete();

        $report = $this->sitePack()->importZip($zip, new ImportOptions);
        $this->assertTrue($report->ok());

        $restored = MediaItem::query()->where('uuid', $uuid)->first();
        $this->assertNotNull($restored);

        $expectedUrl = Storage::disk((string) $restored->disk)->url($restored->getKey() . '/' . $restored->file_name);
        $html = (string) (SitePage::query()->where('slug', 'home')->value('builder_payload')['html'] ?? '');
        $this->assertStringContainsString('data-vb-media-uuid="' . $uuid . '"', $html);
        $this->assertStringContainsString($expectedUrl, $html);
        $this->assertStringNotContainsString($sourceUrl, $html);
    }

    public function test_skip_mode_still_applies_the_active_theme_preset_from_the_pack(): void
    {
        $this->seedSite();

        $preset = [
            'schema' => 'voodbuilder-theme-preset/1',
            'id' => 'led-brand',
            'label' => 'LED Brand',
            'description' => null,
            'site_pages_theme' => 'docs',
            'channel_themes' => [],
            'colors' => [],
            'bundled' => false,
        ];

        VoodbuilderSettings::query()->firstOrFail()->update([
            'data' => [
                'site_title' => 'LED Site',
                'theme_mode' => 'light',
                'sub_theme' => 'docs',
                'theme_presets' => [$preset],
                'active_theme_preset_id' => 'led-brand',
                'sub_theme_colors' => [],
                'content_channel_sub_themes' => [],
            ],
        ]);
        VoodbuilderSettings::clearCache();

        $zip = $this->workspace . '/theme.zip';
        $this->sitePack()->exportZip($zip, ExportScope::forUnits(['settings:site']));

        // Target already has the default settings shape (keys present, theme unset).
        VoodbuilderSettings::query()->delete();
        VoodbuilderSettings::query()->create([
            'data' => array_merge(VoodbuilderSettings::defaults(), [
                'site_title' => 'Locale',
            ]),
        ]);
        VoodbuilderSettings::clearCache();

        $this->assertSame('site', VoodbuilderSettings::get('sub_theme'));
        $this->assertNull(VoodbuilderSettings::get('active_theme_preset_id'));

        $this->sitePack()->importZip($zip, new ImportOptions(mode: ImportMode::Skip));
        VoodbuilderSettings::clearCache();

        $this->assertSame('led-brand', VoodbuilderSettings::get('active_theme_preset_id'));
        $this->assertSame('docs', VoodbuilderSettings::get('sub_theme'));
        $this->assertNotNull(ThemePresetManager::find('led-brand'));
        // Skip keeps unrelated local keys.
        $this->assertSame('Locale', VoodbuilderSettings::get('site_title'));
    }

    private function seedSite(): void
    {
        $layout = ChromeLayout::query()->create([
            'name' => 'Default',
            'slug' => 'default',
            'html' => '<div>{{{content}}}</div>',
            'enabled' => true,
            'is_default' => true,
        ]);

        SitePage::query()->create([
            'title' => 'LED Home',
            'slug' => 'home',
            'locale' => 'it',
            'builder' => PageBuilder::Visual,
            'builder_payload' => ['html' => 'Ciao LED', 'css' => '', 'js' => ''],
            'layout' => 'landing',
            'chrome_layout_id' => $layout->getKey(),
            'is_home' => true,
            'published' => true,
            'published_at' => now(),
        ]);

        $menu = NavigationMenu::query()->create([
            'name' => 'Main',
            'slug' => 'main',
            'locale' => 'it',
        ]);

        $lab = NavigationMenuItem::query()->create([
            'menu_id' => $menu->getKey(),
            'label' => 'Laboratori',
            'type' => 'group',
            'link' => 'laboratori',
            'sort_order' => 1,
        ]);

        NavigationMenuItem::query()->create([
            'menu_id' => $menu->getKey(),
            'label' => 'Home',
            'type' => 'page',
            'link' => 'home',
            'sort_order' => 0,
        ]);

        NavigationMenuItem::query()->create([
            'menu_id' => $menu->getKey(),
            'parent_id' => $lab->getKey(),
            'label' => 'LED 01',
            'type' => 'url',
            'link' => '/laboratori/led01',
            'sort_order' => 0,
        ]);

        PageTemplate::query()->create([
            'name' => 'Hero',
            'category' => 'Layout',
            'html' => '<section>Hero</section>',
            'css' => '',
            'js' => '',
        ]);

        VoodbuilderSettings::query()->create([
            'data' => ['site_title' => 'LED Site', 'theme_mode' => 'light'],
        ]);

        ModelIntegration::query()->create([
            'name' => 'Utenti',
            'model_class' => User::class,
            'fields' => ['name' => 'Nome'],
        ]);

        $font = CustomFont::query()->create([
            'family' => 'Poppins',
            'slug' => 'poppins',
            'category' => 'sans-serif',
            'stack' => "'Poppins', sans-serif",
            'weights' => [400],
            'files' => [[
                'path' => 'voodbuilder/fonts/poppins/poppins.woff2',
                'name' => 'poppins.woff2',
                'weight' => 400,
                'style' => 'normal',
                'format' => 'woff2',
            ]],
            'is_active' => true,
        ]);

        Storage::disk('public')->put('voodbuilder/fonts/poppins/poppins.woff2', 'fake-font-bytes');
        $font->save();
    }

    private function wipeContent(): void
    {
        NavigationMenuItem::query()->delete();
        NavigationMenu::query()->delete();
        SitePage::query()->delete();
        ChromeLayout::query()->delete();
        PageTemplate::query()->delete();
        ModelIntegration::query()->forceDelete();
        CustomFont::query()->delete();
        VoodbuilderSettings::query()->delete();
    }

    private function sitePack(): SitePack
    {
        return new SitePack(new SitePackRegistry);
    }

    private function storeVaultImage(string $fileName, string $bytes): MediaItem
    {
        $vault = MediaVault::current();
        MediaGallery::default();

        $uuid = (string) Str::uuid();
        $relative = $vault->getKey() . '/' . $fileName;
        Storage::disk('public')->put($relative, $bytes);

        $media = new MediaItem;
        $media->forceFill([
            'model_type' => $vault->getMorphClass(),
            'model_id' => $vault->getKey(),
            'uuid' => $uuid,
            'collection_name' => MediaGallery::COLLECTION_IMAGES,
            'name' => pathinfo($fileName, PATHINFO_FILENAME),
            'file_name' => $fileName,
            'mime_type' => 'image/jpeg',
            'disk' => 'public',
            'conversions_disk' => 'public',
            'size' => strlen($bytes),
            'manipulations' => [],
            'custom_properties' => [],
            'generated_conversions' => [],
            'responsive_images' => [],
            'order_column' => 1,
        ]);
        $media->save();

        return $media->fresh();
    }
}
