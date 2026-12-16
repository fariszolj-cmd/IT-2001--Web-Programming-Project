<?php

require_once __DIR__ . '/EntityService.php';
require_once __DIR__ . '/../dao/CartItemDao.php';

class CartItemService extends EntityService
{
    public function __construct(PDO $pdo)
    {
        parent::__construct(
            new CartItemDao($pdo),
            ['cart_id', 'product_id', 'quantity'],
            ['cart_id', 'product_id', 'quantity']
        );
    }

    protected function validateField(string $field, $value)
    {
        $validated = filter_var($value, FILTER_VALIDATE_INT);
        if ($field === 'quantity') {
            if ($validated === false || $validated < 1 || $validated > 99) {
                throw new InvalidArgumentException('Quantity must be an integer between 1 and 99.');
            }
            return $validated;
        }
        if ($validated === false || $validated < 1) {
            throw new InvalidArgumentException(str_replace('_', ' ', ucfirst($field)) . ' must be a positive integer.');
        }
        return $validated;
    }
}
