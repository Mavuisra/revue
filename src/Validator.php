<?php

namespace App;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validation;

class Validator {
    private $validator;

    public function __construct() {
        $this->validator = Validation::createValidator();
    }

    public function validateArticle($data) {
        $constraints = new Assert\Collection([
            'title' => [
                new Assert\NotBlank(['message' => 'Le titre est obligatoire']),
                new Assert\Length([
                    'min' => 10,
                    'max' => 255,
                    'minMessage' => 'Le titre doit faire au moins {{ limit }} caractères',
                    'maxMessage' => 'Le titre ne peut pas dépasser {{ limit }} caractères'
                ])
            ],
            'abstract' => [
                new Assert\NotBlank(['message' => 'Le résumé est obligatoire']),
                new Assert\Length([
                    'min' => 100,
                    'max' => 1000,
                    'minMessage' => 'Le résumé doit faire au moins {{ limit }} caractères',
                    'maxMessage' => 'Le résumé ne peut pas dépasser {{ limit }} caractères'
                ])
            ],
            'authors' => [
                new Assert\NotBlank(['message' => 'Les auteurs sont obligatoires']),
                new Assert\Type(['type' => 'array']),
                new Assert\Count([
                    'min' => 1,
                    'minMessage' => 'Au moins un auteur est requis'
                ])
            ],
            'keywords' => [
                new Assert\NotBlank(['message' => 'Les mots-clés sont obligatoires']),
                new Assert\Type(['type' => 'array']),
                new Assert\Count([
                    'min' => 3,
                    'max' => 10,
                    'minMessage' => 'Au moins {{ limit }} mots-clés sont requis',
                    'maxMessage' => 'Maximum {{ limit }} mots-clés autorisés'
                ])
            ]
        ]);

        return $this->validator->validate($data, $constraints);
    }

    public function validateUser($data) {
        $constraints = new Assert\Collection([
            'email' => [
                new Assert\NotBlank(['message' => 'L\'email est obligatoire']),
                new Assert\Email(['message' => 'L\'email n\'est pas valide'])
            ],
            'password' => [
                new Assert\NotBlank(['message' => 'Le mot de passe est obligatoire']),
                new Assert\Length([
                    'min' => 8,
                    'minMessage' => 'Le mot de passe doit faire au moins {{ limit }} caractères'
                ]),
                new Assert\Regex([
                    'pattern' => '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/',
                    'message' => 'Le mot de passe doit contenir au moins une majuscule, une minuscule et un chiffre'
                ])
            ]
        ]);

        return $this->validator->validate($data, $constraints);
    }
} 