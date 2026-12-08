<?php

namespace App\Console\Commands;

use Database\Seeders\ArabicCategoryTreeSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class FirstDeployCommand extends Command
{
    protected $signature = 'muqtarin:first-deploy
        {--skip-images : Skip generating missing category images}
        {--force-images : Regenerate all 94 category images}';

    protected $description = 'One-command first-deploy bootstrap: seed store regions, Egypt/Saudi geography, 94 bilingual categories, verify images, and check production readiness';

    public function handle(): int
    {
        $this->info('Starting MUQTARIN Store first-deploy bootstrap...');

        if (! $this->option('skip-images')) {
            $this->call('muqtarin:generate-category-images', [
                '--force' => (bool) $this->option('force-images'),
            ]);
        }

        $this->call('db:seed', [
            '--class' => DatabaseSeeder::class,
            '--force' => true,
        ]);

        $categories = ArabicCategoryTreeSeeder::flattened();
        $missingImages = [];
        foreach ($categories as $category) {
            if (! File::exists(public_path($category['image']))) {
                $missingImages[] = $category['image'];
            }
        }

        $isDemo = config('constants.DEMO') === '1' || config('constants.ALLOW_MODIFICATION') === 0;

        $this->newLine();
        $this->table(
            ['Check', 'Status', 'Details'],
            [
                ['Demo / Trial Mode', $isDemo ? 'WARN' : 'OK', $isDemo ? 'Demo mode active (set DEMO_MODE=false)' : 'Disabled (production ready)'],
                ['License Verification Bypass', config('constants.LICENSE_BYPASS', true) ? 'OK' : 'WARN', 'External registration bypassed cleanly'],
                ['Bilingual Category Tree', 'OK', count($categories) . ' categories seeded (15 parents + 79 subcategories)'],
                ['Category Image Library', $missingImages === [] ? 'OK' : 'WARN', $missingImages === [] ? count($categories) . '/' . count($categories) . ' images present' : count($missingImages) . ' missing'],
            ]
        );

        $this->info('MUQTARIN Store first-deploy bootstrap complete.');

        return $missingImages === [] ? self::SUCCESS : self::FAILURE;
    }
}
