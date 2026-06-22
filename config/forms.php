<?php
// Configuration des formulaires
define('FORM_TOKEN_NAME', 'form_token');
define('FORM_TOKEN_LENGTH', 32);
define('MAX_FORM_SUBMITS', 5); // Nombre maximum de soumissions par minute
define('FORM_SUBMIT_TIMEOUT', 60); // Timeout en secondes

// Fonction pour générer un token de formulaire
function generateFormToken() {
    if (!isset($_SESSION[FORM_TOKEN_NAME])) {
        $_SESSION[FORM_TOKEN_NAME] = bin2hex(random_bytes(FORM_TOKEN_LENGTH));
    }
    return $_SESSION[FORM_TOKEN_NAME];
}

// Fonction pour vérifier le token d'un formulaire
function verifyFormToken($token) {
    if (!isset($_SESSION[FORM_TOKEN_NAME]) || $token !== $_SESSION[FORM_TOKEN_NAME]) {
        return false;
    }
    return true;
}

// Fonction pour nettoyer les tokens de formulaire
function cleanFormTokens() {
    if (isset($_SESSION[FORM_TOKEN_NAME])) {
        unset($_SESSION[FORM_TOKEN_NAME]);
    }
}

// Fonction pour valider les données d'un formulaire
function validateFormData($data, $rules) {
    $errors = [];
    
    foreach ($rules as $field => $rule) {
        if (!isset($data[$field])) {
            if (isset($rule['required']) && $rule['required']) {
                $errors[$field] = "Le champ {$field} est requis";
            }
            continue;
        }
        
        $value = $data[$field];
        
        // Validation du type
        if (isset($rule['type'])) {
            switch ($rule['type']) {
                case 'email':
                    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        $errors[$field] = "L'adresse email n'est pas valide";
                    }
                    break;
                    
                case 'url':
                    if (!filter_var($value, FILTER_VALIDATE_URL)) {
                        $errors[$field] = "L'URL n'est pas valide";
                    }
                    break;
                    
                case 'numeric':
                    if (!is_numeric($value)) {
                        $errors[$field] = "Le champ doit être numérique";
                    }
                    break;
                    
                case 'integer':
                    if (!filter_var($value, FILTER_VALIDATE_INT)) {
                        $errors[$field] = "Le champ doit être un nombre entier";
                    }
                    break;
                    
                case 'float':
                    if (!filter_var($value, FILTER_VALIDATE_FLOAT)) {
                        $errors[$field] = "Le champ doit être un nombre décimal";
                    }
                    break;
                    
                case 'date':
                    if (!strtotime($value)) {
                        $errors[$field] = "La date n'est pas valide";
                    }
                    break;
            }
        }
        
        // Validation de la longueur
        if (isset($rule['min_length'])) {
            if (strlen($value) < $rule['min_length']) {
                $errors[$field] = "Le champ doit contenir au moins {$rule['min_length']} caractères";
            }
        }
        
        if (isset($rule['max_length'])) {
            if (strlen($value) > $rule['max_length']) {
                $errors[$field] = "Le champ ne doit pas dépasser {$rule['max_length']} caractères";
            }
        }
        
        // Validation des valeurs autorisées
        if (isset($rule['allowed_values'])) {
            if (!in_array($value, $rule['allowed_values'])) {
                $errors[$field] = "La valeur n'est pas autorisée";
            }
        }
        
        // Validation personnalisée
        if (isset($rule['custom_validation'])) {
            $result = $rule['custom_validation']($value);
            if ($result !== true) {
                $errors[$field] = $result;
            }
        }
    }
    
    return $errors;
}

// Fonction pour nettoyer les données d'un formulaire
function sanitizeFormData($data) {
    $cleaned = [];
    
    foreach ($data as $key => $value) {
        if (is_array($value)) {
            $cleaned[$key] = sanitizeFormData($value);
        } else {
            $cleaned[$key] = htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
        }
    }
    
    return $cleaned;
}

// Fonction pour vérifier le nombre de soumissions de formulaire
function checkFormSubmissions($formId) {
    if (!isset($_SESSION['form_submissions'][$formId])) {
        $_SESSION['form_submissions'][$formId] = [
            'count' => 0,
            'timestamp' => time()
        ];
    }
    
    $submissions = &$_SESSION['form_submissions'][$formId];
    
    // Réinitialiser le compteur si le timeout est dépassé
    if (time() - $submissions['timestamp'] > FORM_SUBMIT_TIMEOUT) {
        $submissions['count'] = 0;
        $submissions['timestamp'] = time();
    }
    
    // Vérifier si la limite est atteinte
    if ($submissions['count'] >= MAX_FORM_SUBMITS) {
        return false;
    }
    
    $submissions['count']++;
    return true;
}

