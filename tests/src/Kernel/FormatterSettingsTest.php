<?php

declare(strict_types=1);

namespace Drupal\Tests\media_source_namecoach\Kernel;

use Drupal\Core\Field\FormatterInterface;
use Drupal\Core\Form\FormState;
use Drupal\field\Entity\FieldConfig;
use Drupal\node\Entity\NodeType;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the settings of the "Namecoach Display" formatter.
 */
#[Group('media_source_namecoach')]
#[RunTestsInSeparateProcesses]
class FormatterSettingsTest extends NamecoachTestBase {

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
   * Returns the formatter with a setting.
   */
  protected function formatter(string $format): FormatterInterface {
    return $this->container->get('plugin.manager.field.formatter')->getInstance([
      'field_definition' => FieldConfig::loadByName('node', 'profile', 'field_namecoach_mref'),
      'view_mode' => 'default',
      'configuration' => ['type' => 'namecoach_player', 'settings' => ['namecoach_format' => $format]],
    ]);
  }

  /**
   * Tests the options of the settings form.
   */
  public function testSettings(): void {
    $form = $this->formatter('namecoach_player')->settingsForm([], new FormState());
    $this->assertSame(
      ['namecoach_player', 'namecoach_iframe', 'namecoach_page'],
      array_keys($form['namecoach_format']['#options']),
    );
    $this->assertSame('namecoach_player', $form['namecoach_format']['#default_value']);
  }

  /**
   * Tests that the settings form shows the stored setting.
   */
  public function testStoredSetting(): void {
    $form = $this->formatter('namecoach_iframe')->settingsForm([], new FormState());
    $this->assertSame('namecoach_iframe', $form['namecoach_format']['#default_value']);
  }

}
