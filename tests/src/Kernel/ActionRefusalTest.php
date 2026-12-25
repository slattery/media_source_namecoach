<?php

declare(strict_types=1);

namespace Drupal\Tests\media_source_namecoach\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\field\Entity\FieldConfig;
use Drupal\media\Entity\Media;
use Drupal\node\Entity\Node;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the bulk action's settings, access and messages.
 */
#[Group('media_source_namecoach')]
#[RunTestsInSeparateProcesses]
class ActionRefusalTest extends ActionTestBase {

  /**
   * Tests content that the action can't add a record to.
   */
  public function testNothingToAdd(): void {
    $this->assertSame('Action can only be performed on nodes.', $this->runAction(NULL));
    $page = Node::create(['type' => 'page', 'title' => 'Page']);
    $this->assertStringContainsString('Node page does not have the Namecoach reference field', $this->runAction($page));
    $this->assertSame('Profile has no key to use for a Namecoach lookup', $this->runAction($this->createProfile(NULL)));

    $this->answer();
    $profile = $this->createProfile('nobody@example.edu');
    $this->assertSame('Media entry invalid for nobody@example.edu.', $this->runAction($profile));
    $this->assertTrue($profile->get('field_namecoach_mref')->isEmpty());
    $this->assertSame([], Media::loadMultiple());
  }

  /**
   * Tests that the action needs access to edit the node.
   */
  public function testAccess(): void {
    $profile = $this->createProfile('jane@example.edu');
    $this->assertFalse($this->action()->access($profile, $this->createUser(['access content'])));
    $this->assertTrue($this->action()->access($profile, $this->createUser(['access content', 'edit any profile content'])));
  }

  /**
   * Tests the settings in the view.
   */
  public function testPreConfiguration(): void {
    $form = $this->action()->buildPreConfigurationForm([], [], new FormState());
    $this->assertSame('nc_skipdate_skip', $form['nc_skipdate']['#default_value']);
    $this->assertSame(['nc_skipdate_skip', 'nc_skipdate_update'], array_keys($form['nc_skipdate']['#options']));
  }

  /**
   * Tests content that has the reference field, but no address field.
   */
  public function testNoAddressField(): void {
    FieldConfig::create([
      'field_name' => 'field_namecoach_mref',
      'entity_type' => 'node',
      'bundle' => 'page',
    ])->save();
    $page = Node::create(['type' => 'page', 'title' => 'Page']);
    $this->assertSame('Profile has no key to use for a Namecoach lookup', $this->runAction($page));
  }

}
