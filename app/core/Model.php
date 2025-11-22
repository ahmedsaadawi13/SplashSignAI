// FILE: /app/core/Model.php
<?php

class Model {
    protected $db;
    protected $table;
    protected $primaryKey = 'id';

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function all($where = '', $params = []) {
        $sql = "SELECT * FROM {$this->table}";
        if ($where) {
            $sql .= " WHERE $where";
        }
        return $this->db->fetchAll($sql, $params);
    }

    public function find($id) {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = :id LIMIT 1";
        return $this->db->fetchOne($sql, ['id' => $id]);
    }

    public function where($conditions, $params = []) {
        $sql = "SELECT * FROM {$this->table} WHERE $conditions";
        return $this->db->fetchAll($sql, $params);
    }

    public function first($conditions, $params = []) {
        $sql = "SELECT * FROM {$this->table} WHERE $conditions LIMIT 1";
        return $this->db->fetchOne($sql, $params);
    }

    public function create($data) {
        if (in_array('tenant_id', $this->getTableColumns()) && !isset($data['tenant_id'])) {
            $data['tenant_id'] = Auth::tenantId();
        }

        if (in_array('created_at', $this->getTableColumns()) && !isset($data['created_at'])) {
            $data['created_at'] = date('Y-m-d H:i:s');
        }

        if (in_array('updated_at', $this->getTableColumns()) && !isset($data['updated_at'])) {
            $data['updated_at'] = date('Y-m-d H:i:s');
        }

        return $this->db->insert($this->table, $data);
    }

    public function update($id, $data) {
        if (in_array('updated_at', $this->getTableColumns())) {
            $data['updated_at'] = date('Y-m-d H:i:s');
        }

        return $this->db->update(
            $this->table,
            $data,
            "{$this->primaryKey} = :id",
            ['id' => $id]
        );
    }

    public function delete($id) {
        return $this->db->delete(
            $this->table,
            "{$this->primaryKey} = :id",
            ['id' => $id]
        );
    }

    public function count($where = '', $params = []) {
        $sql = "SELECT COUNT(*) FROM {$this->table}";
        if ($where) {
            $sql .= " WHERE $where";
        }
        return $this->db->fetchColumn($sql, $params);
    }

    public function paginate($page = 1, $perPage = 20, $where = '', $params = []) {
        $offset = ($page - 1) * $perPage;

        $countSql = "SELECT COUNT(*) FROM {$this->table}";
        if ($where) {
            $countSql .= " WHERE $where";
        }
        $total = $this->db->fetchColumn($countSql, $params);

        $sql = "SELECT * FROM {$this->table}";
        if ($where) {
            $sql .= " WHERE $where";
        }
        $sql .= " LIMIT $perPage OFFSET $offset";

        $data = $this->db->fetchAll($sql, $params);

        return [
            'data' => $data,
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $page,
            'last_page' => ceil($total / $perPage)
        ];
    }

    protected function getTableColumns() {
        static $columns = [];

        if (!isset($columns[$this->table])) {
            $sql = "SHOW COLUMNS FROM {$this->table}";
            $result = $this->db->fetchAll($sql);
            $columns[$this->table] = array_column($result, 'Field');
        }

        return $columns[$this->table];
    }
}
