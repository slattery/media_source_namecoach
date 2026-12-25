<?php

declare(strict_types=1);

namespace Drupal\media_source_namecoach\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Attribute\HasNamedArguments;
use Symfony\Component\Validator\Constraint as SymfonyConstraint;

/**
 * Checks that a NameCoach participant with a recording exists.
 */
#[Constraint(
  id: 'namecoach',
  label: new TranslatableMarkup('Namecoach Constraint', [], ['context' => 'Validation']),
)]
class NamecoachConstraint extends SymfonyConstraint {

  #[HasNamedArguments]
  public function __construct(
    mixed $options = NULL,
    public string $noKeyMessage = 'No key provided for Namecoach lookup.',
    public string $noRecordingMessage = 'No Namecoach recording found for @emailkey.',
    ?array $groups = NULL,
    mixed $payload = NULL,
  ) {
    parent::__construct($options, $groups, $payload);
  }

}
