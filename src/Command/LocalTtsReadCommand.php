<?php

namespace Drupal\local_tts\Command;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\File\FileSystemInterface;
use Drupal\local_tts\TtsService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Reads the text of an entity aloud.
 */
#[AsCommand(
  name: 'local-tts:read',
  description: 'Generate and play TTS audio for an entity (generates cached files).',
  aliases: ['tts-read'],
)]
class LocalTtsReadCommand extends LocalTtsPlaybackCommandBase {

  /**
   * Constructs the command.
   */
  public function __construct(
    #[Autowire(service: 'local_tts.tts_service')]
    TtsService $ttsService,
    #[Autowire(service: 'config.factory')]
    ConfigFactoryInterface $configFactory,
    #[Autowire(service: 'extension.list.module')]
    ModuleExtensionList $moduleExtensionList,
    #[Autowire(service: 'entity_type.manager')]
    protected readonly EntityTypeManagerInterface $entityTypeManager,
    #[Autowire(service: 'file_system')]
    protected readonly FileSystemInterface $fileSystem,
  ) {
    parent::__construct($ttsService, $configFactory, $moduleExtensionList);
  }

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this
      ->addArgument('entity_type', InputArgument::REQUIRED, 'The entity type (e.g., node)')
      ->addArgument('entity_id', InputArgument::REQUIRED, 'The entity ID')
      ->addOption('voice', NULL, InputOption::VALUE_OPTIONAL, 'The voice to use')
      ->addOption('speed', NULL, InputOption::VALUE_OPTIONAL, 'The speech speed (0.5 to 2.0)')
      ->addOption('language', NULL, InputOption::VALUE_OPTIONAL, 'The language code')
      ->addOption('field', NULL, InputOption::VALUE_OPTIONAL, 'The field to read (default: rendered entity text)')
      ->addOption('stream', NULL, InputOption::VALUE_NONE, 'Use streaming mode instead of cached files')
      ->addExamples([
        'local-tts:read node 123' => 'Generate and play TTS for node 123',
        'local-tts:read node 123 --voice=am_adam' => 'Use a specific voice',
        'local-tts:read node 123 --field=field_summary' => 'Read a specific field',
        'local-tts:read node 123 --stream' => 'Use streaming mode',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $entity_type = $input->getArgument('entity_type');
    $entity_id = $input->getArgument('entity_id');

    // Load the entity.
    try {
      $entity_storage = $this->entityTypeManager->getStorage($entity_type);
      $entity = $entity_storage->load($entity_id);
    }
    catch (\Exception $e) {
      $this->log($output, 'error', 'Invalid entity type: ' . $entity_type);
      return self::SUCCESS;
    }

    if (!$entity) {
      $this->log($output, 'error', "Entity not found: $entity_type:$entity_id");
      return self::SUCCESS;
    }

    // Get entity label for display.
    $entity_label = $entity->label() ?? "ID $entity_id";
    $output->writeln("📄 Reading: $entity_label ($entity_type:$entity_id)");
    $output->writeln('');

    // Extract text from entity.
    $field = $this->optionValue($input, 'field');
    $text = $this->ttsService->extractTextFromEntity($entity, $field ? [$field] : []);

    if (empty($text)) {
      $this->log($output, 'error', 'No text content found in entity.');
      $output->writeln('💡 Try specifying a field with --field=field_name');
      return self::SUCCESS;
    }

    // Truncate text for display.
    $text_preview = mb_substr($text, 0, 200) . (mb_strlen($text) > 200 ? '...' : '');
    $output->writeln("Text: $text_preview");
    $output->writeln("Length: " . mb_strlen($text) . " characters");
    $output->writeln('');

    // Get language from entity if available.
    $entity_language = NULL;
    if (method_exists($entity, 'language')) {
      $entity_language = $entity->language()->getId();
    }

    $config = $this->configFactory->get('local_tts.settings');
    $language = $this->optionValue($input, 'language') ?? $entity_language ?? 'en';
    $voice = $this->optionValue($input, 'voice') ?? $this->ttsService->getDefaultVoice($language);
    $speed = $this->optionValue($input, 'speed') ?? $config->get('default_speed') ?? 1.0;

    $output->writeln("Voice: $voice");
    $output->writeln("Speed: $speed");
    $output->writeln("Language: $language");
    $output->writeln('');

    // Use streaming mode or cached file mode.
    if ($input->getOption('stream')) {
      $output->writeln('🎵 Using streaming mode (no caching)...');
      $this->playStreamingAudio($output, $text, $voice, $speed, $language);
    }
    else {
      $output->writeln('💾 Generating cached audio file...');

      // Generate speech using TTS service (creates cached file).
      $tts_options = [
        'voice' => $voice,
        'speed' => (float) $speed,
        'language' => $language,
        'entity_type' => $entity_type,
        'entity_id' => $entity_id,
      ];

      try {
        $audio_uri = $this->ttsService->generateSpeech($text, $tts_options);

        if ($audio_uri) {
          $real_path = $this->fileSystem->realpath($audio_uri);
          $output->writeln("✅ Audio cached at: $audio_uri");
          $output->writeln('');
          $output->writeln('🎵 Playing cached audio...');
          $this->playAudio($output, $real_path);
        }
        else {
          $this->log($output, 'error', 'Failed to generate speech.');
        }
      }
      catch (\RuntimeException $e) {
        if (strpos($e->getMessage(), 'private content') !== FALSE) {
          $output->writeln('');
          $output->writeln('[error] ' . $e->getMessage());
          $output->writeln('Solution: Use --stream flag to play without caching, or publish the content.');
          return self::SUCCESS;
        }
        $this->log($output, 'error', 'Error generating speech: ' . $e->getMessage());
      }
      catch (\Exception $e) {
        $this->log($output, 'error', 'Error generating speech: ' . $e->getMessage());
      }
    }

    return self::SUCCESS;
  }

}
