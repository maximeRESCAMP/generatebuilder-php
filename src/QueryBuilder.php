<?php

namespace App;

use PDO;

class QueryBuilder
{
    private $from;
    private $limit;
    private $offset;
    private $selects;
    private $order = [];
    private $params = [];
    private $where;

    public function __construct() {}

    public function from(string $table, ?string $alias = null): self
    {
        $alias = isset($alias) ? ' ' . $alias : '';
        $this->from = $table . $alias;
        return $this;
    }

    public function select(array|string ...$selects) : self
    {
        if (count($selects) != count($selects, COUNT_RECURSIVE)) {
            $selects = $selects[0];
        }

        if (isset($this->selects)) {
            $selects = array_merge(explode(', ', $this->selects), $selects);
        }

        $this->selects = implode(', ', $selects);
        return $this;
    }

    public function fetch(PDO $pdo, string $column): string|null
    {
        $sth = $pdo->prepare($this->toSQL());
        $sth->execute($this->params);
        $results = $sth->fetchColumn(3);
        if (!$results) {
            $results = null;
        }
        return $results;
    }

    public function count(PDO $pdo):int
    {
        $sth = $pdo->prepare($this->toSQL());
        $sth->execute($this->params);
        $nbResult = count($sth->fetchAll());
        return $nbResult;
    }



    public function orderBy(string $column, string $sens):self
    {
        $this->order[$column] = $sens;
        return $this;
    }

    public function limit(int $limit): self
    {
        $this->limit = $limit;
        return $this;
    }

    public function offset(int $offset): self
    {
        $this->offset = $offset;
        return $this;
    }

    public function where(string $where): self
    {
        $this->where = $where;
        return $this;
    }

    public function setParam(string $key, string $value): self
    {
        $this->params[$key] = $value;
        return $this;
    }

    public function page(int $page): self
    {
        $this->offset = $this->limit * ($page - 1);
        return $this;
    }

    public function toSQL(): string
    {
        $select = isset($this->selects) ? $this->selects : '*';
        $sql = 'SELECT ' . $select . ' FROM ' . $this->from;
        if (isset($this->where)) {
            $sql .= ' WHERE ' . $this->where;
        }
        if (!empty($this->order)) {
            $sql .= ' ORDER BY ';
            $i = 0;
            foreach ($this->order as $order => $sens) {
                $i++;
                $sql .= $order;
                $sql .= count($this->order) > 1 && count($this->order) > $i ? ', ' : ' ';
                $sql .= in_array($sens, ['DESC', 'ASC']) ? $sens : '';
            }
        }
        if (isset($this->limit)) {
            $sql .= ' LIMIT ' . $this->limit;
        }
        if (isset($this->offset)) {
            $sql .= ' OFFSET ' . $this->offset;
        }
        return $sql;
    }
}
