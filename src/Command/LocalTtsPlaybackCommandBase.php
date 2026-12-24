<?php

namespace Drupal\local_tts\Command;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\local_tts\TtsService;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Base class for the commands that play audio.
 */
abstract class LocalTtsPlaybackCommandBase extends LocalTtsCommandBase {

  /**
   * Constructs the command.
   */
  public function __construct(
    #[Autowire(service: 'local_tts.tts_service')]
    protected readonly TtsService $ttsService,
    #[Autowire(service: 'config.factory')]
    protected readonly ConfigFactoryInterface $configFactory,
    #[Autowire(service: 'extension.list.module')]
    protected readonly ModuleExtensionList $moduleExtensionList,
  ) {
    parent::__construct();
  }

  /**
   * Play audio using streaming mode for instant playback.
   *
   * @param \Symfony\Component\Console\Output\OutputInterface $output
   *   The command output.
   * @param string $text
   *   The text to speak.
   * @param string $voice
   *   The voice to use.
   * @param float $speed
   *   The speech speed.
   * @param string $language
   *   The language code.
   */
  protected function playStreamingAudio(OutputInterface $output, string $text, string $voice, float $speed, string $language): void {
    $config = $this->configFactory->get('local_tts.settings');

    // Use bundled files from module directory.
    $module_path = $this->moduleExtensionList->getPath('local_tts');
    $binary_path = DRUPAL_ROOT . '/' . $module_path . '/bin/koko';
    $model_path = DRUPAL_ROOT . '/' . $module_path . '/data/kokoro-v1.0.onnx';
    $data_path = DRUPAL_ROOT . '/' . $module_path . '/data/voices-v1.0.bin';

    if (!file_exists($binary_path) || !is_executable($binary_path)) {
      $this->log($output, 'error', 'Koko binary not found or not executable at: ' . $binary_path);
      return;
    }

    // Map language to espeak format.
    $espeak_lang = $this->ttsService->mapLanguageToEspeak($language);

    // Detect platform and get audio player.
    $os = PHP_OS_FAMILY;
    $player_command = NULL;
    $player_name = NULL;

    $use_temp_file = FALSE;

    if ($os === 'Darwin') {
      // Afplay doesn't support stdin - need temp file.
      $use_temp_file = TRUE;
      $player_command = 'afplay';
      $player_name = 'afplay (macOS)';
    }
    elseif ($os === 'Linux') {
      // Try common Linux audio players.
      if ($this->commandExists('paplay')) {
        $player_command = 'paplay -';
        $player_name = 'paplay (PulseAudio)';
      }
      elseif ($this->commandExists('aplay')) {
        $player_command = 'aplay -';
        $player_name = 'aplay (ALSA)';
      }
      elseif ($this->commandExists('ffplay')) {
        $player_command = 'ffplay -nodisp -autoexit -';
        $player_name = 'ffplay (FFmpeg)';
      }
    }

    if (!$player_command) {
      $output->writeln('⚠️  No compatible audio player found for streaming mode.');
      $output->writeln('Please install: afplay (macOS), paplay/aplay (Linux), or ffplay');
      return;
    }

    $output->writeln("🎵 Streaming audio using $player_name...");
    $output->writeln('⚡ Time-to-first-audio: ~1-2 seconds');
    $output->writeln('');

    // Set up environment variable for espeak-ng data.
    $espeak_data_path = $config->get('espeak_data_path');
    $env_prefix = '';
    if ($espeak_data_path) {
      $espeak_parent = dirname($espeak_data_path);
      $env_prefix = 'PIPER_ESPEAKNG_DATA_DIRECTORY=' . escapeshellarg($espeak_parent) . ' ';
    }

    if ($use_temp_file) {
      // macOS: Use text command instead of stream to avoid log
      // pollution in audio output.
      $temp_file = tempnam(sys_get_temp_dir(), 'tts_');
      if ($temp_file === FALSE) {
        throw new \RuntimeException('Could not create a temporary audio file.');
      }

      $command = sprintf(
        '%s%s --lan %s --model %s --data %s --style %s --speed %s text %s --output %s 2>/dev/null',
        $env_prefix,
        escapeshellarg($binary_path),
        escapeshellarg($espeak_lang),
        escapeshellarg($model_path),
        escapeshellarg($data_path),
        escapeshellarg($voice),
        escapeshellarg((string) $speed),
        escapeshellarg($text),
        escapeshellarg($temp_file)
      );

      exec($command, $lines, $return_code);

      if ($return_code === 0 && file_exists($temp_file) && filesize($temp_file) > 0) {
        exec(escapeshellarg($player_command) . ' ' . escapeshellarg($temp_file), $play_output, $play_return);
        $return_code = $play_return;
      }
      elseif ($return_code !== 0) {
        $this->log($output, 'error', 'TTS generation failed: ' . implode("\n", $lines));
      }
      elseif (!file_exists($temp_file) || filesize($temp_file) === 0) {
        $this->log($output, 'error', 'TTS temp file not created or empty at: ' . $temp_file);
        $return_code = 1;
      }
      @unlink($temp_file);
    }
    else {
      // Linux: Stream to player.
      $command = sprintf(
        'echo %s | %s%s --lan %s --model %s --data %s --style %s --speed %s stream 2>/dev/null | %s',
        escapeshellarg($text),
        $env_prefix,
        escapeshellarg($binary_path),
        escapeshellarg($espeak_lang),
        escapeshellarg($model_path),
        escapeshellarg($data_path),
        escapeshellarg($voice),
        escapeshellarg((string) $speed),
        $player_command
      );

      exec($command, $lines, $return_code);
    }

    if ($return_code !== 0) {
      $this->log($output, 'warning', "Streaming playback failed with code $return_code");
      if (!empty($lines)) {
        $this->log($output, 'debug', 'Error: ' . implode("\n", $lines));
      }
    }
    else {
      $output->writeln('✅ Playback complete!');
    }
  }

