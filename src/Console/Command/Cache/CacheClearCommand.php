<?php

namespace App\Console\Command\Cache;

use App\Config\Config;
use Psr\SimpleCache\CacheInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Input\InputInterface as Input;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface as Output;
use Symfony\Component\Console\Question\ConfirmationQuestion;

#[\Symfony\Component\Console\Attribute\AsCommand(name: 'cache:clear', description: 'Clear the app cache and the cache directory')]
class CacheClearCommand extends Command
{
    private CacheInterface $cache;

    public function __construct(CacheInterface $cache)
    {
        $this->cache = $cache;

        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('ignore-sessions', '-i', InputOption::VALUE_NONE, 'Ignore sessions');
    }

    protected function execute(Input $input, Output $output): int
    {
        $current_user = \exec('whoami');
        $owning_user  = \get_current_user();

        if ($current_user == 'root') {
            $output->writeln('[>] Running script as <comment>root</comment>!');
        } elseif ($current_user !== $owning_user) {
            $output->writeln('[!] <error>Current user and script owner do not match!</error>');
            $output->writeln('[>] User executing the command: ' . $current_user);
            $output->writeln('[>] Script owner: ' . $owning_user);
            $output->writeln('[!] Running this command might result in permission errors.');

            $question = new ConfirmationQuestion('[?] Continue? [y/n] ', false);

            $helper = new QuestionHelper();
            if (!$helper->ask($input, $output, $question)) {
                return Command::SUCCESS;
            }
        }

        $cache_adapter = Config::get('cache.adapter');
        $output->writeln("[>] Clearing cache: {$cache_adapter}");

        // Check if we need to ignore sessions in this cache
        // This makes it so users will not lose their logged in session or CSRF tokens
        if ($input->getOption('ignore-sessions')) {
            $output->writeln('[>] Ignoring sessions in cache');

            // Only ignore sessions in Redis cache
            if (Config::get('cache.adapter') === 'redis') {
                $output->writeln('[>] Adapter: redis');

                // Get the prefix and session namespace prefix
                $prefix         = Config::get('cache.namespace') ?? Config::get('app.app_name');
                $session_prefix = $prefix . ':session:';
                $output->writeln("[>] Prefix: $prefix");

                // Use Predis to connect to it as we can loop through keys with this adapter
                $predis = new \Predis\Client(
                    Config::get('cache.adapter_config.redis.dsn') ?? $_ENV['APP_CACHE_REDIS_DSN']
                );

                $session_kept_count = 0;

                // Loop through all keys in the Redis cache namespace
                foreach (new \Predis\Collection\Iterator\Keyspace($predis, $prefix . ':*') as $key) {
                    if (\str_starts_with($key, $session_prefix)) {
                        ++$session_kept_count;
                        continue;
                    }

                    $predis->del($key);
                }

                $output->writeln('[+] <info>CACHE CLEARED</info>');
                $output->writeln("[>] Sessions kept: <info>$session_kept_count</info>");
            } else {
                $output->writeln('[-] Ignoring sessions in non redis caches is not implemented yet');

                return Command::FAILURE;
            }
        } else {
            $output->writeln('[>] Clearing <info>FULL</info> cache');
            if ($this->cache->clear()) {
                $output->writeln('[+] <info>CACHE CLEARED</info>');
            } else {
                $output->writeln('[-] <error>CACHE CLEAR FAILED</error>');

                return Command::FAILURE;
            }
        }

        $output->writeln('[>] Clearing cache file directory: ' . Config::get('cache.file_storage_dir'));

        $iterator = new \RecursiveDirectoryIterator(Config::get('cache.file_storage_dir'), \RecursiveDirectoryIterator::SKIP_DOTS);
        $files    = new \RecursiveIteratorIterator($iterator, \RecursiveIteratorIterator::CHILD_FIRST);

        $dir_count          = 0;
        $file_count         = 0;
        $dir_count_deleted  = 0;
        $file_count_deleted = 0;

        /** @var \SplFileInfo $file */
        foreach ($files as $file) {
            $path = $file->getRealPath();

            if ($file->getFilename() === '.gitignore') {
                continue;
            }

            if ($file->isDir()) {
                ++$dir_count;
                if (@\rmdir($path)) {
                    ++$dir_count_deleted;
                // $output->writeln("[+] DIR: <info>{$path}</info> DELETED");
                } else {
                    $output->writeln("[-] DIR: <error>{$path}</error> FAILED");
                }
            } else {
                ++$file_count;
                if (@\unlink($path)) {
                    ++$file_count_deleted;
                // $output->writeln("[+] FILE: <info>{$path}</info> DELETED");
                } else {
                    $output->writeln("[-] FILE: <error>{$path}</error> FAILED");
                }
            }
        }

        $output->writeln("[>] Files deleted: {$file_count_deleted}/{$file_count}");
        $output->writeln("[>] Directories removed: {$dir_count_deleted}/{$dir_count}");

        $output->writeln('[>] Done!');

        return Command::SUCCESS;
    }
}
