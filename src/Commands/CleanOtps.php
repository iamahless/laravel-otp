<?php

namespace Ichtrojan\Otp\Commands;

use Carbon\Carbon;
use Ichtrojan\Otp\Models\Otp;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CleanOtps extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'otp:clean';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean Otp database, remove all old otps that is expired or used.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        try {
            $deleted = 0;

            // Delete all explicitly invalidated OTPs
            $deleted += Otp::where('valid', false)->delete();

            // Delete expired OTPs based on database driver
            $driver = DB::connection()->getDriverName();

            $deleted += match ($driver) {
                'mysql' => Otp::where('valid', true)
                    ->whereRaw('DATE_ADD(created_at, INTERVAL validity MINUTE) < NOW()')
                    ->delete(),
                'sqlite' => Otp::where('valid', true)
                    ->whereRaw("datetime(created_at, '+' || validity || ' minutes') < datetime('now')")
                    ->delete(),
                'pgsql' => Otp::where('valid', true)
                    ->whereRaw("created_at + (validity || ' minutes')::interval < NOW()")
                    ->delete(),
                'sqlsrv' => Otp::where('valid', true)
                    ->whereRaw("DATEADD(minute, validity, created_at) < GETDATE()")
                    ->delete(),
                default => $this->deleteExpiredFallback(),
            };

            $this->info("Found {$deleted} expired or invalid otps.");
            $this->info($deleted ? "Tokens deleted successfully" : "No tokens were deleted");
        } catch (\Exception $e) {
            $this->error("Error:: {$e->getMessage()}");
        }

        return 0;
    }

    /**
     * Fallback to delete expired tokens if the driver is not supported directly.
     *
     * @return int
     */
    private function deleteExpiredFallback(): int
    {
        $deleted = 0;

        Otp::where('valid', true)
            ->chunkById(100, function ($otps) use (&$deleted) {
                $expiredIds = $otps->filter(function ($otp) {
                    return Carbon::now()->gt($otp->created_at->addMinutes($otp->validity));
                })->pluck('id');

                if ($expiredIds->isNotEmpty()) {
                    $deleted += Otp::whereIn('id', $expiredIds)->delete();
                }
            });

        return $deleted;
    }
}
