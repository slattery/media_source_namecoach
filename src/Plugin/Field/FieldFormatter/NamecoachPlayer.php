<?php

declare(strict_types=1);

namespace Drupal\media_source_namecoach\Plugin\Field\FieldFormatter;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\Plugin\Field\FieldFormatter\EntityReferenceFormatterBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\link\LinkItemInterface;
use Drupal\media\MediaInterface;
use Drupal\media_source_namecoach\Plugin\media\Source\Namecoach;

/**
 * Shows the player, or a link to the participant's page, of NameCoach records.
 */
#[FieldFormatter(
  id: 'namecoach_player',
  label: new TranslatableMarkup('Namecoach Display'),
  field_types: ['entity_reference'],
)]
class NamecoachPlayer extends EntityReferenceFormatterBase {

  /**
   * {@inheritdoc}
   */
  public static function defaultSettings(): array {
    return ['namecoach_format' => 'namecoach_player'] + parent::defaultSettings();
  }

  /**
   * {@inheritdoc}
   */
  public function settingsForm(array $form, FormStateInterface $form_state): array {
    $elements = parent::settingsForm($form, $form_state);
    $elements['namecoach_format'] = [
      '#type' => 'select',
      '#title' => $this->t('NameCoach display options'),
      '#options' => $this->formats(),
      '#default_value' => $this->getSetting('namecoach_format'),
    ];
    return $elements;
  }

  /**
   * {@inheritdoc}
   */
  public function settingsSummary(): array {
    $format = $this->getSetting('namecoach_format');
    return [$this->t('NameCoach display: @format', ['@format' => $this->formats()[$format] ?? $format])];
  }

  /**
   * Returns the labels of the formats.
   *
   * @return array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>
   *   The labels, by format.
   */
  protected function formats(): array {
    return [
      'namecoach_player' => $this->t('Embedded JS Player Icon'),
      'namecoach_iframe' => $this->t('HTML iframe with Player Icon'),
      'namecoach_page' => $this->t('Link to participant NameCoach page'),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode): array {
    $elements = [];
    foreach ($this->getEntitiesToView($items, $langcode) as $delta => $media) {
      if (!$media instanceof MediaInterface || !$media->getSource() instanceof Namecoach) {
        continue;
      }
      $element = match ($this->getSetting('namecoach_format')) {
        'namecoach_page' => $this->viewLink($media),
        'namecoach_iframe' => $this->viewMarkup($media, 'field_media_namecoach_iframe_txt'),
        default => $this->viewMarkup($media, 'field_media_namecoach_player_txt'),
      };
      if ($element) {
        CacheableMetadata::createFromObject($media)->applyTo($element);
        $elements[$delta] = $element;
      }
    }
    return $elements;
  }

  /**
   * Shows markup from NameCoach.
   */
  protected function viewMarkup(MediaInterface $media, string $field_name): array {
    $markup = $media->hasField($field_name) ? $media->get($field_name)->value : NULL;
    if (!$markup) {
      return [];
    }
    return [
      '#type' => 'inline_template',
      // Not filtered, because the player needs its scripts.
      '#template' => '{{ value|raw }}',
      '#context' => ['value' => $markup],
    ];
  }

  /**
   * Shows a link to the participant's page at NameCoach.
   */
  protected function viewLink(MediaInterface $media): array {
    $field_name = 'field_media_namecoach_page_link';
    $item = $media->hasField($field_name) ? $media->get($field_name)->first() : NULL;
    if (!$item instanceof LinkItemInterface || $item->isEmpty()) {
      return [];
    }
    return [
      '#type' => 'link',
      '#title' => $item->get('title')->getValue() ?: $this->t('NameCoach page'),
      '#url' => $item->getUrl(),
    ];
  }

}
