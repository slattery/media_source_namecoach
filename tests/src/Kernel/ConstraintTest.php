<?php

declare(strict_types=1);

namespace Drupal\Tests\media_source_namecoach\Kernel;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests validating the key of a NameCoach media item.
 */
#[Group('media_source_namecoach')]
#[RunTestsInSeparateProcesses]
class ConstraintTest extends NamecoachTestBase {

  /**
   * Returns the messages that validating a new media item gives.
   */
  protected function messages(?string $email): array {
    $messages = [];
    foreach ($this->createRecord($email, ['name' => 'A name'])->validate() as $violation) {
      $messages[] = strip_tags((string) $violation->getMessage());
    }
    return $messages;
  }

  /**
   * Tests a key without a participant.
   */
  public function testNoParticipant(): void {
    $this->answer();
    $this->assertSame(['No Namecoach recording found for nobody@example.edu.'], $this->messages('nobody@example.edu'));
  }

  /**
   * Tests a participant without a recording.
   */
  public function testNoRecording(): void {
    $this->answer(self::participant('jane@example.edu', ['recording_link' => '']));
    $this->assertSame(['No Namecoach recording found for jane@example.edu.'], $this->messages('jane@example.edu'));
  }

  /**
   * Tests a missing key.
   */
  public function testNoKey(): void {
    $this->assertContains('No key provided for Namecoach lookup.', $this->messages(NULL));
    $this->assertSame([], $this->requests);
  }

}
