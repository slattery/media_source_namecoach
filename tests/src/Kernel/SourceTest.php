<?php

declare(strict_types=1);

namespace Drupal\Tests\media_source_namecoach\Kernel;

use Drupal\file\FileInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests looking up records with the media source.
 */
#[Group('media_source_namecoach')]
#[RunTestsInSeparateProcesses]
class SourceTest extends NamecoachTestBase {

  /**
   * Tests that saving a media item stores the participant's record.
   */
  public function testSave(): void {
    $this->answer(self::participant('jane@example.edu'));
    $media = $this->createRecord('jane@example.edu');
    $this->assertCount(0, $media->validate());
    $media->save();

    $expected = [
      'firstname' => 'Jane',
      'lastname' => 'Doe',
      'email' => 'jane@example.edu',
      'uuid' => 'abc123',
      'audio_url' => 'https://files.example.com/recording_abc123.mp3',
      'phonetic' => 'jayn doh',
      'notes' => 'A note',
      'pronouns' => 'she/her',
      'photo_url' => 'https://files.example.com/jane.jpg',
      'player_txt' => '<img class="nc" src="play.png" onclick="play()">',
      'iframe_txt' => '<iframe src="https://example.com/embed"></iframe>',
    ];
    foreach ($expected as $field => $value) {
      $this->assertSame($value, $media->get("field_media_namecoach_$field")->value, $field);
    }
    $this->assertSame('https://example.com/jane-doe', $media->get('field_media_namecoach_page_link')->uri);
    $this->assertSame('Doe - jane@example.edu', $media->label());
    $thumbnail = $media->get('thumbnail')->entity;
    $this->assertInstanceOf(FileInterface::class, $thumbnail);
    $this->assertSame('public://media-icons/generic/namecoach.png', $thumbnail->getFileUri());
  }

  /**
   * Tests the request, and that one is enough for a media item.
   */
  public function testRequest(): void {
    $this->answer(self::participant('jane@example.edu'));
    $this->createRecord('jane@example.edu')->save();

    $this->assertCount(1, $this->requests);
    $request = $this->requests[0]['request'];
    $this->assertSame('POST', $request->getMethod());
    $this->assertSame('https://www.name-coach.com/api/private/v4/participants/search', (string) $request->getUri());
    $this->assertSame('secret', $request->getHeaderLine('authorization'));
    $this->assertSame('application/json', $request->getHeaderLine('accept'));
    parse_str((string) $request->getBody(), $form);
    $this->assertSame([
      'include' => 'embeddables,custom_attributes',
      'icon_code' => '2',
      'email_list' => 'jane@example.edu',
    ], $form);
  }

  /**
   * Tests that every listed metadata attribute has a value.
   */
  public function testMetadataAttributes(): void {
    $this->answer(self::participant('jane@example.edu'));
    $media = $this->createRecord('jane@example.edu');
    $source = $media->getSource();
    foreach (array_keys($source->getMetadataAttributes()) as $name) {
      $this->assertNotEmpty($source->getMetadata($media, $name), $name);
    }
    $this->assertSame('jane@example.edu', $source->getMetadata($media, 'default_name'));
  }

}
