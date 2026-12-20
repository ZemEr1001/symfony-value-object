# Symfony-бандл и Doctrine-типы

## Регистрация бандла

```php
// config/bundles.php
return [
    ZemEr1001\ValueObject\DoctrineValueObjectBundle\DoctrineValueObjectBundle::class => ['all' => true],
];
```

Alias конфигурации: `doctrine_value_object`.

Бандл отвечает только за Doctrine-типы. Для автоматической регистрации нормализаторов Symfony Serializer подключите `ZemEr1001\ValueObject\Normalizer\NormalizerBundle` (см. [serializer.md](serializer.md)).

## Конфигурация

```yaml
doctrine_value_object:
    type_rules:
        - name: custom_rule
          create_interfaces:
              - App\Domain\Contract\CreateFrom
          format_interfaces:
              - App\Domain\Contract\ConvertToScalar
          doctrine_type: ZemEr1001\ValueObject\DoctrineValueObjectBundle\Type\ValueObjectType
          priority: 0
```

Параметры:

| Параметр | По умолчанию | Описание |
|---|---|---|
| `type_rules` | встроенные правила | Правила выбора Doctrine-типа по интерфейсам |

Если `type_rules` не указаны, используются `DoctrineValueObjectBundle::DEFAULT_TYPE_RULES`:

1. `DateTimeValueObjectType` — приоритет 20, для дат (`DateTryCreateFrom*` + `DateConvertTo*`);
2. `ListValueObjectType` — приоритет 10, для списков (`ListCreateFromArray` + `ListToScalarArray`);
3. `ValueObjectType` — приоритет 0, для скалярных ValueObject (`CreateFrom` + `ConvertToScalar`).

Правила сортируются по убыванию приоритета; первое совпавшее правило определяет класс Doctrine-типа. Если класс реализует только одну группу интерфейсов из правила, выбрасывается `DoctrineValueObjectBundleException`.

## Автоматическая регистрация типов

Бандл не привязан к конкретным директориям: ValueObject должны быть зарегистрированы как сервисы с `autoconfigure: true`.

```yaml
# config/services.yaml
services:
    App\Domain\ValueObject\:
        resource: '../src/Domain/ValueObject/'
        autoconfigure: true
```

1. Бандл вызывает `registerAttributeForAutoconfiguration()` для атрибута `#[DoctrineType]`.
2. Каждому ValueObject-сервису с этим атрибутом автоматически добавляется тег `doctrine_value_object.type` (с именем типа и `db_type`).
3. Compiler pass `RegisterDoctrineTypesPass` собирает помеченные сервисы, определяет класс Doctrine-типа через `TypeResolver` и сохраняет описание в параметр контейнера `doctrine_value_object.types`.
4. В методе `boot()` бандл регистрирует типы в Doctrine `Type::getTypeRegistry()`.

Абстрактные классы и интерфейсы игнорируются. Если класс с атрибутом не реализует требуемые интерфейсы, выбрасывается `DoctrineValueObjectBundleException`.

### Атрибут `#[DoctrineType]`

```php
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Attribute\DoctrineType;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Attribute\DoctrineType\DbType;

#[DoctrineType(name: 'email', dbType: DbType::String)]
final readonly class Email extends NonEmptyString {}
```

- `name` — имя Doctrine-типа. Если не указано, используется FQCN класса ValueObject.
- `dbType` — явный тип колонки: любой встроенный тип Doctrine DBAL через `DbType` (`Integer`, `Bigint`, `SmallInt`, `Float`, `Decimal`, `String`, `Text`, `Boolean`, `Guid`, `Binary`, `Blob`, `Date`, `Time`, `DateTime`, `DateTimeTz`, `DateTimeUtc`, `Json`, `Jsonb` и т.д.) либо имя типа строкой (включая собственный зарегистрированный тип). Если не указан, тип колонки и binding type определяются по возвращаемому типу метода `toScalar()` (`string`, `int`, `float`, `bool`, `array` → JSON).

### Использование в сущности Doctrine

```php
#[ORM\Column(type: 'email')]
private Email $email;
```

или, если имя типа не задано:

```php
#[ORM\Column(type: Email::class)]
private Email $email;
```

## Классы типов

### `Type\ValueObjectType`

Универсальный тип для скалярных ValueObject (`CreateFrom` + `ConvertToScalar`).

- `convertToDatabaseValue()` вызывает `toScalar()` и передаёт значение в выбранный тип Doctrine DBAL;
- `convertToPHPValue()` преобразует значение через выбранный тип Doctrine DBAL и вызывает `from()`;
- `getSQLDeclaration()`, `getBindingType()` и SQL-преобразования делегируются выбранному типу Doctrine DBAL, поэтому используются возможности конкретной БД (VARCHAR/TEXT, JSON/JSONB, BOOLEAN и т.д.);
- поддерживает `null`.

### `Type\ListValueObjectType`

Тип для списков (`ListCreateFromArray` + `ListToScalarArray`). В БД хранит JSON-массив скаляров, используя платформенный JSON-тип Doctrine DBAL (например, `JSON` в PostgreSQL/MySQL, `CLOB` в SQLite). Тип колонки можно переопределить через `dbType` (например, `DbType::Jsonb`).

### `Type\DateTimeValueObjectType`

Хранит дату в платформенном типе даты со временем (по умолчанию `datetimetz_immutable`, SQL-декларация и формат берутся из текущей платформы БД: `TIMESTAMP WITH TIME ZONE` в PostgreSQL, `DATETIME` в MySQL/SQLite, `DATETIMEOFFSET` в SQL Server и т.д.). Тип можно переопределить через `dbType` (`DbType::Date`, `DateTime`, `DateTimeTz`, `DateTimeUtc`, `Time`). При чтении восстанавливает ValueObject через `tryFromDateTime`, `tryFromString` или `tryFromTimestamp`.

## Ручная регистрация типа

Если автоконфигурация не подходит, тип можно зарегистрировать вручную:

```php
use Doctrine\DBAL\Types\Type;
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Type\ValueObjectType;

Type::addType('email', ValueObjectType::class);
```

При использовании бандла с атрибутом `#[DoctrineType]` это не требуется.
