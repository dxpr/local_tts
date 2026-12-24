<?php

namespace Drupal\local_tts\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\local_tts\Command\LocalTtsTestCommand as BaseCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes local-tts:test available to Drush 12 and 13.
 *
 * Drupal 11.4+ runs the parent class through vendor/bin/dr.
 */
#[AsCommand(
  name: 'local-tts:test',
  description: 'Test TTS generation by speaking "Hello World" (streaming mode).',
  aliases: ['tts-test'],
)]
final class LocalTtsTestCommand extends BaseCommand {

  use AutowireTrait;

}
