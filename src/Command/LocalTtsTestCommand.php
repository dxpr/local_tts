<?php

namespace Drupal\local_tts\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Generates speech for a text and plays it.
 */
#[AsCommand(
  name: 'local-tts:test',
  description: 'Test TTS generation by speaking "Hello World" (streaming mode).',
  aliases: ['tts-test'],
)]
class LocalTtsTestCommand extends LocalTtsPlaybackCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this
      ->addArgument('text', InputArgument::OPTIONAL, 'The text to speak', 'Hello World')
      ->addOption('voice', NULL, InputOption::VALUE_OPTIONAL, 'The voice to use')
      ->addOption('speed', NULL, InputOption::VALUE_OPTIONAL, 'The speech speed (0.5 to 2.0)')
      ->addOption('language', NULL, InputOption::VALUE_OPTIONAL, 'The language code for proper pronunciation (e.g., en, es, ja)')
      ->addOption('no-play', NULL, InputOption::VALUE_NONE, 'Skip automatic audio playback')
      ->addExamples([
        'local-tts:test' => 'Generate and play "Hello World" using default settings',
        'local-tts:test "Welcome to Drupal" --voice=am_adam --speed=1.2' => 'Generate and play speech with custom text, voice, and speed',
        'local-tts:test "Hola mundo" --voice=ef_dora --language=es' => 'Generate Spanish speech with proper Spanish pronunciation',
        'local-tts:test "Hello World" --no-play' => 'Generate speech without automatic playback',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $text = $input->getArgument('text');
    $output->writeln('🔊 Testing Local TTS...');

    $config = $this->configFactory->get('local_tts.settings');

    // Get configuration.
    $language = $this->optionValue($input, 'language') ?? 'en';
    $voice = $this->optionValue($input, 'voice') ?? $this->ttsService->getDefaultVoice($language);
    $speed = $this->optionValue($input, 'speed') ?? $config->get('default_speed') ?? 1.0;

    // Display settings.
    $output->writeln("Text: $text");
    $output->writeln("Voice: $voice");
    $output->writeln("Speed: $speed");
    $output->writeln("Language: $language");
    $output->writeln('');

    if ($input->getOption('no-play')) {
      $uri = $this->ttsService->generateSpeech($text, [
        'voice' => $voice,
        'speed' => $speed,
        'language' => $language,
        'use_cache' => FALSE,
      ]);
      $output->writeln('Audio generated: ' . $uri);
      return self::SUCCESS;
    }

    // Use streaming mode for instant playback.
    $this->playStreamingAudio($output, $text, $voice, $speed, $language);
    return self::SUCCESS;
  }

}
