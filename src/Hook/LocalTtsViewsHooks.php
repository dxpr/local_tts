<?php

namespace Drupal\local_tts\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Views hook implementations for local_tts.
 */
final class LocalTtsViewsHooks {

  use StringTranslationTrait;

  /**
   * Implements hook_views_data().
   */
  #[Hook('views_data')]
  public function viewsData(): array {
    $data = [];

    $data['local_tts_cache'] = [
      'table' => [
        'group' => $this->t('TTS Cache'),
        'base' => [
          'field' => 'id',
          'title' => $this->t('TTS Audio Cache'),
          'help' => $this->t('Cached text-to-speech audio files.'),
        ],
      ],
      'id' => [
        'title' => $this->t('ID'),
        'help' => $this->t('The cache record ID.'),
        'field' => ['id' => 'numeric'],
        'sort' => ['id' => 'standard'],
        'filter' => ['id' => 'numeric'],
      ],
      'cache_key' => [
        'title' => $this->t('Cache key'),
        'help' => $this->t('MD5 hash identifying the audio file.'),
        'field' => ['id' => 'standard'],
        'sort' => ['id' => 'standard'],
        'filter' => ['id' => 'string'],
      ],
      'entity_type' => [
        'title' => $this->t('Entity type'),
        'help' => $this->t('The entity type (e.g. node).'),
        'field' => ['id' => 'standard'],
        'sort' => ['id' => 'standard'],
        'filter' => ['id' => 'string'],
      ],
      'entity_id' => [
        'title' => $this->t('Entity ID'),
        'help' => $this->t('The entity ID.'),
        'field' => ['id' => 'standard'],
        'sort' => ['id' => 'standard'],
        'filter' => ['id' => 'string'],
      ],
      'language' => [
        'title' => $this->t('Language'),
        'help' => $this->t('The language code of the audio.'),
        'field' => ['id' => 'standard'],
        'sort' => ['id' => 'standard'],
        'filter' => ['id' => 'string'],
      ],
      'text_hash' => [
        'title' => $this->t('Text hash'),
        'help' => $this->t('Hash of the source text content.'),
        'field' => ['id' => 'standard'],
      ],
      'voice' => [
        'title' => $this->t('Voice'),
        'help' => $this->t('The TTS voice used.'),
        'field' => ['id' => 'standard'],
        'sort' => ['id' => 'standard'],
        'filter' => ['id' => 'string'],
      ],
      'speed' => [
        'title' => $this->t('Speed'),
        'help' => $this->t('The playback speed multiplier.'),
        'field' => ['id' => 'numeric'],
        'sort' => ['id' => 'standard'],
        'filter' => ['id' => 'numeric'],
      ],
      'file_size' => [
        'title' => $this->t('File size'),
        'help' => $this->t('Size of the audio file in bytes.'),
        'field' => ['id' => 'local_tts_file_size'],
        'sort' => ['id' => 'standard'],
        'filter' => ['id' => 'numeric'],
      ],
      'created' => [
        'title' => $this->t('Created'),
        'help' => $this->t('When the audio was generated.'),
        'field' => ['id' => 'date'],
        'sort' => ['id' => 'date'],
        'filter' => ['id' => 'date'],
      ],
      'accessed' => [
        'title' => $this->t('Last accessed'),
        'help' => $this->t('When the audio was last played.'),
        'field' => ['id' => 'date'],
        'sort' => ['id' => 'date'],
        'filter' => ['id' => 'date'],
      ],
      'player' => [
        'title' => $this->t('Audio player'),
        'help' => $this->t('An inline audio player for the cached file.'),
        'field' => ['id' => 'local_tts_cache_player'],
        'real field' => 'cache_key',
      ],
    ];

    return $data;
  }

  /**
   * Implements hook_views_data_alter().
   */
  #[Hook('views_data_alter')]
  public function viewsDataAlter(array &$data): void {
    if (isset($data['node_field_data'])) {
      $data['node_field_data']['local_tts_player'] = [
        'title' => $this->t('TTS Player'),
        'help' => $this->t('Audio player that reads the entity content aloud.'),
        'field' => [
          'id' => 'local_tts_player',
        ],
      ];
    }
  }

}
