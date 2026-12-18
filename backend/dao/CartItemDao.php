<?php

require_once __DIR__ . '/BaseDao.php';

class CartItemDao extends BaseDao
{
    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo, 'cart_items', 'cart_item_id', ['cart_id', 'product_id', 'quantity']);
    }
}
