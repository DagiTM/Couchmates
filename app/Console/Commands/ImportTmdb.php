<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Place in app/Console/Commands/ImportTmdb.php
 *
 * Usage:
 *   php artisan couchmate:import-tmdb                 # 5 pages x 4 lists (~400 titles)
 *   php artisan couchmate:import-tmdb --pages=20      # bigger catalog
 *   php artisan couchmate:import-tmdb --type=movie
 *   php artisan couchmate:import-tmdb --stale         # re-fetch rows older than 150 days
 *
 * Needs in .env:  TMDB_TOKEN=<your "API Read Access Token">
 * Needs in config/services.php:
 *   'tmdb' => ['token' => env('TMDB_TOKEN'), 'image_base' => 'https://image.tmdb.org/t/p/'],
 */
class ImportTmdb extends Command
{
    protected $signature = 'couchmate:import-tmdb
        {--pages=5 : Pages (20 titles each) to pull from every list}
        {--type=both : movie, tv or both}
        {--refresh : Re-fetch titles even if they were stored recently}
        {--stale : Only re-fetch stored titles older than 150 days}';

    protected $description = 'Import titles, people, genres and credits from the TMDB API';

    private const API = 'https://api.themoviedb.org/3/';
    private const LISTS = ['popular', 'top_rated'];
    private const CAST_LIMIT = 10;

    /** TMDB crew job => category name */
    private const CREW_JOBS = [
        'Director' => 'director',
        'Writer' => 'writer',
        'Screenplay' => 'writer',
        'Producer' => 'producer',
        'Original Music Composer' => 'composer',
        'Director of Photography' => 'cinematographer',
        'Editor' => 'editor',
    ];

    private array $categoryIds = [];
    private array $genreIds = [];

