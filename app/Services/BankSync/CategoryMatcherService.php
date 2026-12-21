<?php

namespace App\Services\BankSync;

use App\Models\Category;
use Illuminate\Support\Collection;

class CategoryMatcherService
{
    private static ?array $cachedRules = null;

    public function matchCategoryId(int $userId, string $type, string $description, ?string $mcc = null): ?int
    {
        /** @var Collection<int, Category> $categories */
        $categories = Category::withoutGlobalScope('user')
            ->where('user_id', $userId)
            ->where('type', $type)
            ->get();

        if ($categories->isEmpty()) {
            return null;
        }

        $text = mb_strtolower(str_replace('ё', 'е', $description));

        foreach ($this->getRules() as $rule) {
            $keywords = $rule['receiptKeywords'] ?? $rule['keywords'] ?? [];
            $categoryKeywords = $rule['categoryKeywords'] ?? $rule['category'] ?? [];

            $matchedKeyword = false;
            foreach ($keywords as $kw) {
                $normalizedKw = mb_strtolower(str_replace('ё', 'е', (string) $kw));
                if ($normalizedKw !== '' && str_contains($text, $normalizedKw)) {
                    $matchedKeyword = true;
                    break;
                }
            }

            if ($matchedKeyword) {
                foreach ($categoryKeywords as $catKw) {
                    $normalizedCatKw = mb_strtolower(str_replace('ё', 'е', (string) $catKw));
                    $found = $categories->first(
                        fn(Category $c) => str_contains(mb_strtolower(str_replace('ё', 'е', $c->name)), $normalizedCatKw)
                    );
                    if ($found) {
                        return $found->id;
                    }
                }
            }
        }

        $fallback = $categories->first(function (Category $c) {
            $name = mb_strtolower($c->name);
            return str_contains($name, 'проч') || str_contains($name, 'друг') || str_contains($name, 'разн');
        });

        return ($fallback ?? $categories->first())->id;
    }

    private function getRules(): array
    {
        if (self::$cachedRules !== null) {
            return self::$cachedRules;
        }

        $path = resource_path('data/category-rules.json');
        if (!file_exists($path)) {
            return self::$cachedRules = [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return self::$cachedRules = is_array($decoded) ? $decoded : [];
    }
}
