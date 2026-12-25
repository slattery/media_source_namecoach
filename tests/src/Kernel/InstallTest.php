<?php

declare(strict_types=1);

namespace Drupal\Tests\media_source_namecoach\Kernel;

use Drupal\Core\Entity\Entity\EntityFormMode;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests installing and uninstalling the module.
 */
#[Group('media_source_namecoach')]
#[RunTestsInSeparateProcesses]
class InstallTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installSchema('user', ['users_data']);
  }

  /**
   * Tests that the module installs with only its declared dependencies.
   */
  public function testInstallUninstall(): void {
    $this->container->get('module_installer')->install(['media_source_namecoach']);

    $type = \Drupal::entityTypeManager()->getStorage('media_type')->load('nc_remote');
    $this->assertSame('namecoach', $type->getSource()->getPluginId());
    $this->assertSame(
      '[media:field_media_namecoach_lastname] - [media:field_media_namecoach_emailkey]',
      \Drupal::config('auto_entitylabel.settings.media.nc_remote')->get('pattern'),
    );
    foreach (['form_display' => ['default', 'media_library'], 'view_display' => ['default', 'media_library']] as $kind => $modes) {
      foreach ($modes as $mode) {
        $this->assertFalse(\Drupal::config("core.entity_$kind.media.nc_remote.$mode")->isNew(), "$kind $mode");
      }
    }
    $this->assertFileExists('public://media-icons/generic/namecoach.png');

    // These need a module or a form mode that this site does not have.
    $this->assertTrue(\Drupal::config('language.content_settings.media.nc_remote')->isNew());
    $this->assertTrue(\Drupal::config('core.entity_form_display.media.nc_remote.ief_abbreviated')->isNew());

    \Drupal::service('module_installer')->uninstall(['media_source_namecoach']);
    $this->assertFalse(\Drupal::moduleHandler()->moduleExists('media_source_namecoach'));
    $this->assertTrue(\Drupal::config('media.type.nc_remote')->isNew());
    $this->assertTrue(\Drupal::config('media_source_namecoach.settings')->isNew());

    // Installing again must not fail on anything that was left behind.
    \Drupal::service('module_installer')->install(['media_source_namecoach']);
    $this->assertFalse(\Drupal::config('media.type.nc_remote')->isNew());
  }

  /**
   * Tests the settings that are only added if the site can use them.
   */
  public function testOptionalConfiguration(): void {
    $this->container->get('module_installer')->install(['language', 'media']);
    EntityFormMode::create([
      'id' => 'media.ief_abbreviated',
      'label' => 'Abbreviated',
      'targetEntityType' => 'media',
    ])->save();
    \Drupal::service('module_installer')->install(['media_source_namecoach']);

    $this->assertFalse(\Drupal::config('language.content_settings.media.nc_remote')->isNew());
    $this->assertFalse(\Drupal::config('core.entity_form_display.media.nc_remote.ief_abbreviated')->isNew());
  }

}