  /**
   * Attempt to play an audio file using platform-specific players.
   *
   * @param \Symfony\Component\Console\Output\OutputInterface $output
   *   The command output.
   * @param string $file_path
   *   The absolute path to the audio file.
   */
  protected function playAudio(OutputInterface $output, string $file_path): void {
    $os = PHP_OS_FAMILY;
    $player_command = NULL;
    $player_name = NULL;

    // Detect platform and choose appropriate audio player.
    if ($os === 'Darwin') {
      // macOS.
      $player_command = 'afplay';
      $player_name = 'afplay (macOS)';
    }
    elseif ($os === 'Linux') {
      // Try common Linux audio players in order of preference.
      $linux_players = [
        'paplay' => 'paplay (PulseAudio)',
        'aplay' => 'aplay (ALSA)',
        'ffplay' => 'ffplay (FFmpeg)',
      ];

      foreach ($linux_players as $cmd => $name) {
        if ($this->commandExists($cmd)) {
          $player_command = $cmd;
          $player_name = $name;
          break;
        }
      }
    }
    elseif ($os === 'Windows') {
      // Windows - use PowerShell.
      $player_command = 'powershell -c (New-Object Media.SoundPlayer';
      $player_name = 'PowerShell SoundPlayer';
    }

    if ($player_command) {
      $output->writeln("🎵 Playing audio using $player_name...");

      // Build the command based on OS.
      if ($os === 'Windows') {
        $command = "powershell -c \"(New-Object Media.SoundPlayer '$file_path').PlaySync();\"";
      }
      else {
        $command = escapeshellcmd($player_command) . ' ' . escapeshellarg($file_path);
      }

      // Execute the playback command.
      $lines = [];
      $return_code = 0;
      exec($command . ' 2>&1', $lines, $return_code);

      if ($return_code !== 0) {
        $this->log($output, 'warning', "Audio playback failed. You can play manually with: $player_command $file_path");
        if (!empty($lines)) {
          $this->log($output, 'debug', 'Playback error: ' . implode("\n", $lines));
        }
      }
      else {
        $output->writeln('✅ Playback complete!');
      }
    }
    else {
      $output->writeln('⚠️  No audio player found on this system.');
      $output->writeln('To play manually:');
      $output->writeln("  afplay $file_path  (macOS)");
      $output->writeln("  aplay $file_path   (Linux)");
      $output->writeln("  or open the file in your browser");
    }
  }

  /**
   * Check if a command exists on the system.
   *
   * @param string $command
   *   The command to check.
   *
   * @return bool
   *   TRUE if the command exists, FALSE otherwise.
   */
  protected function commandExists(string $command): bool {
    $os = PHP_OS_FAMILY;

    if ($os === 'Windows') {
      $check = "where $command";
    }
    else {
      $check = "command -v $command";
    }

    exec($check . ' 2>&1', $output, $return_code);
    return $return_code === 0;
  }

}
