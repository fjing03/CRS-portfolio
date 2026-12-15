<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

use function ksort;

/**
 * crs:db-row-counts: print each table's row count as a check that records are
 * intact.
 *
 * Reads every base table in the public schema from information_schema, so a new
 * or renamed table shows up without editing a list. Output is one `table<TAB>rows`
 * line per table, alphabetically. Read-only, and a non-zero exit on failure. The
 * importer's final step reuses the same reader.
 */
class DbRowCountsCommand extends Command
{
    protected $signature = 'crs:db-row-counts';

    protected $description = 'Print row counts for every public table (records-intact gate)';

    public function handle(): int
    {
        try {
            $counts = self::rowCounts();
        } catch (RuntimeException $e) {
            $this->error('crs:db-row-counts failed: '.$e->getMessage());

            return Command::FAILURE;
        }

        foreach ($counts as $table => $rows) {
            $this->line($table."\t".$rows);
        }

        return Command::SUCCESS;
    }

    /**
     * Row counts for every public base table, alphabetical (R1.1/R1.2).
     *
     * @return array<string, int>
     *
     * @throws RuntimeException on connection or schema failure
     */
    public static function rowCounts(): array
    {
        try {
            $tables = DB::select(
                "SELECT table_name FROM information_schema.tables
                 WHERE table_schema = 'public' AND table_type = 'BASE TABLE'
                 ORDER BY table_name",
            );
        } catch (\Throwable $e) {
            throw new RuntimeException('schema enumeration failed: '.$e->getMessage(), 0, $e);
        }

        $counts = [];
        foreach ($tables as $table) {
            $name = $table->table_name;
            try {
                $counts[$name] = (int) DB::table($name)->count();
            } catch (\Throwable $e) {
                throw new RuntimeException("row count failed for {$name}: ".$e->getMessage(), 0, $e);
            }
        }
        ksort($counts);

        return $counts;
    }
}
