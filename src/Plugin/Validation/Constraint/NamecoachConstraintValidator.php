<?php

declare(strict_types=1);

namespace Drupal\media_source_namecoach\Plugin\Validation\Constraint;

use Drupal\media\MediaInterface;
use Drupal\media_source_namecoach\Plugin\media\Source\Namecoach;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

/**
 * Validates the key of a NameCoach media item.
 */
class NamecoachConstraintValidator extends ConstraintValidator {

  /**
   * {@inheritdoc}
   */
  public function validate(mixed $value, Constraint $constraint): void {
    assert($constraint instanceof NamecoachConstraint);
    $media = $value->getEntity();
    assert($media instanceof MediaInterface);
    $source = $media->getSource();
    if (!$source instanceof Namecoach) {
      throw new \LogicException('Media source must implement Namecoach');
    }

    $email = $source->getSourceFieldValue($media);
    if (empty($email)) {
      $this->context->addViolation($constraint->noKeyMessage);
    }
    elseif (empty($source->getMetadata($media, 'recording_link'))) {
      $this->context->addViolation($constraint->noRecordingMessage, ['@emailkey' => $email]);
    }
  }

}
