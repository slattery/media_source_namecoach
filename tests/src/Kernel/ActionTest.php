<?php

declare(strict_types=1);

namespace Drupal\Tests\media_source_namecoach\Kernel;

use Drupal\media\Entity\Media;
use Drupal\node\Entity\Node;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests adding records with the bulk action.
 */
#[Group('media_source_namecoach')]
#[RunTestsInSeparateProcesses]
class ActionTest extends ActionTestBase {

  /**
   * Tests adding records to several profiles in one go.
   */
  public function testAdd(): void {
    $this->answer(self::participant('jane@example.edu'));
    $this->answer(self::participant('sam@example.edu', ['first_name' => 'Sam']));
    $profiles = [$this->createProfile('jane@example.edu'), $this->createProfile('sam@example.edu')];
    $messages = $this->action()->executeMultiple($profiles);

    $this->assertSame([
      'A Namecoach record was added to the profile for jane@example.edu',
      'A Namecoach record was added to the profile for sam@example.edu',
    ], array_map(fn($message) => strip_tags((string) $message), $messages));
    $this->assertSame(['jane@example.edu', 'sam@example.edu'], $this->requestedEmails());
    foreach (['Jane', 'Sam'] as $i => $name) {
      $record = $this->storedRecord($profiles[$i]);
      $this->assertSame($name, $record->get('field_media_namecoach_firstname')->value);
      $this->assertSame($this->owner->id(), $record->getOwnerId());
    }
  }

  /**
   * Tests profiles that already have a record.
   */
  public function testExistingRecord(): void {
    $this->answer(self::participant('jane@example.edu'));
    $record = $this->createRecord('jane@example.edu');
    $record->save();
    $profile = $this->createProfile('jane@example.edu', $record);

    $this->assertSame('Existing record found for jane@example.edu, skipping...', $this->runAction($profile));
    $this->assertCount(1, $this->requests);

    // Updating adds a new record, and leaves the old one.
    $this->answer(self::participant('jane@example.edu', ['notes' => 'New']));
    $this->assertSame(
      'A Namecoach record was added to the profile for jane@example.edu',
      $this->runAction($profile, ['nc_skipdate' => 'nc_skipdate_update']),
    );
    $new = $this->storedRecord($profile);
    $this->assertSame('New', $new->get('field_media_namecoach_notes')->value);
    $this->assertNotSame($record->id(), $new->id());
    $this->assertNotNull(Media::load($record->id()));
  }

  /**
   * Tests that existing records are kept if the view has no setting.
   */
  public function testNoSetting(): void {
    $this->answer(self::participant('jane@example.edu'));
    $record = $this->createRecord('jane@example.edu');
    $record->save();
    $profile = $this->createProfile('jane@example.edu', $record);
    $this->assertSame('Existing record found for jane@example.edu, skipping...', $this->runAction($profile, []));
  }

  /**
   * Tests a record that can't be saved.
   */
  public function testSaveFails(): void {
    $this->answer(self::participant('jane@example.edu', ['notes' => str_repeat('long ', 100)]));
    $profile = $this->createProfile('jane@example.edu');
    $this->container->get('database')->schema()->dropTable('media__field_media_namecoach_notes');
    $this->assertSame('The Namecoach record for jane@example.edu could not be saved.', $this->runAction($profile));
    $this->assertTrue(Node::load($profile->id())->get('field_namecoach_mref')->isEmpty());
  }

}
