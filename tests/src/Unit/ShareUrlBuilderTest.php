<?php

namespace Drupal\Tests\webshare\Unit;

use Drupal\Tests\UnitTestCase;
use Drupal\webshare\ShareUrlBuilder;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;

/**
 * Builds share links.
 *
 * @coversDefaultClass \Drupal\webshare\ShareUrlBuilder
 * @group webshare
 */
#[CoversClass(ShareUrlBuilder::class)]
#[Group('webshare')]
class ShareUrlBuilderTest extends UnitTestCase {

  /**
   * Placeholders are URL-encoded; custom templates are left alone.
   */
  public function testPlaceholders(): void {
    $url = 'https://example.com/a b?x=1&y=2';
    $this->assertSame(
        'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode($url),
        ShareUrlBuilder::build('https://www.linkedin.com/sharing/share-offsite/?url=[url]', 'linkedin', TRUE, $url, 'Title')
    );
    $this->assertSame(
        'https://x.com/intent/tweet?text=Caf%C3%A9%20%26%20bar&url=' . rawurlencode($url),
        ShareUrlBuilder::build('https://x.com/intent/tweet?text=[title]&url=[url]', 'x', TRUE, $url, 'Café & bar')
    );
    // Custom platforms get the placeholders but no extras.
    $this->assertSame(
        'https://example.org/s?u=' . rawurlencode($url) . '&t=T&s=Sum&h=a%2Cb&v=me',
        ShareUrlBuilder::build('https://example.org/s?u=[url]&t=[title]&s=[text]&h=[hashtags]&v=[via]', 'mine', FALSE, $url, 'T', 'Sum', 'a, #b', 'me')
    );
    // The copy button gets the page URL.
    $this->assertSame($url, ShareUrlBuilder::build('', 'copy', TRUE, $url, 'T'));
  }

  /**
   * X hashtags and via, hashtags in other texts, the email summary.
   */
  public function testExtras(): void {
    $url = 'https://example.com/n';
    $this->assertSame(
        'https://x.com/intent/tweet?text=T&url=' . rawurlencode($url) . '&hashtags=drupal%2Ctesting&via=webshipco',
        ShareUrlBuilder::build('https://x.com/intent/tweet?text=[title]&url=[url]', 'x', TRUE, $url, 'T', '', '#drupal, testing', 'webshipco')
    );
    $this->assertSame(
        'https://bsky.app/intent/compose?text=T%20%23drupal%20' . rawurlencode($url),
        ShareUrlBuilder::build('https://bsky.app/intent/compose?text=[title]%20[url]', 'bluesky', TRUE, $url, 'T', '', 'drupal')
    );
    $this->assertSame(
        'mailto:?subject=T&body=' . rawurlencode("Read this\n\n" . $url),
        ShareUrlBuilder::build('mailto:?subject=[title]&body=[url]', 'email', TRUE, $url, 'T', 'Read this')
    );
    // Without the settings the links are as before.
    $this->assertSame(
        'https://x.com/intent/tweet?text=T&url=' . rawurlencode($url),
        ShareUrlBuilder::build('https://x.com/intent/tweet?text=[title]&url=[url]', 'x', TRUE, $url, 'T')
    );
  }

  /**
   * UTM parameters keep the query and the fragment.
   */
  public function testUtm(): void {
    $utm = ['source' => '[platform]', 'medium' => 'social', 'campaign' => 'webshare'];
    $this->assertSame('https://example.com/n?utm_source=x&utm_medium=social&utm_campaign=webshare', ShareUrlBuilder::withUtm('https://example.com/n', 'x', $utm));
    $this->assertSame('https://example.com/n?a=1&utm_source=reddit&utm_medium=social&utm_campaign=webshare#part', ShareUrlBuilder::withUtm('https://example.com/n?a=1#part', 'reddit', $utm));
    $this->assertSame('https://example.com/n', ShareUrlBuilder::withUtm('https://example.com/n', 'x', ['source' => '', 'medium' => '', 'campaign' => '']));
  }
}
