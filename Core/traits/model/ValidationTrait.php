<?php
namespace Core\Traits\Model;

use Validators\DataValidator;
use Exception;

trait ValidationTrait
{
    public DataValidator $validate;
    protected array $errors = [];
    protected array $errorForms = [];

    /**
     * Vérifie si les données sont invalides
     */
    public function isInvalidData(): bool
    {
        return !empty($this->validate->getErrors());
    }

    /**
     * Vérifie si les données sont valides
     */
    public function isValidData(): bool
    {
        return empty($this->validate->getErrors());
    }

    /**
     * Nettoie et sécurise les données d'un formulaire.
     */
    public function sanitizeFormData(?array $source = null, bool $ignoreEmpty = false): array
    {
        $data = $source ?? $_POST;
        $clean = [];

        foreach ($data as $key => $val) {
            if (is_array($val)) {
                $clean[$key] = $this->sanitizeFormData($val, $ignoreEmpty);
            } else {
                $val = trim($val);
                if ($ignoreEmpty && $val === '') continue;
                $clean[$key] = htmlspecialchars($val);
            }
        }

        return $clean;
    }

    /**
     * Génère un slug à partir d'une chaîne
     */
    public function generateSlug(string $fieldData): string
    {
        return strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', htmlspecialchars($fieldData)), '-'));
    }

    /**
     * Vérifie si un slug existe déjà
     */
    public function slugExists(string $slug, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE slug = :slug";
        $params = ['slug' => $slug];

        if ($excludeId !== null) {
            $sql .= " AND id != :exclude_id";
            $params['exclude_id'] = $excludeId;
        }

        $this->db->query($sql, $params);
        $result = $this->getData();
        
        return !empty($result) && $result[0]['count'] > 0;
    }

    /**
     * Génère un slug unique
     */
    public function generateUniqueSlug(string $name): string
    {
        $slug = $this->generateSlug($name);
        $originalSlug = $slug;
        $counter = 1;
        
        while ($this->slugExists($slug)) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }
        
        return $slug;
    }
}