<?php

namespace Database\Seeders\Concerns;

use App\Models\User;
use Carbon\CarbonImmutable;
use Faker\Generator;
use Illuminate\Support\Collection;

/**
 * Helpers for realistic demo data (skill trendk-demo), used by DemoSeeder.
 * Egyptian Arabic names, phones and addresses, dates weighted to recent, owners rotated
 * across the demo users, mixed statuses, amounts that look real.
 */
trait DemoData
{
    private ?Generator $arFaker = null;

    private ?Generator $enFaker = null;

    /** @var Collection<int, User>|null */
    private ?Collection $demoOwners = null;

    private int $ownerCursor = 0;

    protected function ar(): Generator
    {
        return $this->arFaker ??= tap(\Faker\Factory::create('ar_EG'), fn (Generator $faker) => $faker->seed(313));
    }

    protected function en(): Generator
    {
        return $this->enFaker ??= tap(\Faker\Factory::create('en_US'), fn (Generator $faker) => $faker->seed(313));
    }

    /** @return array{ar: string, en: string} */
    protected function both(string $ar, string $en): array
    {
        return ['ar' => $ar, 'en' => $en];
    }

    /** @return array{ar: string, en: string} */
    protected function personName(): array
    {
        return $this->both($this->ar()->name(), $this->en()->name());
    }

    /** @return array{ar: string, en: string} */
    protected function companyName(): array
    {
        return $this->both($this->ar()->company(), $this->en()->company());
    }

    /** Egyptian mobile: 010 / 011 / 012 / 015 + 8 digits. */
    protected function phone(): string
    {
        return $this->ar()->randomElement(['010', '011', '012', '015']).$this->ar()->numerify('########');
    }

    protected function address(): string
    {
        return $this->ar()->randomElement(['القاهرة', 'الجيزة', 'الإسكندرية', 'المنصورة', 'طنطا', 'أسيوط', 'الشيخ زايد', 'التجمع الخامس', 'مدينة نصر', 'المعادي'])
            .'، '.$this->ar()->streetAddress();
    }

    /** A date in the last $months months, weighted toward recent (the dashboard compares periods). */
    protected function recentDate(int $months = 6): CarbonImmutable
    {
        $days = $months * 30;
        $ago = (int) floor($days * (1 - sqrt(mt_rand() / mt_getrandmax())));

        return CarbonImmutable::now()
            ->subDays(min($days, max(0, $ago)))
            ->setTime(mt_rand(9, 18), mt_rand(0, 59));
    }

    /** The next demo user in turn (by role if given); null when there are none. */
    protected function owner(?string $role = null): ?User
    {
        $this->demoOwners ??= User::query()->whereIn('email', array_keys((array) config('demo.users', [])))->get();

        $pool = $role
            ? $this->demoOwners->filter(fn (User $user): bool => method_exists($user, 'hasRole') && $user->hasRole($role))->values()
            : $this->demoOwners;

        if ($pool->isEmpty()) {
            return null;
        }

        return $pool[$this->ownerCursor++ % $pool->count()];
    }

    /**
     * A weighted random choice: ['won' => 3, 'lost' => 1, 'open' => 4].
     *
     * @param  array<string|int, int>  $weights
     */
    protected function weighted(array $weights): string|int
    {
        $pick = mt_rand(1, array_sum($weights));

        foreach ($weights as $value => $weight) {
            if (($pick -= $weight) <= 0) {
                return $value;
            }
        }

        return array_key_first($weights);
    }

    /** A money amount rounded to 50 (looks real, not 1234.57). */
    protected function amount(int $min, int $max): int
    {
        return (int) (round(mt_rand($min, $max) / 50) * 50);
    }
}
