<?php

return [
    'required' => 'Le champ :attribute est obligatoire.',
    'numeric' => 'Le champ :attribute doit être un nombre.',
    'digits_between' => 'Le champ :attribute doit contenir entre :min et :max chiffres.',
    'unique' => 'Cette valeur est déjà utilisée.',
    'in' => 'La valeur sélectionnée pour :attribute n’est pas valide.',
    'min' => [
        'numeric' => 'Le champ :attribute doit être au moins égal à :min.',
        'string' => 'Le champ :attribute doit contenir au moins :min caractères.',
    ],
    'max' => [
        'numeric' => 'Le champ :attribute ne peut pas dépasser :max.',
        'string' => 'Le champ :attribute ne peut pas dépasser :max caractères.',
    ],
    'confirmed' => 'La confirmation de :attribute ne correspond pas.',
    'attributes' => [
        'phone' => 'numéro de téléphone',
        'phone_code' => 'pays',
        'password' => 'mot de passe',
        'ref_by' => 'code de parrainage',
        'amount' => 'montant',
    ],
];
