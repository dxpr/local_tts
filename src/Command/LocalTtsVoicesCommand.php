<?php

namespace Drupal\local_tts\Command;

use Drupal\local_tts\TtsService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Lists the available voices.
 */
#[AsCommand(
  name: 'local-tts:voices',
  description: 'List available TTS voices.',
  aliases: ['tts-voices'],
)]
class LocalTtsVoicesCommand extends LocalTtsCommandBase {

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
    $this
      ->addOption('language', NULL, InputOption::VALUE_OPTIONAL, 'Filter voices by language code (e.g., en, es, ja)')
      ->addExamples([
        'local-tts:voices' => 'Display all available voices',
        'local-tts:voices --language=es' => 'Display only Spanish voices',
        'local-tts:voices --language=ja' => 'Display only Japanese voices',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $langcode = $this->optionValue($input, 'language');

    if ($langcode) {
      $output->writeln("Available TTS Voices for language '$langcode':");
    }
    else {
      $output->writeln('Available TTS Voices:');
    }
    $output->writeln('');

    $voices = $this->ttsService->getAvailableVoices($langcode);

    if (empty($voices)) {
      $output->writeln("  No voices available for language '$langcode'.");
      $output->writeln('');
      $supported_languages = $this->ttsService->getSupportedLanguages();
      $output->writeln('Supported languages: ' . implode(', ', $supported_languages));
      return self::SUCCESS;
    }

    foreach ($voices as $voice_code => $voice_name) {
      $output->writeln("  • $voice_code - $voice_name");
    }

    $output->writeln('');
    $output->writeln(sprintf('Total: %d voices', count($voices)));
    $output->writeln('Use these voices with: ' . static::CONSOLE . ' local-tts:test "Your text" --voice=VOICE_CODE');
    return self::SUCCESS;
  }

}
