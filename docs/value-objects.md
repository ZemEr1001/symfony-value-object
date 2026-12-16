# ValueObject: базовые типы и интерфейсы

Пространство имён: `ZemEr1001\ValueObject`.

## Контракты

| Интерфейс | Назначение |
|---|---|
| `CreateFrom` | `static::from(mixed $value): self` — создание с выбросом `ValueObjectCreateException` |
| `TryCreateFrom` | `static::tryFrom(mixed $value): ?self` — безопасное создание, `null` при ошибке |
| `ConvertToScalar` | `toScalar(): int\|bool\|float\|string\|array\|null` — преобразование к скалярному значению |
| `ListCreateFromArray` / `ListTryCreateFromArray` | Создание списка из массива |
| `ListToScalarArray` | Преобразование списка к массиву скаляров |
| `TypedListInterface` | Типизированная коллекция объектов с `getElementClass()` |
| `DateCreateFromString`, `DateTryCreateFromDateTime`, `DateTryCreateFromString`, `DateTryCreateFromTimestamp` | Создание ValueObject-даты |
| `DateConvertToDateTimeImmutable`, `DateConvertToString`, `DateConvertToTimestamp` | Преобразование ValueObject-даты |
| `EnumCreateFromMixed` / `EnumTryCreateFromMixed` | Создание enum из смешанного значения |

## Встроенные абстрактные типы

### `AbstractTypes\NonEmptyString`

Абстрактный readonly-класс для непустых строк. Реализует `Stringable`, `JsonSerializable`, `ConvertToScalar`, `CreateFrom`, `TryCreateFrom`. Значение обрезается через `trim()`.

```php
use ZemEr1001\ValueObject\AbstractTypes\NonEmptyString;

final readonly class Login extends NonEmptyString {}
```

Валидаторы переопределяются в методе `validators(): array` (см. `Validator`).

### `AbstractTypes\LengthLimitString`

Наследник `NonEmptyString` с ограничением длины. Задайте константу `LENGTH_LIMIT`:

```php
final readonly class ShortTitle extends LengthLimitString
{
    public const int LENGTH_LIMIT = 100;
}
```

### `AbstractTypes\UnsignedInteger`

Неотрицательное целое число. Принимает числовые строки, приводит к `int`.

```php
use ZemEr1001\ValueObject\AbstractTypes\UnsignedInteger;

final readonly class Quantity extends UnsignedInteger {}
```

### `AbstractTypes\AbstractDateTime`

Readonly-обёртка над `DateTimeImmutable`. Поддерживает:

- `from(DateTimeInterface)` — дата должна быть позже `1970-01-01`;
- `fromString(string $value, string|array $format = 'Y-m-d H:i:s')`;
- `tryFromTimestamp(int|float|null)`, `tryFromDateTime(?DateTimeInterface)`, `tryFromString(...)`, `tryFrom(...)`;
- `toDateTime()`, `toString(string $format = 'Y-m-d H:i:s')`, `toTimestamp()`.

```php
use ZemEr1001\ValueObject\AbstractTypes\AbstractDateTime;

final readonly class CreatedAt extends AbstractDateTime {}
```

Для локализованных названий полей можно объявить константу `NAME_RU`.

### `AbstractTypes\AbstractList`

Абстрактный список с элементами одного класса. Наследник реализует `protected function getItemClass(): string`.

- `fromArray(mixed $values)` — создаёт элементы через `from()` / `fromMixed()` или принимает готовые объекты;
- `tryFromArray(mixed $values)` — возвращает `null`, если не удалось собрать ни одного элемента;
- `toScalarArray()`, `jsonSerialize()`, `count()`, `isEmpty()`, итерация через `foreach`.

```php
use ZemEr1001\ValueObject\AbstractTypes\AbstractList;

final class Emails extends AbstractList
{
    protected function getItemClass(): string
    {
        return Email::class;
    }
}
```

### `AbstractTypes\AbstractTypedList` и `AbstractTypes\AbstractEntityList`

Коллекции объектов без преобразования к скалярам. Наследник `AbstractTypedList` реализует `public static function getElementClass(): string`. Элементы передаются в конструктор или через `append()`.

### `AbstractTypes\Ulid` и `AbstractTypes\MongoObjectId`

Readonly-идентификаторы с валидацией формата и извлечением времени создания. Наследуйте и используйте `from()` / `tryFrom()`.

### `AbstractTypes\IntBackedEnumTrait` и `StringBackedEnumTrait`

Трейты для enum с методами создания из смешанного значения (`fromMixed` / `tryFromMixed`).

## Исключения

- `Exception\ValueObjectCreateException` — ошибка создания значения. Содержит `getDescription()`, `getFieldName()`, `getValue()`.
- `Exception\ValueObjectLogicException` — ошибка логики/преобразования.

## `Optional`

Контейнер для опционального значения:

```php
$empty = Optional::nullable();      // isNull() === true, toScalar() === null
$value = Optional::of($email);      // toScalar() вернёт скаляр Email
```
