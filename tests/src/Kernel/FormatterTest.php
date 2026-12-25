<?php

declare(strict_types=1);

namespace Drupal\Tests\media_source_namecoach\Kernel;

use Drupal\field\Entity\FieldConfig;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\node\NodeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the "Namecoach Display" formatter.
 */
#[Group('media_source_namecoach')]
#[RunTestsInSeparateProcesses]
class FormatterTest extends NamecoachTestBase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    NodeType::create(['type' => 'profile', 'name' => 'Profile'])->save();
    FieldConfig::create([
      'field_name' => 'field_namecoach_mref',
      'entity_type' => 'node',
      'bundle' => 'profile',
      'settings' => ['handler' => 'default:media'],
    ])->save();
  }

  /**
   * Creates a profile with a NameCoach record.
   */
  protected function createProfile(array $participant = []): NodeInterface {
    $this->answer(self::participant('jane@example.edu', $participant));
    $media = $this->createRecord('jane@example.edu');
    $media->save();
    $node = Node::create(['type' => 'profile', 'title' => 'Jane', 'field_namecoach_mref' => $media]);
    $node->save();
    return $node;
  }

  /**
   * Builds the field with the formatter.
   */
  protected function build(NodeInterface $node, string $format): array {
    return $node->get('field_namecoach_mref')->view([
      'type' => 'namecoach_player',
      'label' => 'hidden',
      'settings' => ['namecoach_format' => $format],
    ]);
  }

  /**
   * Tests that NameCoach's markup is shown as it is.
   */
  #[DataProvider('formats')]
  public function testMarkup(string $format, string $expected): void {
    $build = $this->build($this->createProfile(), $format);
    $this->assertStringContainsString($expected, (string) $this->container->get('renderer')->renderInIsolation($build));
  }

  /**
   * Provides formats and their output.
   */
  public static function formats(): array {
    return [
      'player' => ['namecoach_player', '<img class="nc" src="play.png" onclick="play()">'],
      'iframe' => ['namecoach_iframe', '<iframe src="https://example.com/embed"></iframe>'],
    ];
  }

  /**
   * Tests a profile without a record.
   */
  public function testEmpty(): void {
    $node = Node::create(['type' => 'profile', 'title' => 'Jane']);
    $this->assertArrayNotHasKey(0, $this->build($node, 'namecoach_player'));
  }

  /**
   * Tests the link to the participant's page.
   */
  public function testPageLink(): void {
    $build = $this->build($this->createProfile(), 'namecoach_page');
    $this->assertStringContainsString(
      '<a href="https://example.com/jane-doe">NameCoach page</a>',
      (string) $this->container->get('renderer')->renderInIsolation($build),
    );
  }

  /**
   * Tests that a page is updated when the record changes.
   */
  public function testCacheTags(): void {
    $node = $this->createProfile();
    $build = $this->build($node, 'namecoach_player');
    $this->container->get('renderer')->renderInIsolation($build);
    $this->assertContains('media:' . $node->get('field_namecoach_mref')->target_id, $build['#cache']['tags']);
  }

  /**
   * Tests a record without the value that the format shows.
   */
  public function testMissingValue(): void {
    foreach (['namecoach_player' => 'embed_image', 'namecoach_page' => 'name_badge_link'] as $format => $name) {
      $build = $this->build($this->createProfile([$name => NULL]), $format);
      $this->assertDoesNotMatchRegularExpression('/\S/', (string) $this->container->get('renderer')->renderInIsolation($build), $format);
    }
  }

}
