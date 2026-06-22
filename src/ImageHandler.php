<?php

namespace App;

use Intervention\Image\ImageManagerStatic as Image;

class ImageHandler {
    private $uploadPath;
    private $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    private $maxSize = 5242880; // 5MB

    public function __construct($uploadPath = 'uploads/') {
        $this->uploadPath = $uploadPath;
    }

    public function processArticleImage($file, $articleId) {
        try {
            // Vérification du type de fichier
            if (!in_array($file['type'], $this->allowedTypes)) {
                throw new \Exception('Type de fichier non autorisé');
            }

            // Vérification de la taille
            if ($file['size'] > $this->maxSize) {
                throw new \Exception('Fichier trop volumineux');
            }

            // Création des dossiers si nécessaire
            $articlePath = $this->uploadPath . 'articles/' . $articleId . '/';
            if (!file_exists($articlePath)) {
                mkdir($articlePath, 0777, true);
            }

            // Traitement de l'image
            $image = Image::make($file['tmp_name']);
            
            // Redimensionnement pour la vignette
            $image->resize(300, 200, function ($constraint) {
                $constraint->aspectRatio();
                $constraint->upsize();
            });
            $image->save($articlePath . 'thumbnail.jpg');

            // Redimensionnement pour l'affichage
            $image->resize(800, 600, function ($constraint) {
                $constraint->aspectRatio();
                $constraint->upsize();
            });
            $image->save($articlePath . 'display.jpg');

            return [
                'thumbnail' => $articlePath . 'thumbnail.jpg',
                'display' => $articlePath . 'display.jpg'
            ];
        } catch (\Exception $e) {
            error_log("Erreur de traitement d'image : " . $e->getMessage());
            return false;
        }
    }
} 