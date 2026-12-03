<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class VerifyAuditChain extends Command
{
    protected $signature = 'paytrust:audit:verify';

    protected $description = 'Verify the integrity of the append-only PayTrust audit log';

    private const GENESIS_HASH = '0000000000000000000000000000000000000000000000000000000000000000';

    public function handle(): int
    {
        $previousHash = self::GENESIS_HASH;
        $verifiedCount = 0;

        foreach (AuditLog::query()->orderBy('id')->cursor() as $entry) {
            if (! hash_equals($previousHash, $entry->previous_hash)
                || ! hash_equals($entry->calculatedRowHash(), $entry->row_hash)) {
                $this->error("Audit chain integrity check failed at row {$entry->getKey()}.");

                return self::FAILURE;
            }

            $previousHash = $entry->row_hash;
            $verifiedCount++;
        }

        $storedHead = DB::table('audit_log_heads')->where('id', 1)->value('last_hash');

        if (! is_string($storedHead) || ! hash_equals($previousHash, $storedHead)) {
            $this->error('Audit chain head does not match the final log entry.');

            return self::FAILURE;
        }

        $this->info("Audit chain verified: {$verifiedCount} entries.");

        return self::SUCCESS;
    }
}
