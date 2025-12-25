<?php

namespace App\Http\Controllers\Concerns;

use Kreait\Firebase\Factory;

trait UsesFirebase
{
    /** @var \Kreait\Firebase\Database */
    protected \Kreait\Firebase\Database $db;

    protected function bootFirebase(): void
    {
        $factory = new Factory();

        $envPath = env('FIREBASE_CREDENTIALS');      // path file JSON service account
        $envJson = env('FIREBASE_CREDENTIALS_JSON'); // JSON service account langsung

        if ($envJson) {
            $factory = $factory->withServiceAccount(json_decode($envJson, true));
        } elseif ($envPath) {
            $full = str_starts_with($envPath, '/') ? $envPath : base_path($envPath);
            $factory = $factory->withServiceAccount($full);
        }

        $this->db = $factory->createDatabase();
    }
}
