<p align="center">
    <a href="https://github.com/yiisoft" target="_blank">
        <img alt="Yii Framework" src="https://avatars0.githubusercontent.com/u/993323" height="100px">
    </a>
    <h1 align="center">Yii2 DB Extension</h1>
</p>

[Yii2](https://github.com/yiisoft/yii2) extension for working with databases: a base repository class for ActiveRecord models, a transaction manager, and a behavior that fills date and time attributes.

[![PHP](https://img.shields.io/badge/%3E%3D7.4-7A86B8.svg?style=for-the-badge&logo=php&logoColor=white&label=PHP)](https://www.php.net/releases/7_4_0.php)
[![Yii 2.0.x](https://img.shields.io/badge/%3E%3D2.0.53-247BA0.svg?style=for-the-badge&logo=yii&logoColor=white&label=Yii)](https://github.com/yiisoft/yii2/tree/2.0.53)
[![Total Downloads](https://img.shields.io/packagist/dt/mspirkov/yii2-db.svg?style=for-the-badge&logo=composer&logoColor=white&label=Downloads)](https://packagist.org/packages/mspirkov/yii2-db)
[![Tests](https://img.shields.io/github/actions/workflow/status/mspirkov/yii2-db/tests.yml?branch=main&style=for-the-badge&logo=github&label=Tests)](https://github.com/mspirkov/yii2-db/actions/workflows/tests.yml)
[![Coverage](https://img.shields.io/codecov/c/github/mspirkov/yii2-db.svg?branch=main&style=for-the-badge&logo=codecov&logoColor=white&label=Coverage)](https://codecov.io/github/mspirkov/yii2-db)
[![PHPStan Level Max](https://img.shields.io/badge/Max-7A86B8.svg?style=for-the-badge&label=PHPStan%20Level)](https://github.com/mspirkov/yii2-db/blob/main/phpstan.dist.neon)

## Support

If you like this project, give it a ⭐ on [GitHub](https://github.com/mspirkov/yii2-db) — it helps others
discover it.

## Installation

Run

```bash
php composer.phar require mspirkov/yii2-db
```

or add

```json
"mspirkov/yii2-db": "^1.0"
```

to the `require` section of your `composer.json` file.

## Components

- [AbstractRepository](#abstractrepository)
- [DateTimeBehavior](#datetimebehavior)
- [TransactionManager](#transactionmanager)

### AbstractRepository

An abstract class for creating repositories that interact with ActiveRecord models.

Contains the most commonly used methods:

- `findOne` - finds a single ActiveRecord model based on the provided condition.
- `findAll` - finds all ActiveRecord models based on the provided condition.
- `save` - saves an ActiveRecord model to the database.
- `delete` - deletes an ActiveRecord model from the database.
- `updateAll` - updates the whole table using the provided attribute values and conditions.
- `deleteAll` - deletes rows in the table using the provided conditions.

It also has several additional methods:

- `findOneWith` - finds a single ActiveRecord model based on the provided condition and eager loads
  the specified relations.
- `findAllWith` - finds all ActiveRecord models based on the provided condition and eager loads
  the specified relations.
- `getTableSchema` - returns the schema information of the DB table associated with current ActiveRecord class.
- `find` - creates and returns a new ActiveQuery instance for the current ActiveRecord model.

The condition in `findOneWith` and `findAllWith` is interpreted in the same way as in `findOne` and `findAll`:
a scalar value or a list of values is a primary key, and an associative array is a hash condition whose keys
must be column names. For other conditions, add a method to your repository and build the query with `find`.

This way, you can separate the logic of executing queries from the ActiveRecord models themselves. This will make your ActiveRecord models thinner and simpler. It will also make testing easier, as you can mock the methods for working with the database.

#### Usage example

Create an interface based on `RepositoryInterface`:

```php
use MSpirkov\Yii2\Db\ActiveRecord\RepositoryInterface;

/**
 * @extends RepositoryInterface<Product>
 */
interface ProductRepositoryInterface extends RepositoryInterface
{
    /**
     * @return Product[]
     */
    public function findForMainPage(int $limit): array;
}
```

Next, create your repository:

```php
use MSpirkov\Yii2\Db\ActiveRecord\AbstractRepository;

/**
 * @extends AbstractRepository<Product>
 */
final class ProductRepository extends AbstractRepository implements ProductRepositoryInterface
{
    public function __construct()
    {
        parent::__construct(Product::class);
    }

    public function findForMainPage(int $limit): array
    {
        return $this->find()
            ->where(['hidden' => 0])
            ->orderBy(['id' => SORT_DESC])
            ->limit($limit)
            ->all();
    }
}
```

After that, specify the implementation of the `ProductRepositoryInterface` interface in the container in the `definitions` section:

```php
return [
    ...
    'container' => [
        'definitions' => [
            ProductRepositoryInterface::class => ProductRepository::class,
        ],
    ],
    ...
];
```

After that, you can use the repository as follows:

```php
final readonly class MainService
{
    private const int PRODUCTS_LIMIT = 20;

    public function __construct(
        private ProductRepositoryInterface $productRepository,
    ) {}

    /**
     * @return array{
     *     products: Product[],
     * }
     */
    public function getMainData(): array
    {
        $products = $this->productRepository->findForMainPage(self::PRODUCTS_LIMIT);

        return [
            'products' => $products,
        ];
    }
}
```

### DateTimeBehavior

Behavior for ActiveRecord models that automatically fills the specified attributes with the current date and time.

#### Usage example

```php
use MSpirkov\Yii2\Db\ActiveRecord\DateTimeBehavior;

/**
 * @property int $id
 * @property string $content
 * @property string $created_at
 * @property string|null $updated_at
 */
final class Message extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{messages}}';
    }

    public function behaviors(): array
    {
        return [
            DateTimeBehavior::class,
        ];
    }
}
```

By default, this behavior will fill the `created_at` attribute with the date and time when the associated
AR object is being inserted; it will fill the `updated_at` attribute with the date and time when the AR object
is being updated. Unlike Yii's `TimestampBehavior`, `updated_at` is not filled on insert.

The date and time are determined relative to `$timeZone`. If it is not set, the application time zone
(`Yii::$app->timeZone`) is used.

If your attribute names are different or you want to use a different way of calculating the timestamp,
you may configure the `$createdAtAttribute`, `$updatedAtAttribute` and `$value` properties like the following:

```php
use MSpirkov\Yii2\Db\ActiveRecord\DateTimeBehavior;
use yii\db\Expression;

/**
 * @property int $id
 * @property string $content
 * @property string $create_time
 * @property string|null $update_time
 */
final class Message extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{messages}}';
    }

    public function behaviors(): array
    {
        return [
            [
                'class' => DateTimeBehavior::class,
                'createdAtAttribute' => 'create_time',
                'updatedAtAttribute' => 'update_time',
                'value' => new Expression('NOW()'),
            ],
        ];
    }
}
```

### TransactionManager

A utility class for managing database transactions with a consistent and safe approach.

This class simplifies the process of wrapping database operations within transactions,
ensuring that changes are either fully committed or completely rolled back in case of errors.

It provides two main methods:

- `safeWrap` - executes a callable within a transaction, safely handling exceptions and logging them.
- `wrap` - executes a callable within a transaction.

Note that `safeWrap` returns `false` both when an exception occurs and when the callable itself returns `false`.

#### Usage example

##### Initialization

Add the definition to the `container` configuration in the `definitions` section:

```php
use MSpirkov\Yii2\Db\TransactionManagerInterface;
use MSpirkov\Yii2\Db\TransactionManager;

return [
    ...
    'container' => [
        'definitions' => [
            TransactionManagerInterface::class => static fn() => new TransactionManager(Yii::$app->db),
        ],
    ],
    ...
];
```

##### Usage

```php
use MSpirkov\Yii2\Db\TransactionManagerInterface;

final readonly class ProductService
{
    public function __construct(
        private TransactionManagerInterface $transactionManager,
        private FilesystemInterface $filesystem,
        private ProductRepositoryInterface $productRepository,
    ) {}

    /**
     * @return array{success: bool, message?: string}
     */
    public function deleteProduct(int $id): array
    {
        $product = $this->productRepository->findOne($id);

        // There's some logic here. For example, checking for the existence of a product.

        $transactionResult = $this->transactionManager->safeWrap(function () use ($product) {
            $this->productRepository->delete($product);
            $this->filesystem->delete($product->file_path);

            return [
                'success' => true,
            ];
        });

        if ($transactionResult === false) {
            return [
                'success' => false,
                'message' => 'Something went wrong',
            ];
        }

        return $transactionResult;
    }
}
```