    public function handle(): int
    {
        if (! config('services.tmdb.token')) {
            $this->error('TMDB_TOKEN is missing. Add it to .env and config/services.php.');
            return self::FAILURE;
        }

        $targets = $this->option('stale') ? $this->staleTargets() : $this->listTargets();

        if (! $this->option('refresh') && ! $this->option('stale')) {
            $targets = array_filter($targets, fn ($t) => ! $this->isFresh($t[0], $t[1]));
        }

        $this->info('Importing '.count($targets).' titles...');
        $bar = $this->output->createProgressBar(count($targets));
        $failed = 0;

        foreach ($targets as [$type, $id]) {
            try {
                if (! $this->importTitle($type, $id)) {
                    $failed++;
                }
            } catch (Throwable $e) {
                $failed++;
                $this->newLine();
                $this->warn("{$type} {$id}: ".$e->getMessage());
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->info('Done. Failed: '.$failed);
        $this->line('Reminder: show the TMDB logo and attribution notice in your site footer/About page.');

        return self::SUCCESS;
    }

    // ------------------------------------------------------------------
    // Which titles to import
    // ------------------------------------------------------------------

    private function listTargets(): array
    {
        $types = $this->option('type') === 'both' ? ['movie', 'tv'] : [$this->option('type')];
        $targets = [];

        foreach ($types as $type) {
            foreach (self::LISTS as $list) {
                for ($page = 1; $page <= (int) $this->option('pages'); $page++) {
                    $data = $this->api("{$type}/{$list}", ['page' => $page, 'language' => 'en-US']);
                    foreach ($data['results'] ?? [] as $r) {
                        $targets["{$type}-{$r['id']}"] = [$type, $r['id']]; // keyed to dedupe
                    }
                }
            }
        }

        return array_values($targets);
    }

    private function staleTargets(): array
    {
        return DB::table('title_basics')
            ->where('fetched_at', '<', now()->subDays(150))
            ->get(['titleType', 'tmdb_id'])
            ->map(fn ($r) => [$r->titleType, $r->tmdb_id])
            ->all();
    }

    private function isFresh(string $type, int $id): bool
    {
        return DB::table('title_basics')
            ->where('titleType', $type)
            ->where('tmdb_id', $id)
            ->where('fetched_at', '>', now()->subDays(30))
            ->exists();
    }

    // ------------------------------------------------------------------
    // Import one title
    // ------------------------------------------------------------------

    private function importTitle(string $type, int $tmdbId): bool
    {
        $d = $this->api("{$type}/{$tmdbId}", [
            'append_to_response' => 'credits,videos,external_ids',
            'language' => 'en-US',
        ]);

        if (! $d) {
            return false;
        }

        $isMovie = $type === 'movie';
        $date = $isMovie ? ($d['release_date'] ?? null) : ($d['first_air_date'] ?? null);

        $trailer = collect($d['videos']['results'] ?? [])
            ->where('site', 'YouTube')
            ->where('type', 'Trailer')
            ->sortByDesc('official')
            ->first();

        $row = [
            'tmdb_id' => $tmdbId,
            'titleType' => $type,
            'imdb_id' => ($d['external_ids']['imdb_id'] ?? $d['imdb_id'] ?? null) ?: null,
            'primaryTitle' => Str::limit($isMovie ? $d['title'] : $d['name'], 255, ''),
            'originalTitle' => Str::limit($isMovie ? $d['original_title'] : $d['original_name'], 255, ''),
            'startYear' => $date ? (int) substr($date, 0, 4) : null,
            'runtimeMinutes' => $isMovie
                ? (($d['runtime'] ?? 0) ?: null)
                : ($d['episode_run_time'][0] ?? null),
            'plot' => ($d['overview'] ?? '') ?: null,
            'poster_url' => $d['poster_path'] ?? null,
            'trailer_url' => $trailer ? 'https://www.youtube.com/watch?v='.$trailer['key'] : null,
            'fetched_at' => now(),
        ];

        DB::transaction(function () use ($row, $type, $tmdbId, $d) {
            DB::table('title_basics')->upsert(
                [$row],
                ['titleType', 'tmdb_id'],
                ['imdb_id', 'primaryTitle', 'originalTitle', 'startYear', 'runtimeMinutes',
                 'plot', 'poster_url', 'trailer_url', 'fetched_at']
            );

            $titleId = DB::table('title_basics')
                ->where('titleType', $type)->where('tmdb_id', $tmdbId)->value('title_id');

            $this->syncGenres($titleId, $d['genres'] ?? []);
            $this->syncRating($titleId, $d);
            $this->syncCredits($titleId, $d['credits'] ?? []);
        });

        return true;
    }

    private function syncGenres(int $titleId, array $genres): void
    {
        DB::table('title_genres')->where('title_id', $titleId)->delete();

        $rows = [];
        foreach ($genres as $g) {
            $rows[] = ['title_id' => $titleId, 'genre_id' => $this->genreId($g['name'])];
        }
        if ($rows) {
            DB::table('title_genres')->insertOrIgnore($rows);
        }
    }

    private function syncRating(int $titleId, array $d): void
    {
        $votes = (int) ($d['vote_count'] ?? 0);
        $avg = round((float) ($d['vote_average'] ?? 0), 1);

        // The table's CHECK constraint requires 1.0-10.0, so skip unrated titles.
        if ($votes > 0 && $avg >= 1.0) {
            DB::table('title_ratings')->updateOrInsert(
                ['title_id' => $titleId],
                ['averageRating' => $avg, 'numVotes' => $votes]
            );
        }
    }

    private function syncCredits(int $titleId, array $credits): void
    {
        $people = [];   // tmdb person id => [name, photo]
        $links = [];    // "tmdbPerson-category" => link data

        foreach (array_slice($credits['cast'] ?? [], 0, self::CAST_LIMIT) as $i => $c) {
            $people[$c['id']] = [$c['name'], $c['profile_path'] ?? null];
            $links[$c['id'].'-actor'] = [
                'person' => $c['id'],
                'category' => 'actor',
                'ordering' => $i + 1,
                'characters' => ($c['character'] ?? '') ?: null,
            ];
        }

        $n = 100;
        foreach ($credits['crew'] ?? [] as $c) {
            $category = self::CREW_JOBS[$c['job'] ?? ''] ?? null;
            if (! $category || isset($links[$c['id'].'-'.$category])) {
                continue;
            }
            $people[$c['id']] = [$c['name'], $c['profile_path'] ?? null];
            $links[$c['id'].'-'.$category] = [
                'person' => $c['id'],
                'category' => $category,
                'ordering' => $n++,
                'characters' => null,
            ];
        }

        DB::table('title_principals')->where('title_id', $titleId)->delete();
        if (! $links) {
            return;
        }

        // Upsert people, then look up their internal ids
        $personRows = [];
        foreach ($people as $tmdbPersonId => [$name, $photo]) {
            $personRows[] = [
                'tmdb_id' => $tmdbPersonId,
                'primaryName' => Str::limit($name, 255, ''),
                'photo_url' => $photo,
                'fetched_at' => now(),
            ];
        }
        DB::table('name_basics')->upsert($personRows, ['tmdb_id'], ['primaryName', 'photo_url', 'fetched_at']);

        $nameIds = DB::table('name_basics')
            ->whereIn('tmdb_id', array_keys($people))
            ->pluck('name_id', 'tmdb_id');

        $principals = [];
        $professions = [];
        foreach ($links as $l) {
            $nameId = $nameIds[$l['person']] ?? null;
            if (! $nameId) {
                continue;
            }
            $categoryId = $this->categoryId($l['category']);
            $principals[] = [
                'title_id' => $titleId,
                'name_id' => $nameId,
                'category_id' => $categoryId,
                'ordering' => $l['ordering'],
                'characters' => $l['characters'],
            ];
            $professions[] = ['name_id' => $nameId, 'category_id' => $categoryId];
        }

        DB::table('title_principals')->insertOrIgnore($principals);
        DB::table('name_professions')->insertOrIgnore($professions);
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function categoryId(string $name): int
    {
        return $this->categoryIds[$name] ??= $this->lookupId('categories', 'category_id', $name);
    }

    private function genreId(string $name): int
    {
        return $this->genreIds[$name] ??= $this->lookupId('genres', 'genre_id', $name);
    }

    private function lookupId(string $table, string $idColumn, string $name): int
    {
        DB::table($table)->insertOrIgnore(['name' => $name]);

        return (int) DB::table($table)->where('name', $name)->value($idColumn);
    }

    private function api(string $path, array $query = []): ?array
    {
        usleep(120_000); // stay polite: ~8 requests/second

        $response = Http::withToken(config('services.tmdb.token'))
            ->acceptJson()
            ->timeout(15)
            ->retry(3, 1000, null, false)
            ->get(self::API.$path, $query);

        if (! $response->successful()) {
            $this->warn("TMDB request failed: {$path} (HTTP {$response->status()})");
        }

        return $response->successful() ? $response->json() : null;
    }
}
