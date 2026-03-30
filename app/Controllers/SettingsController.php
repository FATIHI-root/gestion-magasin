<?php

class SettingsController
{
    private SettingsRepository $settingsRepo;

    public function __construct()
    {
        requireAuth();
        requireRole('admin');
        $this->settingsRepo = new SettingsRepository();
    }

    public function index()
    {
        View::make('settings/index', [
            'settings' => $this->settingsRepo->getAssoc(),
        ]);
    }

    public function update()
    {
        verifyCsrf();

        $payload = [
            'store_name' => clean($_POST['store_name'] ?? ''),
            'store_tagline' => clean($_POST['store_tagline'] ?? ''),
            'company_name' => clean($_POST['company_name'] ?? ''),
            'company_legal_form' => clean($_POST['company_legal_form'] ?? ''),
            'company_address' => clean($_POST['company_address'] ?? ''),
            'company_city' => clean($_POST['company_city'] ?? ''),
            'company_phone' => clean($_POST['company_phone'] ?? ''),
            'company_email' => clean($_POST['company_email'] ?? ''),
            'company_ice' => clean($_POST['company_ice'] ?? ''),
            'company_if' => clean($_POST['company_if'] ?? ''),
            'company_rc' => clean($_POST['company_rc'] ?? ''),
            'company_patente' => clean($_POST['company_patente'] ?? ''),
            'company_cnss' => clean($_POST['company_cnss'] ?? ''),
            'company_capital' => clean($_POST['company_capital'] ?? ''),
            'company_capital_currency' => clean($_POST['company_capital_currency'] ?? ''),
            'company_bank' => clean($_POST['company_bank'] ?? ''),
            'company_rib' => clean($_POST['company_rib'] ?? ''),
        ];

        $errors = [];

        $requiredFields = [
            'store_name' => 'Le nom du magasin est obligatoire.',
            'store_tagline' => 'Le slogan est obligatoire.',
            'company_name' => 'La raison sociale est obligatoire.',
            'company_legal_form' => 'La forme juridique est obligatoire.',
            'company_address' => 'L\'adresse est obligatoire.',
            'company_city' => 'La ville est obligatoire.',
            'company_phone' => 'Le telephone est obligatoire.',
            'company_email' => 'L\'email est obligatoire.',
            'company_ice' => 'Le numero ICE est obligatoire.',
            'company_if' => 'Le numero IF est obligatoire.',
            'company_rc' => 'Le numero RC est obligatoire.',
            'company_patente' => 'Le numero Patente / TP est obligatoire.',
            'company_cnss' => 'Le numero CNSS est obligatoire.',
            'company_capital' => 'Le capital est obligatoire.',
            'company_capital_currency' => 'La devise du capital est obligatoire.',
            'company_bank' => 'La banque est obligatoire.',
            'company_rib' => 'Le RIB est obligatoire.',
        ];

        foreach ($requiredFields as $field => $message) {
            if ($payload[$field] === '') {
                $errors[$field] = $message;
            }
        }

        if ($payload['company_email'] !== '' && !filter_var($payload['company_email'], FILTER_VALIDATE_EMAIL)) {
            $errors['company_email'] = "L'email de la societe est invalide.";
        }

        if ($payload['company_capital'] !== '' && (!is_numeric($payload['company_capital']) || (float)$payload['company_capital'] < 0)) {
            $errors['company_capital'] = 'Le capital doit etre un montant valide.';
        }

        $allowedCurrencies = ['MAD', 'EUR', 'USD', 'GBP'];
        if ($payload['company_capital_currency'] !== '' && !in_array($payload['company_capital_currency'], $allowedCurrencies, true)) {
            $errors['company_capital_currency'] = 'La devise selectionnee est invalide.';
        }

        $current = $this->settingsRepo->getAssoc();
        $logoPath = $current['logo_path'] ?? '';

        if (!empty($_FILES['company_logo']['name'] ?? '')) {
            $upload = $this->handleLogoUpload($_FILES['company_logo'], $logoPath ?: null);
            if (!$upload['ok']) {
                $errors['company_logo'] = $upload['message'];
            } else {
                $logoPath = $upload['path'];
            }
        }

        if (!empty($errors)) {
            Session::flash('error', 'Veuillez corriger les champs en erreur.');
            Session::flash('form_errors', $errors);
            Session::flash('old', $payload);
            Response::redirect('/settings');
        }

        if (!empty($_POST['remove_logo'])) {
            $this->deleteLogoFile($logoPath ?: null);
            $logoPath = '';
        }

        $payload['logo_path'] = $logoPath;
        $payload['company_name'] = $payload['company_name'] !== '' ? $payload['company_name'] : $payload['store_name'];

        $this->settingsRepo->saveMany($payload);

        Logger::update('Parametres magasin', 0, ['store_name' => $payload['store_name']]);
        Session::flash('success', 'Les informations du magasin ont ete mises a jour.');
        Response::redirect('/settings');
    }

    private function handleLogoUpload(array $file, ?string $currentPath = null): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'message' => 'Le televersement du logo a echoue.', 'path' => null];
        }

        if (($file['size'] ?? 0) > 6 * 1024 * 1024) {
            return ['ok' => false, 'message' => 'Le logo ne doit pas depasser 6 Mo.', 'path' => null];
        }

        $tmp = $file['tmp_name'] ?? '';
        $mime = function_exists('mime_content_type') ? (mime_content_type($tmp) ?: '') : '';
        $allowed = [
            'image/png'  => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
            // SVG exclu : peut contenir du JavaScript inline (XSS)
        ];

        if (!isset($allowed[$mime])) {
            return ['ok' => false, 'message' => 'Format du logo non supporte. Utiliser PNG, JPG ou WEBP.', 'path' => null];
        }

        $targetDir = ROOT . '/public/uploads/settings';
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $filename = 'logo_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
        $targetPath = $targetDir . '/' . $filename;

        if (!move_uploaded_file($tmp, $targetPath)) {
            return ['ok' => false, 'message' => "Impossible d'enregistrer le logo sur le serveur.", 'path' => null];
        }

        $this->deleteLogoFile($currentPath);
        return ['ok' => true, 'message' => 'ok', 'path' => 'uploads/settings/' . $filename];
    }

    private function deleteLogoFile(?string $path): void
    {
        $path = trim((string)$path);
        if ($path === '') {
            return;
        }

        $absolute = ROOT . '/public/' . ltrim($path, '/');
        if (is_file($absolute)) {
            @unlink($absolute);
        }
    }
}