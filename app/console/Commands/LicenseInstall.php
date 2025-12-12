<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\License;
use App\Helpers\SignatureHelper;
use Carbon\Carbon;

class LicenseInstall extends Command
{
    protected $signature = 'license:install
        {--days=30 : Number of days until expiry}
        {--minutes=0 : Number of minutes until expiry (overrides days)}
        {--installed-at= : Installed at timestamp (Y-m-d H:i:s) optional}';

    protected $description = 'Create or update license row and generate tamper-proof signature';

    public function handle()
    {
        $days = (int) $this->option('days') ?: 30;
        $minutes = (int) $this->option('minutes') ?: 0;

        $installedAt = $this->option('installed-at')
            ? Carbon::createFromFormat('Y-m-d H:i:s', $this->option('installed-at'))
            : Carbon::now();

        // Determine expiry
        if ($minutes > 0) {
            $expiresAt = (clone $installedAt)->addMinutes($minutes);
        } else {
            $expiresAt = (clone $installedAt)->addDays($days);
        }

        // Data to sign
        $data = [
            'installed_at' => $installedAt->toDateTimeString(),
            'expires_at' => $expiresAt->toDateTimeString(),
        ];

        // Normalize secret (app key)
        $rawSecret = SignatureHelper::normalizeSecret(config('app.key'));

        $signature = SignatureHelper::generate($data, $rawSecret);

        // Single license row approach
        $license = License::first();
        if (! $license) {
            $license = new License();
        }

        $license->installed_at = $installedAt;
        $license->expires_at = $expiresAt;
        $license->signature = $signature;
        $license->meta = [
            'generated_by' => 'license:install',
            'days' => $days,
            'minutes' => $minutes
        ];
        $license->save();

        $this->info('License installed/updated successfully.');
        $this->line('Installed at: ' . $installedAt->toDateTimeString());
        $this->line('Expires at  : ' . $expiresAt->toDateTimeString());
        $this->line('Signature   : ' . $signature);

        return 0;
    }
}
