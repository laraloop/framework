<?php

namespace Laraloop\Tests\Unit;

use InvalidArgumentException;
use Laraloop\Support\PresentationUrl;
use Laraloop\Tests\TestCase;

class PresentationUrlTest extends TestCase
{
    public function test_only_web_urls_and_single_slash_root_paths_are_accepted(): void
    {
        foreach (['https://example.test/a?b=1#c', 'http://localhost:8011/', 'HTTPS://example.test', '/', '/a%20b?x=1#c'] as $url) {
            $this->assertSame($url, PresentationUrl::validate($url, 'value'));
        }
        foreach ([null, ''] as $url) {
            $this->assertNull(PresentationUrl::validate($url, 'value'));
        }
        foreach (["/bad\xff", false, 1, [], new \stdClass, '//host/a', '///a', 'javascript:alert(1)', 'data:image/png;base64,xx', 'blob:https://host/id', 'mailto:a@b.test', 'tel:123', 'page/a', '#fragment', 'https://', '/a b', "/a\n", "/a\t", '/a\\b', 'https://example.test\\a', ' /a', "https://example.test/\x7f"] as $url) {
            try {
                PresentationUrl::validate($url, 'value');
                $this->fail('Unsafe URL accepted');
            } catch (InvalidArgumentException $error) {
                $this->assertStringContainsString('value', $error->getMessage());
            }
        }
    }
}
