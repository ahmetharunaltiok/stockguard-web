<?php
declare(strict_types=1);
namespace StockGuard\Dao;
final class SupplierDao extends BaseDao
{
    protected const TABLE = 'suppliers';
    protected const FIELDS = ['name', 'email', 'phone'];
}
