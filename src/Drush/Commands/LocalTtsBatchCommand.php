<?php

namespace Drupal\local_tts\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\local_tts\Command\LocalTtsBatchCommand as BaseCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes local-tts:batch available to Drush 12 and 13.
 *
 * Drupal 11.4+ runs the parent class through vendor/bin/dr.
 */
#[AsCommand(
  name: 'local-tts:batch',
  description: 'Batch generate TTS audio for multiple entities.',
  aliases: ['tts-batch'],
)]
final class LocalTtsBatchCommand extends BaseCommand {

  use AutowireTrait;

}
