<?php

namespace Drupal\local_tts\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\local_tts\Command\LocalTtsCacheClearCommand as BaseCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes local-tts:cache-clear available to Drush 12 and 13.
 *
 * Drupal 11.4+ runs the parent class through vendor/bin/dr.
 */
#[AsCommand(
  name: 'local-tts:cache-clear',
  description: 'Clear the TTS audio cache.',
  aliases: ['tts-cc'],
)]
final class LocalTtsCacheClearCommand extends BaseCommand {

  use AutowireTrait;

}
