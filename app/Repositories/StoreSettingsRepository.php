<?php

class StoreSettingsRepository extends Repository
{
    private string $table = 'settings';

    public function findAll()
    {
        return $this->getSettings();
    }

    public function findById(int $id)
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function save($entity)
    {
        return is_array($entity) ? $this->update($entity) : false;
    }

    public function update($entity)
    {
        if (!is_array($entity)) {
            return false;
        }

        $map = [
            'store_name' => 'store_name',
            'company_name' => 'company_name',
            'company_legal_form' => 'company_legal_form',
            'company_address' => 'company_address',
            'company_city' => 'company_city',
            'company_phone' => 'company_phone',
            'company_email' => 'company_email',
            'company_ice' => 'company_ice',
            'company_if' => 'company_if',
            'company_rc' => 'company_rc',
            'company_patente' => 'company_patente',
            'company_cnss' => 'company_cnss',
            'company_capital' => 'company_capital',
            'company_bank' => 'company_bank',
            'company_rib' => 'company_rib',
            'logo_path' => 'logo_path',
            'store_tagline' => 'store_tagline',
        ];

        $sql = "INSERT INTO {$this->table} (setting_key, setting_value, created_at, updated_at)
                VALUES (?, ?, NOW(), NOW())
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()";
        $stmt = $this->db->prepare($sql);

        foreach ($map as $source => $key) {
            if (!array_key_exists($source, $entity)) {
                continue;
            }
            $stmt->execute([$key, (string)$entity[$source]]);
        }

        return true;
    }

    public function getSettings(): array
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

    public function delete(int $id, string $table = 'settings')
    {
        return parent::delete($id, $this->table);
    }
}
