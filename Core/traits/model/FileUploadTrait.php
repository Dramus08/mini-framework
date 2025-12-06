<?php
namespace Core\Traits\Model;

trait FileUploadTrait
{
    // les differents dossiers pour enregistrer les media 
    public string $folderImageFile = 'uploads/images/';
    public string $folderVideoFile = 'uploads/videos/';
    public string $folderAudioFile = 'uploads/audios/';
    public string $folderFile = 'uploads/files/';

    /**
     * Gestion centralisée de l'upload.
     */
    private function uploadFile($file, $destination)
    {
        return $this->db::uploadFile($this->table, $file, $destination);
    }

    /**
     * Gestion des fichiers pour différentes colonnes
     */
    public function managementFile($column)
    {
        if (!empty($_FILES[$column]['name'])) {
            $data[$column] = $this->uploadFile($_FILES[$column], $this->folderImageFile);
        }

        if (!empty($_FILES[$column]['name'])) {
            $data[$column] = $this->uploadFile($_FILES[$column], $this->folderVideoFile);
        }
        if (!empty($_FILES[$column]['name'])) {
            $data[$column] = $this->uploadFile($_FILES[$column], $this->folderAudioFile);
        }
        if (!empty($_FILES[$column]['name'])) {
            $data[$column] = $this->uploadFile($_FILES[$column], $this->folderFile);
        }
    }
}