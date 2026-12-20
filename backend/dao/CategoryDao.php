<?php
declare(strict_types=1);
namespace StockGuard\Dao;
final class CategoryDao extends BaseDao
{
    protected const TABLE = 'categories';
    protected const FIELDS = ['name'];
}
