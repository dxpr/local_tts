<?php

namespace Drupal\local_tts\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\local_tts\Command\LocalTtsReadCommand as BaseCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes local-tts:read available to Drush 12 and 13.
 *
 * Drupal 11.4+ runs the parent class through vendor/bin/dr.
 */
#[AsCommand(
  name: 'local-tts:read',
  description: 'Generate and play TTS audio for an entity (generates cached files).',
  aliases: ['tts-read'],
)]
final class LocalTtsReadCommand extends BaseCommand {

  use AutowireTrait;

}
