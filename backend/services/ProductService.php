<?php

require_once __DIR__ . '/EntityService.php';
require_once __DIR__ . '/../dao/ProductDao.php';

class ProductService extends EntityService
{
    public function __construct(PDO $pdo)
    {
        parent::__construct(
            new ProductDao($pdo),
            ['category_id', 'name', 'description', 'price', 'image_url'],
            ['category_id', 'name', 'price']
        );
    }

    protected function validateField(string $field, $value)
    {
        if ($field === 'category_id') {
            $validated = filter_var($value, FILTER_VALIDATE_INT);
            if ($validated === false || $validated < 1) {
                throw new InvalidArgumentException('Category id must be a positive integer.');
            }
            return $validated;
        }
        if ($field === 'name') {
            if (!is_string($value)) {
                throw new InvalidArgumentException('Product name must be a string.');
            }
            $value = trim($value);
            if ($value === '' || mb_strlen($value) > 180) {
                throw new InvalidArgumentException('Product name must be between 1 and 180 characters.');
            }
            return $value;
        }
        if ($field === 'description') {
            if ($value === null || $value === '') {
                return null;
            }
            if (!is_string($value) || mb_strlen($value) > 2000) {
                throw new InvalidArgumentException('Description must be text of at most 2000 characters.');
            }
            return trim($value);
        }
        if ($field === 'image_url') {
            if ($value === null || trim((string) $value) === '') {
                return null;
            }
            $value = trim((string) $value);
            $isRelative = preg_match('#^[A-Za-z0-9_./-]+$#', $value) === 1 && strpos($value, '..') === false;
            $isHttp = filter_var($value, FILTER_VALIDATE_URL) !== false && preg_match('#^https?://#i', $value) === 1;
            if (strlen($value) > 255 || (!$isRelative && !$isHttp)) {
                throw new InvalidArgumentException('Image URL must be an http(s) URL or a relative path such as assets/images/items/1.jpg.');
            }
            return $value;
        }
        if (!is_numeric($value) || !is_finite((float) $value) || (float) $value < 0 || (float) $value > 99999999.99) {
            throw new InvalidArgumentException('Price must be a non-negative number within the supported range.');
        }

        return number_format((float) $value, 2, '.', '');
    }
}
