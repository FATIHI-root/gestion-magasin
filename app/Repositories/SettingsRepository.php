<?php

class SettingsRepository extends Repository
{
    private string $table = 'settings';

    public function findAll()
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} ORDER BY setting_key ASC");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findById(int $id)
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function getAssoc(): array
    {
        $stmt = $this->db->prepare("SELECT setting_key, setting_value FROM {$this->table}");
        $stmt->execute();
        $rows = $stmt->fetchAll();
        $settings = [];
        foreach ($rows as $row) {
            $settings[$row['setting_key']] = (string)($row['setting_value'] ?? '');
        }
        return $settings;
    }

    public function save($entity)
    {
        return is_array($entity) ? $this->saveMany($entity) : false;
    }

    public function update($entity)
    {
        return is_array($entity) ? $this->saveMany($entity) : false;
    }

    public function saveMany(array $settings): bool
    {
        if (empty($settings)) {
            return true;
        }

        $sql = "INSERT INTO {$this->table} (setting_key, setting_value, created_at, updated_at)
                VALUES (?, ?, NOW(), NOW())
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()";
        $stmt = $this->db->prepare($sql);

        foreach ($settings as $key => $value) {
            $stmt->execute([(string)$key, (string)$value]);
        }

        return true;
    }

    public function delete(int $id, string $table = 'settings')
    {
        return parent::delete($id, $this->table);
    }
}
