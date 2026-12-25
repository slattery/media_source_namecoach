<?php

declare(strict_types=1);

namespace Drupal\Tests\media_source_namecoach\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\media\Entity\MediaType;
use Drupal\media_library\MediaLibraryState;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the settings of the media type, and the type in the media library.
 */
#[Group('media_source_namecoach')]
#[RunTestsInSeparateProcesses]
class MediaTypeTest extends NamecoachTestBase {

  /**
   * Tests opening the NameCoach tab of the media library.
   */
  public function testMediaLibrary(): void {
    $this->setUpCurrentUser([], ['view media', 'create media', 'access content']);
    $state = MediaLibraryState::create('media_library.opener.field_widget', ['nc_remote'], 'nc_remote', 1, [
      'entity_type_id' => 'node',
      'bundle' => 'profile',
      'field_name' => 'field_namecoach_mref',
    ]);
    $build = $this->container->get('media_library.ui_builder')->buildUi($state);
    $this->assertArrayHasKey('content', $build);
  }

  /**
   * Tests that the form changes the stored API key, not an overridden one.
   */
  public function testApiKey(): void {
    $GLOBALS['config']['media_source_namecoach.settings']['nc_apikey'] = 'overridden';
    $this->container->get('config.factory')->reset();

    $form_state = new FormState();
    $form_state->set('operation', 'edit');
    $type = MediaType::load('nc_remote');
    $form_state->set('type', $type);
    $form = $type->getSource()->buildConfigurationForm([], $form_state);
    $this->assertSame('secret', $form['nc_apikey']['#default_value']);
    $this->assertFalse($form['nc_apikey']['#required']);

    $form_state->setValue('nc_apikey', 'new');
    $type->getSource()->submitConfigurationForm($form, $form_state);
    $this->assertSame('new', $this->config('media_source_namecoach.settings')->getOriginal('nc_apikey', FALSE));
  }

}
