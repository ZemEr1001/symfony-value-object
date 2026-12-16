# Symfony Serializer и нормализаторы

`NormalizerBundle` автоматически регистрирует нормализаторы в контейнере с тегом `serializer.normalizer`:

```php
// config/bundles.php
return [
    ZemEr1001\ValueObject\Normalizer\NormalizerBundle::class => ['all' => true],
];
```

| Нормализатор | Приоритет | Назначение |
|---|---|---|
| `DateTimeNormalizer` | 100 | `AbstractDateTime` |
| `EnumNormalizer` | 100 | `BackedEnum` и enum с `EnumCreateFromMixed` / `EnumTryCreateFromMixed` |
| `TypedListNormalizer` | 100 | `TypedListInterface` (коллекции объектов) |
| `ListNormalizer` | 50 | `ListToScalarArray` / `ListCreateFromArray` |
| `CommonNormalizer` | -100 | `ConvertToScalar`, `Stringable`, `CreateFrom`, `TryCreateFrom` |

Если бандл не используется, нормализаторы можно подключить вручную в `services.yaml`.

## `CommonNormalizer`

Нормализует объекты `ConvertToScalar` в скаляр (или `Stringable` в строку) и денормализует значения в классы, реализующие `CreateFrom` / `TryCreateFrom`.

```php
use ZemEr1001\ValueObject\Normalizer\CommonNormalizer;

$normalizer = new CommonNormalizer();
$normalizer->normalize(Email::from('user@example.com')); // 'user@example.com'
$normalizer->denormalize('user@example.com', Email::class); // Email
```

Режим денормализации задаётся контекстом `CommonNormalizer::STRICT` (по умолчанию `true`):

- `true` — используется `from()`, при ошибке выбрасывается `ValueObjectCreateException`;
- `false` — используется `tryFrom()`, при ошибке возвращается `null`.

```php
$normalizer = new CommonNormalizer([CommonNormalizer::STRICT => false]);
```

## `DateTimeNormalizer`

Нормализует `AbstractDateTime` в строку и денормализует обратно.

Контекст:

| Ключ | По умолчанию | Описание |
|---|---|---|
| `DateTimeNormalizer::FORMAT_KEY` | `Y-m-d H:i:s` | Формат даты |
| `DateTimeNormalizer::TIMEZONE_KEY` | `null` | Часовой пояс (`DateTimeZone` или строка) |
| `DateTimeNormalizer::CAST_KEY` | `null` | `CAST_INT` / `CAST_FLOAT` для приведения результата |
| `DateTimeNormalizer::FORCE_TIMEZONE_KEY` | `false` | Принудительно применять timezone |
| `DateTimeNormalizer::STRICT` | `true` | Строгий режим денормализации |

```php
$serializer->normalize($createdAt, context: [
    DateTimeNormalizer::FORMAT_KEY => 'Y-m-d',
]);
```

## `EnumNormalizer`

- нормализация `BackedEnum` → `$enum->value`;
- денормализация: `EnumCreateFromMixed::fromMixed()`, `BackedEnum::tryFrom()` или `EnumTryCreateFromMixed::tryFromMixed()` (при `STRICT => false`).

## `ListNormalizer`

- нормализация `ListToScalarArray` → `toScalarArray()`;
- денормализация: `ListCreateFromArray::fromArray()` (строгий режим) или `ListTryCreateFromArray::tryFromArray()` (`STRICT => false`).

Контекст: `ListNormalizer::STRICT` (по умолчанию `true`).

## `TypedListNormalizer`

Работает с коллекциями, реализующими `TypedListInterface`:

- нормализация обходит элементы и нормализует каждый через вложенный нормализатор;
- денормализация получает тип элементов через `getElementClass()`, денормализует массив `ElementClass[]` и создаёт коллекцию через конструктор.

Для корректной работы `TypedListNormalizer` должен быть зарегистрирован в `Serializer` (автоматически — через `NormalizerBundle`).

Пример ручной регистрации:

```php
... 
use ZemEr1001\ValueObject\Normalizer\CommonNormalizer;
use ZemEr1001\ValueObject\Normalizer\DateTimeNormalizer;
use ZemEr1001\ValueObject\Normalizer\EnumNormalizer;
use ZemEr1001\ValueObject\Normalizer\ListNormalizer;
use ZemEr1001\ValueObject\Normalizer\TypedListNormalizer;

return App::config([
    'services' => [
        ...
        CommonNormalizer::class => [
            'tags' => [[
                'name' => 'serializer.normalizer',
                'priority' => 10,
            ]],
        ],
        EnumNormalizer::class => [
            'tags' => [[
                'name' => 'serializer.normalizer',
                'priority' => 1000,
            ]],
        ],
        ListNormalizer::class => [
            'tags' => [[
                'name' => 'serializer.normalizer',
                'priority' => 100,
            ]],
        ],
        DateTimeNormalizer::class => [
            'tags' => [[
                'name' => 'serializer.normalizer',
                'priority' => 1000,
            ]],
        ],
        TypedListNormalizer::class => [
            'tags' => [[
                'name' => 'serializer.normalizer',
                'priority' => 1000,
            ]],
        ],
    ],
]);

```
