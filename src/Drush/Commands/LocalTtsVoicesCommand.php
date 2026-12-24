<?php

namespace Drupal\local_tts\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\local_tts\Command\LocalTtsVoicesCommand as BaseCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes local-tts:voices available to Drush 12 and 13.
 *
 * Drupal 11.4+ runs the parent class through vendor/bin/dr.
 */
#[AsCommand(
  name: 'local-tts:voices',
  description: 'List available TTS voices.',
  aliases: ['tts-voices'],
)]
final class LocalTtsVoicesCommand extends BaseCommand {

  use AutowireTrait;

  /**
   * {@inheritdoc}
   */
  protected const CONSOLE = 'drush';

}
