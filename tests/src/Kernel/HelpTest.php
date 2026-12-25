<?php

declare(strict_types=1);

namespace Drupal\Tests\media_source_namecoach\Kernel;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests the module's help page and help topic.
 */
#[Group('media_source_namecoach')]
#[RunTestsInSeparateProcesses]
class HelpTest extends NamecoachTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['help'];

  /**
   * Requests a page and returns its HTML.
   */
  protected function getPage(string $path): string {
    $response = $this->container->get('http_kernel')->handle(Request::create($path));
    $this->assertSame(200, $response->getStatusCode());
    return (string) $response->getContent();
  }

  /**
   * Tests that the help page links to the help topic.
   */
  public function testHelp(): void {
    $this->setUpCurrentUser([], ['access help pages']);
    $this->assertStringContainsString(
      'href="/admin/help/topic/media_source_namecoach.records"',
      $this->getPage('/admin/help/media_source_namecoach'),
    );
    $html = $this->getPage('/admin/help/topic/media_source_namecoach.records');
    $this->assertStringContainsString('/admin/structure/media/manage/nc_remote', $html);
    $this->assertStringContainsString('/media/add/nc_remote', $html);
  }

}