// Fonction pour générer un champ de formulaire
function generateFormField($type, $name, $value = '', $attributes = []) {
    $defaultAttributes = [
        'class' => 'form-control',
        'id' => $name,
        'name' => $name
    ];
    
    $attributes = array_merge($defaultAttributes, $attributes);
    
    switch ($type) {
        case 'text':
        case 'email':
        case 'password':
        case 'number':
        case 'tel':
        case 'url':
            return sprintf(
                '<input type="%s" value="%s" %s>',
                $type,
                htmlspecialchars($value),
                generateAttributes($attributes)
            );
            
        case 'textarea':
            return sprintf(
                '<textarea %s>%s</textarea>',
                generateAttributes($attributes),
                htmlspecialchars($value)
            );
            
        case 'select':
            $options = isset($attributes['options']) ? $attributes['options'] : [];
            unset($attributes['options']);
            
            $html = sprintf('<select %s>', generateAttributes($attributes));
            
            foreach ($options as $optionValue => $optionLabel) {
                $selected = $optionValue == $value ? ' selected' : '';
                $html .= sprintf(
                    '<option value="%s"%s>%s</option>',
                    htmlspecialchars($optionValue),
                    $selected,
                    htmlspecialchars($optionLabel)
                );
            }
            
            $html .= '</select>';
            return $html;
            
        case 'checkbox':
            $checked = $value ? ' checked' : '';
            return sprintf(
                '<input type="checkbox" value="1"%s %s>',
                $checked,
                generateAttributes($attributes)
            );
            
        case 'radio':
            $options = isset($attributes['options']) ? $attributes['options'] : [];
            unset($attributes['options']);
            
            $html = '';
            foreach ($options as $optionValue => $optionLabel) {
                $checked = $optionValue == $value ? ' checked' : '';
                $html .= sprintf(
                    '<label><input type="radio" value="%s"%s %s> %s</label>',
                    htmlspecialchars($optionValue),
                    $checked,
                    generateAttributes($attributes),
                    htmlspecialchars($optionLabel)
                );
            }
            return $html;
            
        default:
            return '';
    }
}

// Fonction pour générer les attributs HTML
function generateAttributes($attributes) {
    $html = '';
    foreach ($attributes as $key => $value) {
        $html .= sprintf(' %s="%s"', $key, htmlspecialchars($value));
    }
    return $html;
}

// Fonction pour générer un label de formulaire
function generateFormLabel($for, $text, $attributes = []) {
    $defaultAttributes = [
        'class' => 'form-label'
    ];
    
    $attributes = array_merge($defaultAttributes, $attributes);
    
    return sprintf(
        '<label for="%s" %s>%s</label>',
        $for,
        generateAttributes($attributes),
        htmlspecialchars($text)
    );
}

// Fonction pour générer un message d'erreur de formulaire
function generateFormError($message, $attributes = []) {
    $defaultAttributes = [
        'class' => 'invalid-feedback'
    ];
    
    $attributes = array_merge($defaultAttributes, $attributes);
    
    return sprintf(
        '<div %s>%s</div>',
        generateAttributes($attributes),
        htmlspecialchars($message)
    );
}

// Fonction pour générer un groupe de formulaire
function generateFormGroup($label, $field, $error = '', $attributes = []) {
    $defaultAttributes = [
        'class' => 'mb-3'
    ];
    
    $attributes = array_merge($defaultAttributes, $attributes);
    
    $html = sprintf('<div %s>', generateAttributes($attributes));
    $html .= $label;
    $html .= $field;
    if ($error) {
        $html .= generateFormError($error);
    }
    $html .= '</div>';
    
    return $html;
}

// Fonction pour générer un bouton de formulaire
function generateFormButton($text, $type = 'submit', $attributes = []) {
    $defaultAttributes = [
        'class' => 'btn btn-primary',
        'type' => $type
    ];
    
    $attributes = array_merge($defaultAttributes, $attributes);
    
    return sprintf(
        '<button %s>%s</button>',
        generateAttributes($attributes),
        htmlspecialchars($text)
    );
}

// Fonction pour générer un champ caché
function generateHiddenField($name, $value) {
    return sprintf(
        '<input type="hidden" name="%s" value="%s">',
        htmlspecialchars($name),
        htmlspecialchars($value)
    );
}

// Fonction pour générer un champ de fichier
function generateFileField($name, $attributes = []) {
    $defaultAttributes = [
        'class' => 'form-control',
        'id' => $name,
        'name' => $name,
        'type' => 'file'
    ];
    
    $attributes = array_merge($defaultAttributes, $attributes);
    
    return sprintf(
        '<input %s>',
        generateAttributes($attributes)
    );
}

