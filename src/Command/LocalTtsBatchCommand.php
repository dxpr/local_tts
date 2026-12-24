<?php

namespace Drupal\local_tts\Command;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\TypedData\TranslatableInterface;
use Drupal\local_tts\Service\TtsBatchService;
use Drupal\local_tts\TtsService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Generates audio for multiple entities.
 */
#[AsCommand(
  name: 'local-tts:batch',
  description: 'Batch generate TTS audio for multiple entities.',
  aliases: ['tts-batch'],
)]
class LocalTtsBatchCommand extends LocalTtsCommandBase {

  /**
   * Constructs the command.
   */
  public function __construct(
    #[Autowire(service: 'local_tts.tts_service')]
    protected readonly TtsService $ttsService,
    #[Autowire(service: 'local_tts.batch_service')]
    protected readonly TtsBatchService $batchService,
    #[Autowire(service: 'config.factory')]
    protected readonly ConfigFactoryInterface $configFactory,
    #[Autowire(service: 'entity_type.manager')]
    protected readonly EntityTypeManagerInterface $entityTypeManager,
  ) {
    parent::__construct();
  }

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this
      ->addOption('entity-type', NULL, InputOption::VALUE_OPTIONAL, 'Entity type to process')
      ->addOption('bundle', NULL, InputOption::VALUE_OPTIONAL, 'Bundle to process')
      ->addOption('language', NULL, InputOption::VALUE_OPTIONAL, 'Language code(s), comma-separated', 'en')
      ->addOption('limit', NULL, InputOption::VALUE_OPTIONAL, 'Maximum number of entities (0 for no limit)', 0)
      ->addOption('force', NULL, InputOption::VALUE_NONE, 'Force regeneration even if cached')
      ->addOption('updated-after', NULL, InputOption::VALUE_OPTIONAL, 'Only process entities updated after this date (format: 2025-01-01)')
      ->addOption('dry-run', NULL, InputOption::VALUE_NONE, 'Show count of entities to process without generating audio')
      ->addExamples([
        'local-tts:batch --entity-type=node --bundle=article --language=en --limit=10' => 'Generate TTS for 10 English articles',
        'local-tts:batch --entity-type=node --bundle=page --language=en,es --force' => 'Regenerate TTS for all pages in English and Spanish',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $entity_type = $this->optionValue($input, 'entity-type');
    $bundle = $this->optionValue($input, 'bundle');
    $limit = $this->optionValue($input, 'limit');
    $updated_after = $this->optionValue($input, 'updated-after');
    $force = $input->getOption('force');

    // Validate required options.
    if (!$entity_type || !$bundle) {
      $this->log($output, 'error', 'Both --entity-type and --bundle are required.');
      return self::SUCCESS;
    }

    // Parse languages.
    $languages = array_map('trim', explode(',', $this->optionValue($input, 'language')));

    // Build entity bundle string.
    $entity_bundle = $entity_type . ':' . $bundle;

    // Get entities to process.
    $entities = $this->batchService->getEntitiesForGeneration(
      [$entity_bundle],
      $languages,
      $force,
      (int) $limit,
      $updated_after
    );

    // If dry-run, just show count and exit.
    if ($input->getOption('dry-run')) {
      $count = count($entities);
      $output->writeln("Entities to process: $count");
      return self::SUCCESS;
    }

    $output->writeln('');
    $output->writeln('=== TTS Batch Generation ===');
    $output->writeln("Entity type: $entity_type");
    $output->writeln("Bundle: $bundle");
    $output->writeln('Languages: ' . implode(', ', $languages));
    $output->writeln('Limit: ' . ($limit ? $limit : 'No limit'));
    $output->writeln('Force refresh: ' . ($force ? 'Yes' : 'No'));
    if ($updated_after) {
      $output->writeln("Updated after: $updated_after");
    }
    $output->writeln('');

    if (empty($entities)) {
      $output->writeln('No entities found to process.');
      return self::SUCCESS;
    }

    $total = count($entities);
    $output->writeln("Found $total entities to process.");
    $output->writeln('');

    // Process each entity.
    $processed = 0;
    $generated = 0;
    $cached = 0;
    $errors = [];

    foreach ($entities as $entity_data) {
      $processed++;

      try {
        // Load entity.
        $entity = $this->entityTypeManager
          ->getStorage($entity_data['entity_type'])
          ->load($entity_data['entity_id']);

        if (!$entity) {
          $errors[] = "Entity {$entity_data['entity_type']}:{$entity_data['entity_id']} not found.";
          continue;
        }

        // Get translation.
        $langcode = $entity_data['langcode'] ?? $entity->language()->getId();
        if ($entity instanceof TranslatableInterface && $entity->hasTranslation($langcode)) {
          $entity = $entity->getTranslation($langcode);
        }

        // Extract text.
        $text = $this->ttsService->extractTextFromEntity($entity);

        if (empty($text)) {
          $errors[] = "No text content for {$entity_data['entity_type']}:{$entity_data['entity_id']}.";
          continue;
        }

        // Generate TTS.
        $output->write("[$processed/$total] Processing {$entity_data['entity_type']}:{$entity_data['entity_id']} ($langcode)... ");

        $config = $this->configFactory->get('local_tts.settings');
        $default_voice = $this->ttsService->getDefaultVoice($langcode);

        $tts_options = [
          'language' => $langcode,
          'voice' => $default_voice,
          'speed' => $config->get('default_speed') ?? 1.0,
          'entity_type' => $entity_data['entity_type'],
          'entity_id' => $entity_data['entity_id'],
          'use_cache' => TRUE,
          'force_refresh' => $force,
        ];

        $audio_uri = $this->ttsService->generateSpeech($text, $tts_options);

        if ($audio_uri) {
          $generated++;
          $output->writeln('Generated');
        }
        else {
          $cached++;
          $output->writeln('Cached');
        }
      }
      catch (\Exception $e) {
        $output->writeln('ERROR');
        $errors[] = "{$entity_data['entity_type']}:{$entity_data['entity_id']} - " . $e->getMessage();
      }
    }

    // Summary.
    $output->writeln('');
    $output->writeln('=== Summary ===');
    $output->writeln("Processed: $processed");
    $output->writeln("Generated: $generated");
    $output->writeln("Cached: $cached");
    $output->writeln('Errors: ' . count($errors));

    if (!empty($errors)) {
      $output->writeln('');
      $output->writeln('Errors:');
      foreach ($errors as $error) {
        $output->writeln("  - $error");
      }
    }

    return self::SUCCESS;
  }

}
