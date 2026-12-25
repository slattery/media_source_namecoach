<?php

declare(strict_types=1);

namespace Drupal\media_source_namecoach\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;

/**
 * Hook implementations for media_source_namecoach.
 */
class MediaSourceNamecoachHooks {

  use StringTranslationTrait;

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help(string $route_name, RouteMatchInterface $route_match): ?string {
    if ($route_name !== 'help.page.media_source_namecoach') {
      return NULL;
    }
    $topic = Url::fromRoute('help.help_topic', ['id' => 'media_source_namecoach.records']);
    return '<h2>' . $this->t('About') . '</h2>'
      . '<p>' . $this->t('The Media Source NameCoach module finds name recordings at NameCoach, and stores them as media items. See <a href=":topic">Adding NameCoach recordings</a> for details.', [':topic' => $topic->toString()]) . '</p>';
  }

}
