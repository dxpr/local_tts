<?php

namespace Drupal\local_tts\Command;

use Drupal\local_tts\TtsService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Clears the audio cache.
 */
#[AsCommand(
  name: 'local-tts:cache-clear',
  description: 'Clear the TTS audio cache.',
  aliases: ['tts-cc'],
)]
class LocalTtsCacheClearCommand extends LocalTtsCommandBase {

  /**
   * Constructs the command.
   */
  public function __construct(
    #[Autowire(service: 'local_tts.tts_service')]
    protected readonly TtsService $ttsService,
  ) {
    parent::__construct();
  }

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addExamples([
      'local-tts:cache-clear' => 'Clear all cached audio files',
    ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $output->writeln('Clearing TTS audio cache...');

    if ($this->ttsService->clearCache()) {
      $output->writeln('✅ Cache cleared successfully.');
    }
    else {
      $this->log($output, 'error', 'Failed to clear cache.');
    }

    return self::SUCCESS;
  }

}
