<?php

namespace App\Services\BankSync;

use App\Models\Category;
use Illuminate\Support\Collection;

class CategoryMatcherService
{
    private array $rules = [
        ['keywords' => ['пятерочка', 'магнит', 'перекресток', 'вкусвилл', 'лента', 'ашан', 'дикси', 'самокат', 'лавка', 'продукт'], 'category' => ['продукт', 'еда', 'супермаркет']],
        ['keywords' => ['кофе', 'кафе', 'ресторан', 'вкусно и точка', 'ростикс', 'kfc', 'бургер', 'пицц', 'додо', 'столовая'], 'category' => ['кафе', 'ресторан', 'кофе', 'общепит', 'столов']],
        ['keywords' => ['яндекс такси', 'uber', 'такси', 'метро', 'тройка', 'подорожник', 'автобус', 'ржд'], 'category' => ['такси', 'транспорт', 'проезд']],
        ['keywords' => ['азс', 'лукойл', 'газпромнефть', 'роснефть', 'бензин', 'топливо'], 'category' => ['бензин', 'топливо', 'авто', 'транспорт']],
        ['keywords' => ['аптека', 'ригла', 'горздрав', 'инвитро', 'гемотест', 'клиника', 'стоматолог'], 'category' => ['аптек', 'здоров', 'медиц']],
        ['keywords' => ['ozon', 'озон', 'wildberries', 'вайлдберриз', 'яндекс маркет', 'мегамаркет'], 'category' => ['озон', 'вайлдберриз', 'маркетплейс', 'покупки']],
        ['keywords' => ['мтс', 'мегафон', 'билайн', 'теле2', 'tele2', 'ростелеком', 'интернет'], 'category' => ['связь', 'интернет', 'телефон']],
        ['keywords' => ['жкх', 'энергосбыт', 'водоканал', 'квартплата', 'иркц', 'еирц'], 'category' => ['жкх', 'коммунал', 'дом']],
        ['keywords' => ['зарплата', 'аванс', 'зачисление заработной платы'], 'category' => ['зарплат', 'доход', 'работа']],
    ];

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

        foreach ($this->rules as $rule) {
            $matchedKeyword = false;
            foreach ($rule['keywords'] as $kw) {
                if (str_contains($text, $kw)) {
                    $matchedKeyword = true;
                    break;
                }
            }

            if ($matchedKeyword) {
                foreach ($rule['category'] as $catKw) {
                    $found = $categories->first(fn(Category $c) => str_contains(mb_strtolower($c->name), $catKw));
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
}