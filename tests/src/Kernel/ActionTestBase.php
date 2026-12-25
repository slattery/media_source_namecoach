<?php

declare(strict_types=1);

namespace Drupal\Tests\media_source_namecoach\Kernel;

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\media\Entity\Media;
use Drupal\media\MediaInterface;
use Drupal\media_source_namecoach\Plugin\Action\AssociateNamecoachRecordAction;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\node\NodeInterface;
use Drupal\user\UserInterface;

/**
 * Base class for tests of the bulk action.
 */
abstract class ActionTestBase extends NamecoachTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['views_bulk_operations'];

  /**
   * The owner of the profiles.
   */
  protected UserInterface $owner;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->owner = $this->createUser();
    foreach (['profile', 'page'] as $type) {
      NodeType::create(['type' => $type, 'name' => $type])->save();
    }
    FieldStorageConfig::create([
      'field_name' => 'field_contact_email',
      'entity_type' => 'node',
      'type' => 'string',
    ])->save();
    foreach (['field_contact_email', 'field_namecoach_mref'] as $name) {
      FieldConfig::create([
        'field_name' => $name,
        'entity_type' => 'node',
        'bundle' => 'profile',
      ])->save();
    }
  }

  /**
   * Creates a profile.
   */
  protected function createProfile(?string $email, ?Media $record = NULL): NodeInterface {
    $node = Node::create([
      'type' => 'profile',
      'title' => 'Profile',
      'uid' => $this->owner->id(),
      'field_contact_email' => $email,
      'field_namecoach_mref' => $record,
    ]);
    $node->save();
    return $node;
  }

  /**
   * Creates the action.
   */
  protected function action(array $configuration = ['nc_skipdate' => 'nc_skipdate_skip']): AssociateNamecoachRecordAction {
    $action = $this->container->get('plugin.manager.views_bulk_operations_action')
      ->createInstance('media_source_namecoach_associate_record_entity', $configuration);
    $this->assertInstanceOf(AssociateNamecoachRecordAction::class, $action);
    $context = ['sandbox' => []];
    $action->setContext($context);
    return $action;
  }

  /**
   * Returns the record that is stored in a profile.
   */
  protected function storedRecord(NodeInterface $profile): MediaInterface {
    $record = Node::load($profile->id())->get('field_namecoach_mref')->entity;
    $this->assertInstanceOf(MediaInterface::class, $record);
    return $record;
  }

  /**
   * Runs the action, and returns its message.
   */
  protected function runAction(?object $entity, array $configuration = ['nc_skipdate' => 'nc_skipdate_skip']): string {
    return strip_tags((string) $this->action($configuration)->execute($entity));
  }

}
