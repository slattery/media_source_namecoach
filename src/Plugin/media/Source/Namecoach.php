<?php

declare(strict_types=1);

namespace Drupal\media_source_namecoach\Plugin\media\Source;

use Drupal\Component\Serialization\Json;
use Drupal\Core\Entity\Display\EntityFormDisplayInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\media\Attribute\MediaSource;
use Drupal\media\MediaInterface;
use Drupal\media\MediaSourceBase;
use Drupal\media\MediaSourceFieldConstraintsInterface;
use Drupal\media\MediaTypeInterface;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Media source for participant records in the NameCoach API.
 */
#[MediaSource(
  id: 'namecoach',
  label: new TranslatableMarkup('NameCoach'),
  description: new TranslatableMarkup('Provides behaviors and metadata for NameCoach.'),
  allowed_field_types: ['string', 'string_long'],
  default_thumbnail_filename: 'namecoach.png',
)]
class Namecoach extends MediaSourceBase implements MediaSourceFieldConstraintsInterface {

  /**
   * The address of the API's participant search.
   */
  protected const string SEARCH_URL = 'https://www.name-coach.com/api/private/v4/participants/search';

  /**
   * The participants that were looked up, or FALSE if not found, by address.
   *
   * @var array<string, array<string, mixed>|false>
   */
  protected array $participants = [];

  /**
   * The HTTP client.
   */
  protected ClientInterface $httpClient;

  /**
   * The logger.
   */
  protected LoggerInterface $logger;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    $instance = parent::create($container, $configuration, $plugin_id, $plugin_definition);
    $instance->httpClient = $container->get('http_client');
    $instance->logger = $container->get('logger.factory')->get('nc_remote');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function getMetadataAttributes(): array {
    return [
      'first_name' => $this->t('First Name as stored at Name Coach'),
      'last_name' => $this->t('Last Name as stored at Name Coach'),
      'email' => $this->t('Email Address as stored at Name Coach, used as key'),
      'recording_uuid' => $this->t('Taken from recording - for isolation and change tracking'),
      'recording_link' => $this->t('Link to Name Coach audio file'),
      'phonetic_spelling' => $this->t('Phonetic spelling as stored at Name Coach'),
      'notes' => $this->t('Notes as stored at Name Coach'),
      'gender_pronouns' => $this->t('Preferred Pronouns as stored at Name Coach'),
      'photo' => $this->t('URL to image as stored at Name Coach'),
      'thumbnail_uri' => $this->t('URI of the thumbnail - default available'),
      'embed_image' => $this->t('Generated js and markup from NameCoach'),
      'embed_iframe' => $this->t('Generated iframe markup from NameCoach'),
      'name_badge_link' => $this->t('URL to participant page at NameCoach'),
      'default_name' => $this->t('Media item default name'),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getMetadata(MediaInterface $media, $attribute_name) {
    return match ($attribute_name) {
      'first_name',
      'last_name',
      'email',
      'phonetic_spelling',
      'notes',
      'photo',
      'embed_image',
      'embed_iframe',
      'name_badge_link' => $this->getParticipant($media)[$attribute_name] ?? NULL,
      'gender_pronouns' => $this->getParticipant($media)['custom_objects']['gender_pronouns'] ?? NULL,
      'recording_link' => $this->getRecording($media)['link'] ?? NULL,
      'recording_uuid' => $this->getRecording($media)['uuid'] ?? NULL,
      'default_name' => ($this->getParticipant($media)['email'] ?? NULL) ?: parent::getMetadata($media, $attribute_name),
      default => parent::getMetadata($media, $attribute_name),
    };
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state): array {
    $form = parent::buildConfigurationForm($form, $form_state);
    // Show the stored key, so that one from settings.php is not saved here.
    $settings = $this->configFactory->getEditable('media_source_namecoach.settings');
    $overridden = $this->configFactory->get('media_source_namecoach.settings')->hasOverrides('nc_apikey');

    $form['nc_apikey'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Your NameCoach API Key'),
      '#default_value' => $settings->get('nc_apikey'),
      '#required' => !$overridden,
      '#description' => $overridden
        ? $this->t('The key in the settings.php file is used instead of this one.')
        : $this->t('Your NameCoach API key gives you permission to search for participant records.'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state): void {
    $this->configFactory->getEditable('media_source_namecoach.settings')
      ->set('nc_apikey', $form_state->getValue('nc_apikey'))
      ->save();
    parent::submitConfigurationForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function prepareFormDisplay(MediaTypeInterface $type, EntityFormDisplayInterface $display): void {
    parent::prepareFormDisplay($type, $display);
    // The name is generated.
    $display->removeComponent('name');
  }

  /**
   * {@inheritdoc}
   */
  public function getSourceFieldConstraints(): array {
    return ['namecoach' => []];
  }

  /**
   * Returns the link and ID of a participant's recording.
   *
   * @return array{link?: string, uuid?: string}
   *   The link without its query string, and the ID. Empty if the participant
   *   has no recording.
   */
  protected function getRecording(MediaInterface $media): array {
    $link = $this->getParticipant($media)['recording_link'] ?? '';
    if (!preg_match('/(.+recording_([a-f0-9]+)\.mp3)/', $link, $matches)) {
      return [];
    }
    return ['link' => $matches[1], 'uuid' => $matches[2]];
  }

  /**
   * Returns the participant record for a media item's key.
   *
   * @return array<string, mixed>
   *   The record, or an empty array if there is no key or no participant.
   */
  protected function getParticipant(MediaInterface $media): array {
    $field_name = $this->getSourceFieldDefinition($media->bundle->entity)?->getName();
    $email = $field_name && $media->hasField($field_name) ? $this->getSourceFieldValue($media) : NULL;
    // Without a key, the API could return any participant.
    if (!is_string($email) || trim($email, " \n\r\t\v\0") === '') {
      return [];
    }
    $this->participants[$email] ??= $this->search($email);
    return $this->participants[$email] ?: [];
  }

  /**
   * Searches for a participant in the NameCoach API.
   *
   * @param string $email
   *   The participant's email address.
   *
   * @return array<string, mixed>|false
   *   The participant's record, or FALSE if it was not found.
   */
  protected function search(string $email): array|false {
    // Exceptions are not logged in full, as they could contain the API key.
    try {
      $response = $this->httpClient->request('POST', self::SEARCH_URL, [
        'headers' => [
          'accept' => 'application/json',
          'authorization' => (string) $this->configFactory->get('media_source_namecoach.settings')->get('nc_apikey'),
        ],
        'form_params' => [
          'include' => 'embeddables,custom_attributes',
          'icon_code' => '2',
          'email_list' => $email,
        ],
      ]);
      $result = Json::decode((string) $response->getBody());
      if (is_array($result)) {
        return ($result['meta']['total_count'] ?? 0) > 0 ? ($result['participants'][0] ?? FALSE) : FALSE;
      }
      $reason = 'the answer is not valid';
    }
    catch (BadResponseException $e) {
      $reason = 'status ' . $e->getResponse()->getStatusCode();
    }
    catch (GuzzleException) {
      $reason = 'no answer';
    }
    $this->logger->error('Searching the NameCoach API failed: @reason.', ['@reason' => $reason]);
    return FALSE;
  }

}
