<?php

declare(strict_types=1);

namespace Drupal\Tests\media_source_namecoach\Kernel;

use Drupal\Component\Serialization\Json;
use Drupal\KernelTests\KernelTestBase;
use Drupal\media\Entity\Media;
use Drupal\media\MediaInterface;
use Drupal\Tests\user\Traits\UserCreationTrait;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;

/**
 * Base class for tests that need a stand-in for the NameCoach API.
 */
abstract class NamecoachTestBase extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'file',
    'filter',
    'image',
    'link',
    'node',
    'path',
    'path_alias',
    'views',
    'media',
    'media_library',
    'token',
    'auto_entitylabel',
    'media_source_namecoach',
  ];

  /**
   * The answers the API will give, in order.
   */
  protected MockHandler $server;

  /**
   * The requests sent to the API.
   *
   * @var array<int, array<string, mixed>>
   */
  protected array $requests = [];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->server = new MockHandler();
    $stack = HandlerStack::create($this->server);
    $stack->push(Middleware::history($this->requests));
    $this->container->set('http_client', new Client(['handler' => $stack]));

    $this->installEntitySchema('user');
    $this->installEntitySchema('file');
    $this->installEntitySchema('node');
    $this->installEntitySchema('path_alias');
    $this->installEntitySchema('media');
    $this->installSchema('file', ['file_usage']);
    $this->installSchema('node', ['node_access']);
    $this->installConfig([
      'system',
      'user',
      'field',
      'image',
      'node',
      'media',
      'media_library',
      'media_source_namecoach',
    ]);
    $this->config('media_source_namecoach.settings')->set('nc_apikey', 'secret')->save();
    $this->setUpCurrentUser([], ['view media', 'access content']);
  }

  /**
   * Returns a participant as the API sends it.
   */
  protected static function participant(string $email, array $values = []): array {
    return $values + [
      'first_name' => 'Jane',
      'last_name' => 'Doe',
      'email' => $email,
      'recording_link' => 'https://files.example.com/recording_abc123.mp3?expires=1',
      'phonetic_spelling' => 'jayn doh',
      'notes' => 'A note',
      'photo' => 'https://files.example.com/jane.jpg',
      'embed_image' => '<img class="nc" src="play.png" onclick="play()">',
      'embed_iframe' => '<iframe src="https://example.com/embed"></iframe>',
      'name_badge_link' => 'https://example.com/jane-doe',
      'custom_objects' => ['gender_pronouns' => 'she/her'],
    ];
  }

  /**
   * Makes the API answer the next request with these participants.
   */
  protected function answer(array ...$participants): void {
    $this->server->append(new Response(200, [], Json::encode([
      'meta' => ['total_count' => count($participants)],
      'participants' => $participants,
    ])));
  }

  /**
   * Creates a NameCoach media item, without saving it.
   */
  protected function createRecord(?string $email, array $values = []): MediaInterface {
    return Media::create($values + [
      'bundle' => 'nc_remote',
      'field_media_namecoach_emailkey' => $email,
    ]);
  }

  /**
   * Returns the email addresses that the API was asked for.
   */
  protected function requestedEmails(): array {
    return array_map(function (array $transaction): string {
      parse_str((string) $transaction['request']->getBody(), $form);
      return $form['email_list'] ?? '';
    }, $this->requests);
  }

}
