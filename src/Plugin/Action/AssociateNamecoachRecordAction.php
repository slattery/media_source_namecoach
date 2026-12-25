<?php

declare(strict_types=1);

namespace Drupal\media_source_namecoach\Plugin\Action;

use Drupal\Component\Render\MarkupInterface;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Action\Attribute\Action;
use Drupal\Core\Entity\EntityStorageException;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Utility\Error;
use Drupal\media\MediaInterface;
use Drupal\node\NodeInterface;
use Drupal\views_bulk_operations\Action\ViewsBulkOperationsActionBase;
use Drupal\views_bulk_operations\Action\ViewsBulkOperationsPreconfigurationInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Finds the NameCoach record of a profile, and adds it to the profile.
 */
#[Action(
  id: 'media_source_namecoach_associate_record_entity',
  label: new TranslatableMarkup('Fetch and associate a Namecoach record to entity'),
  type: 'node',
)]
class AssociateNamecoachRecordAction extends ViewsBulkOperationsActionBase implements ViewsBulkOperationsPreconfigurationInterface, ContainerFactoryPluginInterface {

  public function __construct(
    array $configuration,
    string $plugin_id,
    mixed $plugin_definition,
    protected EntityTypeManagerInterface $entityTypeManager,
    protected LanguageManagerInterface $languageManager,
    protected LoggerInterface $logger,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): self {
    return new self(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('entity_type.manager'),
      $container->get('language_manager'),
      $container->get('logger.factory')->get('nc_remote'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function execute(mixed $entity = NULL): MarkupInterface {
    if (!$entity instanceof NodeInterface) {
      return $this->t('Action can only be performed on nodes.');
    }
    if (!$entity->hasField('field_namecoach_mref')) {
      return $this->t('Node %type does not have the Namecoach reference field.', ['%type' => $entity->bundle()]);
    }
    $email = $entity->hasField('field_contact_email') ? $entity->get('field_contact_email')->getString() : '';
    if ($email === '') {
      return $this->notice($this->t('Profile has no key to use for a Namecoach lookup'));
    }
    $arguments = [':keymail' => $email];

    $existing = $entity->get('field_namecoach_mref')->referencedEntities()[0] ?? NULL;
    if ($existing && !$existing instanceof MediaInterface) {
      return $this->notice($this->t('Field has stored a non-Media for :keymail.', $arguments));
    }
    if ($existing && $existing->bundle() !== 'nc_remote') {
      return $this->notice($this->t('Field has stored a non Namecoach object for :keymail.', $arguments));
    }
    if ($existing && ($this->configuration['nc_skipdate'] ?? 'nc_skipdate_skip') === 'nc_skipdate_skip') {
      return $this->notice($this->t('Existing record found for :keymail, skipping...', $arguments));
    }

    $record = $this->entityTypeManager->getStorage('media')->create([
      'bundle' => 'nc_remote',
      'uid' => $entity->getOwnerId(),
      'langcode' => $this->languageManager->getDefaultLanguage()->getId(),
      'field_media_namecoach_emailkey' => $entity->get('field_contact_email')->getValue(),
    ]);
    assert($record instanceof MediaInterface);
    if (empty($record->getSource()->getMetadata($record, 'recording_link'))) {
      return $this->notice($this->t('Media entry invalid for :keymail.', $arguments));
    }

    try {
      $record->save();
      $entity->set('field_namecoach_mref', $record);
      $entity->save();
    }
    catch (EntityStorageException $e) {
      Error::logException($this->logger, $e);
      return $this->t('The Namecoach record for :keymail could not be saved.', $arguments);
    }
    return $this->t('A Namecoach record was added to the profile for :keymail', $arguments);
  }

  /**
   * Logs a message, and returns it.
   */
  protected function notice(TranslatableMarkup $message): TranslatableMarkup {
    $this->logger->notice($message->getUntranslatedString(), $message->getArguments());
    return $message;
  }

  /**
   * {@inheritdoc}
   */
  public function access($object, ?AccountInterface $account = NULL, $return_as_object = FALSE): bool|AccessResultInterface {
    $result = $object->access('update', $account, TRUE);
    return $return_as_object ? $result : $result->isAllowed();
  }

  /**
   * {@inheritdoc}
   */
  public function buildPreConfigurationForm(array $form, array $values, FormStateInterface $form_state): array {
    $form['nc_skipdate'] = [
      '#type' => 'select',
      '#title' => $this->t('Skip or update when we find a Namecoach record reference on a node?'),
      '#options' => [
        'nc_skipdate_skip' => $this->t('Skip existing records'),
        'nc_skipdate_update' => $this->t('Update/replace existing records'),
      ],
      '#default_value' => $values['nc_skipdate'] ?? 'nc_skipdate_skip',
    ];
    return $form;
  }

}
