<?php

namespace Nwidart\Modules\Tests\Skills;

use Illuminate\Contracts\Console\Kernel;
use Nwidart\Modules\Tests\BaseTestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Symfony\Component\Console\Command\Command;

/**
 * The agent skills in plugins/laravel-modules name package commands and their options. An agent
 * runs what a skill says, so a renamed command or removed option must fail here, not in a user's app.
 */
class SkillCommandsTest extends BaseTestCase
{
    private const string SKILLS = __DIR__.'/../../plugins/laravel-modules/skills';

    public function test_every_module_command_named_in_a_skill_exists(): void
    {
        $commands = $this->app[Kernel::class]->all();
        $names = $this->commandMentions();

        $this->assertNotEmpty($names, 'No module:* command found in the skills: check the skills path.');

        foreach ($names as $name => $files) {
            $this->assertArrayHasKey(
                $name,
                $commands,
                "{$name} is named in ".implode(', ', $files).' but is not a registered command.'
            );
        }
    }

    public function test_every_option_given_to_a_module_command_in_a_skill_exists(): void
    {
        $commands = $this->app[Kernel::class]->all();
        $checked = 0;

        foreach ($this->commandLines() as [$file, $name, $options]) {
            if (! isset($commands[$name])) {
                continue; // reported by the test above
            }

            $command = $commands[$name];
            $command->mergeApplicationDefinition();

            foreach ($options as $option) {
                $this->assertTrue(
                    $this->hasOption($command, $option),
                    "{$name} has no option {$option}, which {$file} passes to it."
                );
                $checked++;
            }
        }

        $this->assertGreaterThan(0, $checked, 'No option of a module command found in the skills.');
    }

    /**
     * Every module:* name in the skills, with the files that name it.
     *
     * @return array<string, list<string>>
     */
    private function commandMentions(): array
    {
        $names = [];

        foreach ($this->skillFiles() as $file => $text) {
            // A name followed by another colon is no command: module:{module}:{key} names a health indicator.
            preg_match_all('/(?<![\w:-])(module:[a-z0-9-]*[a-z0-9])(?![\w:-])/', $text, $matches);

            foreach (array_unique($matches[1]) as $name) {
                $names[$name][] = $file;
            }
        }

        return $names;
    }

    /**
     * Each "php artisan module:x ..." invocation in the skills, with the options it passes.
     * A line that ends in a backslash continues on the next line, as in a shell.
     *
     * @return list<array{0: string, 1: string, 2: list<string>}>
     */
    private function commandLines(): array
    {
        $lines = [];

        foreach ($this->skillFiles() as $file => $text) {
            $text = preg_replace('/\\\\\n\s*/', ' ', $text);

            preg_match_all('/php artisan (module:[a-z0-9-]*[a-z0-9])([^\n`#|]*)/', $text, $matches, PREG_SET_ORDER);

            foreach ($matches as [, $name, $arguments]) {
                preg_match_all('/(?<=\s)--?[a-z][a-z0-9-]*/i', ' '.$arguments, $options);
                $lines[] = [$file, $name, array_values(array_unique($options[0]))];
            }
        }

        return $lines;
    }

    private function hasOption(Command $command, string $option): bool
    {
        $definition = $command->getDefinition();

        if (str_starts_with($option, '--')) {
            return $definition->hasOption(substr($option, 2));
        }

        // Shortcuts can be combined (-nq): each letter must be one.
        foreach (str_split(substr($option, 1)) as $shortcut) {
            if (! $definition->hasShortcut($shortcut)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<string, string> the Markdown files of the skills, by path relative to the skills folder
     */
    private function skillFiles(): array
    {
        $root = realpath(self::SKILLS);
        $this->assertNotFalse($root, 'The skills folder plugins/laravel-modules/skills is missing.');

        $files = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root)) as $file) {
            if ($file->isFile() && $file->getExtension() === 'md') {
                $files[substr($file->getPathname(), strlen($root) + 1)] = (string) file_get_contents($file->getPathname());
            }
        }
        ksort($files);

        return $files;
    }
}