// Fonction pour générer un champ de date
function generateDateField($name, $value = '', $attributes = []) {
    $defaultAttributes = [
        'class' => 'form-control',
        'id' => $name,
        'name' => $name,
        'type' => 'date'
    ];
    
    $attributes = array_merge($defaultAttributes, $attributes);
    
    return sprintf(
        '<input %s value="%s">',
        generateAttributes($attributes),
        htmlspecialchars($value)
    );
}

// Fonction pour générer un champ de temps
function generateTimeField($name, $value = '', $attributes = []) {
    $defaultAttributes = [
        'class' => 'form-control',
        'id' => $name,
        'name' => $name,
        'type' => 'time'
    ];
    
    $attributes = array_merge($defaultAttributes, $attributes);
    
    return sprintf(
        '<input %s value="%s">',
        generateAttributes($attributes),
        htmlspecialchars($value)
    );
}

// Fonction pour générer un champ de couleur
function generateColorField($name, $value = '', $attributes = []) {
    $defaultAttributes = [
        'class' => 'form-control form-control-color',
        'id' => $name,
        'name' => $name,
        'type' => 'color'
    ];
    
    $attributes = array_merge($defaultAttributes, $attributes);
    
    return sprintf(
        '<input %s value="%s">',
        generateAttributes($attributes),
        htmlspecialchars($value)
    );
}

// Fonction pour générer un champ de recherche
function generateSearchField($name, $value = '', $attributes = []) {
    $defaultAttributes = [
        'class' => 'form-control',
        'id' => $name,
        'name' => $name,
        'type' => 'search',
        'placeholder' => 'Rechercher...'
    ];
    
    $attributes = array_merge($defaultAttributes, $attributes);
    
    return sprintf(
        '<input %s value="%s">',
        generateAttributes($attributes),
        htmlspecialchars($value)
    );
}

// Fonction pour générer un champ de téléphone
function generatePhoneField($name, $value = '', $attributes = []) {
    $defaultAttributes = [
        'class' => 'form-control',
        'id' => $name,
        'name' => $name,
        'type' => 'tel',
        'pattern' => '[0-9]{10}'
    ];
    
    $attributes = array_merge($defaultAttributes, $attributes);
    
    return sprintf(
        '<input %s value="%s">',
        generateAttributes($attributes),
        htmlspecialchars($value)
    );
}

// Fonction pour générer un champ de mot de passe
function generatePasswordField($name, $value = '', $attributes = []) {
    $defaultAttributes = [
        'class' => 'form-control',
        'id' => $name,
        'name' => $name,
        'type' => 'password',
        'autocomplete' => 'current-password'
    ];
    
    $attributes = array_merge($defaultAttributes, $attributes);
    
    return sprintf(
        '<input %s value="%s">',
        generateAttributes($attributes),
        htmlspecialchars($value)
    );
}

// Fonction pour générer un champ d'email
function generateEmailField($name, $value = '', $attributes = []) {
    $defaultAttributes = [
        'class' => 'form-control',
        'id' => $name,
        'name' => $name,
        'type' => 'email',
        'autocomplete' => 'email'
    ];
    
    $attributes = array_merge($defaultAttributes, $attributes);
    
    return sprintf(
        '<input %s value="%s">',
        generateAttributes($attributes),
        htmlspecialchars($value)
    );
}

// Fonction pour générer un champ d'URL
function generateUrlField($name, $value = '', $attributes = []) {
    $defaultAttributes = [
        'class' => 'form-control',
        'id' => $name,
        'name' => $name,
        'type' => 'url',
        'placeholder' => 'https://'
    ];
    
    $attributes = array_merge($defaultAttributes, $attributes);
    
    return sprintf(
        '<input %s value="%s">',
        generateAttributes($attributes),
        htmlspecialchars($value)
    );
}

// Fonction pour générer un champ de nombre
function generateNumberField($name, $value = '', $attributes = []) {
    $defaultAttributes = [
        'class' => 'form-control',
        'id' => $name,
        'name' => $name,
        'type' => 'number'
    ];
    
    $attributes = array_merge($defaultAttributes, $attributes);
    
    return sprintf(
        '<input %s value="%s">',
        generateAttributes($attributes),
        htmlspecialchars($value)
    );
}

// Fonction pour générer un champ de texte
function generateTextField($name, $value = '', $attributes = []) {
    $defaultAttributes = [
        'class' => 'form-control',
        'id' => $name,
        'name' => $name,
        'type' => 'text'
    ];
    
    $attributes = array_merge($defaultAttributes, $attributes);
    
    return sprintf(
        '<input %s value="%s">',
        generateAttributes($attributes),
        htmlspecialchars($value)
    );
} 