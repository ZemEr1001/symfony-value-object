# Разработка, Docker и Taskfile

## Структура проекта

```
src/                             исходный код библиотеки (PSR-4: ZemEr1001\ValueObject\)
  AbstractTypes/                 базовые абстрактные ValueObject
  DoctrineValueObjectBundle/     Symfony-бандл, Doctrine-типы, compiler pass
  Normalizer/                    нормализаторы Symfony Serializer и NormalizerBundle
docker/php/Dockerfile            образ PHP 8.5 + Composer
docker/compose.yaml              сервис php для локальной разработки
Taskfile.yml                     команды запуска тестов и проверок
tests/                           PHPUnit-тесты и фикстуры
docs/                            документация
```

## Требования

- Docker и Docker Compose
- [Task](https://taskfile.dev/) (опционально — можно запускать команды `docker compose -f docker/compose.yaml` напрямую)

## Команды Taskfile

| Команда | Действие |
|---|---|
| `task build` | Собрать Docker-образ PHP |
| `task install` | `composer install` в контейнере |
| `task update` | `composer update` в контейнере |
| `task test` | Запустить PHPUnit |
| `task phpstan` | Запустить PHPStan |
| `task lint` | Все проверки (PHPStan) |
| `task shell` | Открыть shell в контейнере |
| `task up` / `task down` | Поднять/остановить контейнеры |
| `task clean` | Удалить кэш PHPUnit и временные файлы |

Пример без Task:

```bash
docker compose -f docker/compose.yaml build
docker compose -f docker/compose.yaml run --rm php composer install
docker compose -f docker/compose.yaml run --rm php vendor/bin/phpunit
docker compose -f docker/compose.yaml run --rm php vendor/bin/phpstan analyse --no-progress
```

## Composer-скрипты

```bash
composer test      # vendor/bin/phpunit
composer phpstan   # vendor/bin/phpstan analyse --no-progress
composer lint      # phpstan
```

## Тесты

- Конфигурация: `phpunit.xml.dist`, тесты в `tests/`.
- Тестовые фикстуры ValueObject: `tests/Fixture/ValueObject`.
- Покрыты базовые абстракции, `TypeResolver`, Doctrine-типы, `RegisterDoctrineTypesPass` с автоконфигурацией атрибута `#[DoctrineType]`, конфигурация бандла и нормализаторы Serializer.

Перед отправкой изменений выполните:

```bash
task test
task lint
```

## Публикация пакета

Пакет оформлен как Composer-библиотека типа `symfony-bundle`:

- имя: `zem-er-1001/symfony-value-object`;
- автозагрузка: `ZemEr1001\ValueObject\` → `src/`;
- точки входа бандлов:
  - `ZemEr1001\ValueObject\DoctrineValueObjectBundle\DoctrineValueObjectBundle` (Doctrine-типы);
  - `ZemEr1001\ValueObject\Normalizer\NormalizerBundle` (нормализаторы Serializer).

Для подключения из другого проекта через локальный путь или VCS-репозиторий используйте стандартные возможности Composer:

```json
{
    "repositories": [
        {"type": "vcs", "url": "https://example.com/zem-er-1001/symfony-value-object.git"}
    ],
    "require": {
        "zem-er-1001/symfony-value-object": "^1.0"
    }
}
```
