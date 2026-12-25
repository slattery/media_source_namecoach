<?php

declare(strict_types=1);

namespace Drupal\Tests\media_source_namecoach\Kernel;

use ColinODell\PsrTestLogger\TestLogger;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests lookups that fail or give incomplete records.
 */
#[Group('media_source_namecoach')]
#[RunTestsInSeparateProcesses]
class SourceFailureTest extends NamecoachTestBase {

  /**
   * Tests that failures are logged without the API key, and don't crash.
   */
  public function testFailures(): void {
    $failures = [
      'status 403' => new Response(403),
      'status 500' => new Response(500),
      'no answer' => new ConnectException('Failed: secret', new Request('POST', '/')),
      'not valid' => new Response(200, [], '<html>'),
    ];
    foreach ($failures as $reason => $failure) {
      $logger = new TestLogger();
      $this->container->get('logger.factory')->addLogger($logger);
      $this->server->append($failure);
      $media = $this->createRecord('jane@example.edu');
      $this->assertEmpty($media->getSource()->getMetadata($media, 'first_name'), $reason);
      $this->assertCount(1, $logger->records, $reason);
      $record = $logger->records[0];
      $logged = $record['message'] . implode(' ', array_filter($record['context'], 'is_string'));
      $this->assertStringContainsString($reason, $logged);
      $this->assertStringNotContainsString('secret', $logged);
    }
  }

  /**
   * Tests that nothing is looked up without a key.
   */
  public function testNoKey(): void {
    $this->answer(self::participant('jane@example.edu'));
    $media = $this->createRecord(NULL);
    $this->assertEmpty($media->getSource()->getMetadata($media, 'first_name'));
    $this->assertSame('media:nc_remote:' . $media->uuid(), $media->getName());
    $this->assertSame([], $this->requests);
  }

  /**
   * Tests changing the key of a media item that was already looked up.
   */
  public function testChangedKey(): void {
    $this->answer(self::participant('jane@example.edu'));
    $this->answer(self::participant('sam@example.edu', ['first_name' => 'Sam']));
    $media = $this->createRecord('jane@example.edu');
    $media->save();
    $media->set('field_media_namecoach_emailkey', 'sam@example.edu')->save();
    $this->assertSame('Sam', $media->get('field_media_namecoach_firstname')->value);
  }

  /**
   * Tests a participant with only some of the values.
   */
  public function testIncompleteRecord(): void {
    $this->server->append(new Response(200, [], (string) json_encode([
      'meta' => ['total_count' => 1],
      'participants' => [['first_name' => 'Jane', 'custom_objects' => NULL]],
    ])));
    $media = $this->createRecord('jane@example.edu');
    $source = $media->getSource();
    $this->assertSame('Jane', $source->getMetadata($media, 'first_name'));
    foreach (['last_name', 'email', 'recording_link', 'recording_uuid', 'gender_pronouns', 'embed_image'] as $name) {
      $this->assertEmpty($source->getMetadata($media, $name), $name);
    }
  }

}
