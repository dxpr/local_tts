<?php

/**
 * @file
 * Views hooks for the Local TTS module, for Drupal versions before 11.1.
 */

use Drupal\Core\Hook\Attribute\LegacyHook;
use Drupal\local_tts\Hook\LocalTtsViewsHooks;

/**
 * Implements hook_views_data().
 */
#[LegacyHook]
function local_tts_views_data() {
  return \Drupal::service(LocalTtsViewsHooks::class)->viewsData();
}

/**
 * Implements hook_views_data_alter().
 */
#[LegacyHook]
function local_tts_views_data_alter(array &$data) {
  \Drupal::service(LocalTtsViewsHooks::class)->viewsDataAlter($data);
}
