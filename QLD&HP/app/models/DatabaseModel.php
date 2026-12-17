<?php
declare(strict_types=1);
abstract class DatabaseModel
{
    protected PDO $db;
    public function __construct(PDO $db) { $this->db=$db; }
}
