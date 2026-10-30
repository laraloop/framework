<?php

namespace Laraloop\Tests\Unit;

use Illuminate\Config\Repository;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Translation\FileLoader;
use Illuminate\Translation\Translator;
use InvalidArgumentException;
use Laraloop\Localization\UiCatalog;
use PHPUnit\Framework\TestCase;

class UiCatalogTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/laraloop-catalog-'.bin2hex(random_bytes(6));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->directory);
    }

    private function catalog(string $path, array $messages): void
    {
        $file = $this->directory.'/'.$path.'.php';
        (new Filesystem)->ensureDirectoryExists(dirname($file));
        file_put_contents($file, '<?php return '.var_export($messages, true).';');
    }

    private function compose(mixed $groups = [], string $locale = 'it', string $fallback = 'en'): array
    {
        $loader = new FileLoader(new Filesystem, $this->directory.'/host');
        $loader->addNamespace('laraloop', dirname(__DIR__, 2).'/resources/lang');
        $loader->addNamespace('editor', $this->directory.'/editor');
        $translator = new Translator($loader, $locale);
        $translator->setFallback($fallback);

        return (new UiCatalog($translator, new Repository(['laraloop' => ['ui_catalogs' => $groups]])))->data();
    }

    public function test_loader_preserves_literal_keys_host_overrides_and_ordered_namespaced_groups(): void
    {
        $this->catalog('host/vendor/laraloop/it/ui', ['@laraloop.save' => 'Salva modifiche']);
        $this->catalog('editor/it/ui', ['@editor.literal.key' => 'Originale', '@shared' => 'Package']);
        $this->catalog('host/vendor/editor/it/ui', ['@editor.literal.key' => 'Host']);
        $this->catalog('host/it/editor', ['@shared' => 'Finale']);
        $this->catalog('host/it/private', ['@secret' => 'Not exposed']);
        $data = $this->compose(['editor::ui', 'editor']);
        self::assertSame('it', $data['locale']);
        self::assertSame('Salva modifiche', $data['messages']['@laraloop.save']);
        self::assertSame('Annulla', $data['messages']['@laraloop.cancel']);
        self::assertSame('Host', $data['messages']['@editor.literal.key']);
        self::assertSame('Finale', $data['messages']['@shared']);
        self::assertArrayNotHasKey('@secret', $data['messages']);
        self::assertSame('Package', $this->compose(['editor', 'editor::ui'])['messages']['@shared']);
    }

    public function test_fallback_is_per_key_language_precedes_group_order_and_native_overrides_never_cross_locales(): void
    {
        $this->catalog('editor/it/ui', ['@editor.title' => 'Italiano']);
        $this->catalog('host/en/editor', ['@editor.title' => 'English later group', '@english' => 'English', '@astryx.pagination.next' => 'English override']);
        $this->catalog('host/fr/editor', ['@fallback' => 'Français', '@english' => 'Français first']);
        $this->catalog('host/it/editor', ['@astryx.pagination.previous' => 'Indietro']);
        $messages = $this->compose(['editor::ui', 'editor'], 'it', 'fr')['messages'];
        self::assertSame('Italiano', $messages['@editor.title']);
        self::assertSame('Français', $messages['@fallback']);
        self::assertSame('Français first', $messages['@english']);
        self::assertArrayNotHasKey('@astryx.pagination.next', $messages);
        self::assertSame('Indietro', $messages['@astryx.pagination.previous']);
        self::assertSame('English override', $this->compose(['editor'], 'en')['messages']['@astryx.pagination.next']);
        self::assertSame('English', $this->compose(['editor'], 'it')['messages']['@english']);
        self::assertSame('Save', $this->compose([], 'it_IT', 'it_IT')['messages']['@laraloop.save']);
        self::assertSame('it-IT', $this->compose([], 'it_IT')['locale']);
    }

    public function test_icu_templates_are_transported_without_interpretation(): void
    {
        $message = '{count, plural, one {# word} other {# words}}';
        $this->catalog('host/en/editor', ['@editor.count' => $message]);
        self::assertSame($message, $this->compose(['editor'])['messages']['@editor.count']);
    }

    public function test_invalid_groups_are_configuration_errors(): void
    {
        foreach (['editor', ['key' => 'editor'], ['../private'], ['editor.ui'], [12], ['editor::']] as $groups) {
            try {
                $this->compose($groups);
                self::fail('Invalid catalog configuration was accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertNotSame('', $exception->getMessage());
            }
        }
    }

    public function test_non_string_or_nested_entries_are_configuration_errors(): void
    {
        foreach ([['nested' => ['text' => 'No']], ['number' => 3], [0 => 'No'], ['' => 'No']] as $messages) {
            $this->catalog('host/it/editor', $messages);
            try {
                $this->compose(['editor']);
                self::fail('Invalid UI map was accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertStringContainsString('flat string map', $exception->getMessage());
            }
        }
    }
}
