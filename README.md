# Symfony Value Object

Библиотека для описания доменных ValueObject и Symfony-бандлы для их автоматической интеграции с Doctrine DBAL и Symfony Serializer.

## Возможности

- Базовые абстракции ValueObject: строки, целые числа, даты, списки, ULID, MongoDB ObjectId.
- Атрибут `#[DoctrineType]` для автоматической регистрации ValueObject как типа Doctrine.
- Универсальные Doctrine-типы для любой БД (делегирование платформенным типам Doctrine DBAL): `ValueObjectType`, `ListValueObjectType`, `DateTimeValueObjectType`.
- Нормализаторы Symfony Serializer: `CommonNormalizer`, `DateTimeNormalizer`, `EnumNormalizer`, `ListNormalizer`, `TypedListNormalizer`.
- Автоматическая регистрация нормализаторов (`NormalizerBundle`) и Doctrine-типов (`DoctrineValueObjectBundle`) через Symfony-бандлы.
- Отладочные консольные команды для просмотра зарегистрированных Doctrine-типов и нормализаторов.
- Готовое окружение для разработки: Docker Compose + Taskfile.

## Установка

Добавить репозиторий в `composer.json`:
```bash
    "repositories": [
        {
            "type": "github",
            "url": "https://github.com/ZemEr1001/symfony-value-object"
        }
    ],
```

Установить пакет
```bash
composer require zem-er-1001/symfony-value-object
```

Требования: PHP >= 8.5, Doctrine DBAL >=4.0 <4.6, Symfony ^7.1 или ^8.0.

## Подключение бандла

Symfony Flex подключит бандл автоматически. При ручной регистрации добавьте его в `config/bundles.php`:

```php
return [
    // ...
    ZemEr1001\ValueObject\DoctrineValueObjectBundle\DoctrineValueObjectBundle::class => ['all' => true],
    ZemEr1001\ValueObject\Normalizer\NormalizerBundle::class => ['all' => true],
];
```

`DoctrineValueObjectBundle` отвечает за интеграцию с Doctrine DBAL, `NormalizerBundle` — за регистрацию нормализаторов Symfony Serializer. Бандлы можно подключать независимо друг от друга.


ValueObject-классы регистрируются как сервисы только для получения тега автоконфигурации. Контейнер никогда не создает их экземпляры. Бандл найдёт их по атрибуту `#[DoctrineType]`:

```yaml
# config/services.yaml
services:
    App\Domain\ValueObject\:
        resource: '../src/Domain/ValueObject/'
        autoconfigure: true
        autowire: false
```

Конфигурация бандла необязательна (по умолчанию используются встроенные `type_rules`):

```yaml
# config/packages/doctrine_value_object.yaml
doctrine_value_object:
    type_rules: ... # переопределение правил выбора Doctrine-типа
```

## Быстрый пример

```php
use ZemEr1001\ValueObject\DoctrineValueObjectBundle\Attribute\DoctrineType;
use ZemEr1001\ValueObject\ValueObject\AbstractType\NonEmptyString;

#[DoctrineType]
final readonly class Email extends NonEmptyString
{
}
```

```php
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
final class User
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Email::class)]
    private Email $email;

    public function __construct(Email $email)
    {
        $this->email = $email;
    }
}
```

```php
$email = Email::from('user@example.com');
echo $email->toScalar(); // user@example.com
```

## Консольные команды

Бандлы автоматически регистрируют отладочные команды:

- `debug:value-object:types` (подключается с `DoctrineValueObjectBundle`) — выводит таблицу маппинга ValueObject на Doctrine-типы: название типа, класс ValueObject и класс Doctrine Type.

```bash
bin/console debug:value-object:types
```

## Документация

- [ValueObject: базовые типы и интерфейсы](docs/value-objects.md)
- [Symfony-бандл и Doctrine-типы](docs/doctrine-bundle.md)
- [Symfony Serializer и нормализаторы](docs/serializer.md)
- [Разработка, Docker и Taskfile](docs/development.md)

## Демо

Проект демонстрирующий возможности библиотеки: [symfony-value-object-demo](https://github.com/ZemEr1001/symfony-value-object-demo)

## Разработка

```bash
task build    # собрать Docker-образ
task install  # установить зависимости
task test     # запустить тесты
task lint     # PHPStan
```

Подробнее — в [docs/development.md](docs/development.md).

## Лицензия

MIT.
