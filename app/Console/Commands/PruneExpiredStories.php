<?php

namespace App\Console\Commands;

use App\Models\ProfileStory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Clear out stories that have aged out.
 *
 * The public strip already hides them, so this is about the files: a day's
 * worth of uploads that nobody can see is dead weight on the disk.
 */
class PruneExpiredStories extends Command
{
    protected $signature = 'stories:prune {--keep-files : Delete the rows but leave the uploads in place}';

    protected $description = 'Delete stories that expired more than a day ago';

    public function handle(): int
    {
        // A day's grace, so an owner still sees yesterday's story in their own
        // list before it goes for good.
        $stories = ProfileStory::whereNotNull('expires_at')
            ->where('expires_at', '<', now()->subDay())
            ->get();

        foreach ($stories as $story) {
            if (! $this->option('keep-files') && $story->path !== null) {
                Storage::disk('public')->delete($story->path);
            }

            $story->delete();
        }

        $this->info("Pruned {$stories->count()} expired stories.");

        return self::SUCCESS;
    }
}
