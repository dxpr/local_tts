<?php

namespace Drupal\local_tts\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Base class for the Local TTS console commands.
 *
 * The commands are plain Symfony Console commands. They run in Drupal's own
 * console (vendor/bin/dr, Drupal 11.4+) and, through the thin subclasses in
 * src/Drush/Commands, in Drush 12 and 13.
 */
abstract class LocalTtsCommandBase extends Command {

  /**
   * The console that runs the command, for use in hints to the user.
   */
  protected const CONSOLE = 'vendor/bin/dr';

  /**
   * Adds help text built from usage examples.
   *
   * @param array<string, string> $examples
   *   Descriptions keyed by example command line.
   */
  protected function addExamples(array $examples): static {
    $lines = ['Examples:'];
    foreach ($examples as $example => $description) {
      $lines[] = '  ' . $example;
      $lines[] = '      ' . $description;
    }
    return $this->setHelp(implode("\n", $lines));
  }

  /**
   * Returns the value of an option.
   *
   * An option without a value ("--voice") counts as TRUE, as it always did in
   * Drush.
   */
  protected function optionValue(InputInterface $input, string $name): mixed {
    $value = $input->getOption($name);
    return $value ?? ($input->hasParameterOption("--$name", TRUE) ?: NULL);
  }

  /**
   * Writes a message to the error output, the way Drush's logger does.
   *
   * @param \Symfony\Component\Console\Output\OutputInterface $output
   *   The command output.
   * @param string $level
   *   The level: error, warning or debug.
   * @param string $message
   *   The message.
   */
  protected function log(OutputInterface $output, string $level, string $message): void {
    $style = match ($level) {
      'error' => 'fg=white;bg=red;options=bold',
      'warning' => 'fg=black;bg=yellow;options=bold',
      default => 'fg=white;bg=cyan;options=bold',
    };
    $message = OutputFormatter::escape($message);
    if ($level === 'error') {
      $message = "<$style> $message </>";
    }
    $stderr = $output instanceof ConsoleOutputInterface ? $output->getErrorOutput() : $output;
    $stderr->writeln(" <$style>[$level]</> $message", $level === 'debug' ? OutputInterface::VERBOSITY_DEBUG : OutputInterface::VERBOSITY_NORMAL);
  }

}
