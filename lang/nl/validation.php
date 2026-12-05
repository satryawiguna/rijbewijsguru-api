<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines contain the default error messages used by
    | the validator class. Some of these rules have multiple versions such
    | as the size rules. Feel free to tweak each of these messages here.
    |
    */

    'accepted' => 'Het veld :attribute moet geaccepteerd worden.',
    'accepted_if' => 'Het veld :attribute moet geaccepteerd worden wanneer :other :value is.',
    'active_url' => 'Het veld :attribute moet een geldige URL zijn.',
    'after' => 'Het veld :attribute moet een datum zijn na :date.',
    'after_or_equal' => 'Het veld :attribute moet een datum zijn na of gelijk aan :date.',
    'alpha' => 'Het veld :attribute mag alleen letters bevatten.',
    'alpha_dash' => 'Het veld :attribute mag alleen letters, cijfers, streepjes en underscores bevatten.',
    'alpha_num' => 'Het veld :attribute mag alleen letters en cijfers bevatten.',
    'any_of' => 'Het veld :attribute is ongeldig.',
    'array' => 'Het veld :attribute moet een array zijn.',
    'ascii' => 'Het veld :attribute mag alleen standaard alfanumerieke karakters en symbolen bevatten.',
    'before' => 'Het veld :attribute moet een datum zijn voor :date.',
    'before_or_equal' => 'Het veld :attribute moet een datum zijn voor of gelijk aan :date.',
    'between' => [
        'array' => 'Het veld :attribute moet tussen de :min en :max items bevatten.',
        'file' => 'Het veld :attribute moet tussen de :min en :max kilobytes groot zijn.',
        'numeric' => 'Het veld :attribute moet tussen de :min en :max liggen.',
        'string' => 'Het veld :attribute moet uit minimaal :min en maximaal :max karakters bestaan.',
    ],
    'boolean' => 'Het veld :attribute moet waar (true) of onwaar (false) zijn.',
    'can' => 'Het veld :attribute bevat een ongeautoriseerde waarde.',
    'confirmed' => 'De bevestiging van het veld :attribute komt niet overeen.',
    'contains' => 'Het veld :attribute mist een vereiste waarde.',
    'current_password' => 'Het huidige wachtwoord is onjuist.',
    'date' => 'Het veld :attribute moet een geldige datum zijn.',
    'date_equals' => 'Het veld :attribute moet een datum zijn die gelijk is aan :date.',
    'date_format' => 'Het veld :attribute moet overeenkomen met het formaat :format.',
    'decimal' => 'Het veld :attribute moet :decimal decimalen bevatten.',
    'declined' => 'Het veld :attribute moet afgewezen worden.',
    'declined_if' => 'Het veld :attribute moet afgewezen worden wanneer :other :value is.',
    'different' => 'Het veld :attribute en :other moeten verschillend zijn.',
    'digits' => 'Het veld :attribute moet uit precies :digits cijfers bestaan.',
    'digits_between' => 'Het veld :attribute moet uit minimaal :min en maximaal :max cijfers bestaan.',
    'dimensions' => 'Het veld :attribute heeft ongeldige afmetingen voor de afbeelding.',
    'distinct' => 'Het veld :attribute bevat een dubbele waarde.',
    'doesnt_contain' => 'Het veld :attribute mag de volgende waardes niet bevatten: :values.',
    'doesnt_end_with' => 'Het veld :attribute mag niet eindigen op een van de volgende waardes: :values.',
    'doesnt_start_with' => 'Het veld :attribute mag niet beginnen met een van de volgende waardes: :values.',
    'email' => 'Het veld :attribute moet een geldig e-mailadres zijn.',
    'ends_with' => 'Het veld :attribute moet eindigen op een van de volgende waardes: :values.',
    'enum' => 'De geselecteerde waarde voor :attribute is ongeldig.',
    'exists' => 'De geselecteerde waarde voor :attribute is ongeldig.',
    'extensions' => 'Het veld :attribute moet een van de volgende bestandsextensies hebben: :values.',
    'file' => 'Het veld :attribute moet een bestand zijn.',
    'filled' => 'Het veld :attribute is verplicht en moet een waarde bevatten.',
    'gt' => [
        'array' => 'Het veld :attribute moet meer dan :value items bevatten.',
        'file' => 'Het veld :attribute moet groter zijn dan :value kilobytes.',
        'numeric' => 'Het veld :attribute moet groter zijn dan :value.',
        'string' => 'Het veld :attribute moet uit meer dan :value karakters bestaan.',
    ],
    'gte' => [
        'array' => 'Het veld :attribute moet minimaal :value items bevatten.',
        'file' => 'Het veld :attribute moet groter dan of gelijk aan :value kilobytes zijn.',
        'numeric' => 'Het veld :attribute moet groter dan of gelijk aan :value zijn.',
        'string' => 'Het veld :attribute moet uit minimaal :value karakters bestaan.',
    ],
    'hex_color' => 'Het veld :attribute moet een geldige hexadecimale kleurcode zijn.',
    'image' => 'Het veld :attribute moet een afbeelding zijn.',
    'in' => 'De geselecteerde waarde voor :attribute is ongeldig.',
    'in_array' => 'Het veld :attribute moet voorkomen in :other.',
    'in_array_keys' => 'Het veld :attribute moet minstens één van de volgende sleutels bevatten: :values.',
    'integer' => 'Het veld :attribute moet een geheel getal zijn.',
    'ip' => 'Het veld :attribute moet een geldig IP-adres zijn.',
    'ipv4' => 'Het veld :attribute moet een geldig IPv4-adres zijn.',
    'ipv6' => 'Het veld :attribute moet een geldig IPv6-adres zijn.',
    'json' => 'Het veld :attribute moet een geldige JSON-string zijn.',
    'list' => 'Het veld :attribute moet een lijst zijn.',
    'lowercase' => 'Het veld :attribute mag alleen kleine letters bevatten.',
    'lt' => [
        'array' => 'Het veld :attribute moet minder dan :value items bevatten.',
        'file' => 'Het veld :attribute moet kleiner zijn dan :value kilobytes.',
        'numeric' => 'Het veld :attribute moet kleiner zijn dan :value.',
        'string' => 'Het veld :attribute moet uit minder dan :value karakters bestaan.',
    ],
    'lte' => [
        'array' => 'Het veld :attribute mag maximaal :value items bevatten.',
        'file' => 'Het veld :attribute moet kleiner dan of gelijk aan :value kilobytes zijn.',
        'numeric' => 'Het veld :attribute moet kleiner dan of gelijk aan :value zijn.',
        'string' => 'Het veld :attribute mag uit maximaal :value karakters bestaan.',
    ],
    'mac_address' => 'Het veld :attribute moet een geldig MAC-adres zijn.',
    'max' => [
        'array' => 'Het veld :attribute mag niet meer dan :max items bevatten.',
        'file' => 'Het veld :attribute mag niet groter zijn dan :max kilobytes.',
        'numeric' => 'Het veld :attribute mag niet groter zijn dan :max.',
        'string' => 'Het veld :attribute mag niet uit meer dan :max karakters bestaan.',
    ],
    'max_digits' => 'Het veld :attribute mag niet uit meer dan :max cijfers bestaan.',
    'mimes' => 'Het veld :attribute moet een bestand zijn van het type: :values.',
    'mimetypes' => 'Het veld :attribute moet een bestand zijn van het type: :values.',
    'min' => [
        'array' => 'Het veld :attribute moet minimaal :min items bevatten.',
        'file' => 'Het veld :attribute moet minimaal :min kilobytes groot zijn.',
        'numeric' => 'Het veld :attribute moet minimaal :min zijn.',
        'string' => 'Het veld :attribute moet uit minimaal :min karakters bestaan.',
    ],
    'min_digits' => 'Het veld :attribute moet uit minimaal :min cijfers bestaan.',
    'missing' => 'Het veld :attribute mag niet aanwezig zijn.',
    'missing_if' => 'Het veld :attribute mag niet aanwezig zijn wanneer :other :value is.',
    'missing_unless' => 'Het veld :attribute mag niet aanwezig zijn, tenzij :other :value is.',
    'missing_with' => 'Het veld :attribute mag niet aanwezig zijn wanneer :values is ingevuld.',
    'missing_with_all' => 'Het veld :attribute mag niet aanwezig zijn wanneer :values allemaal zijn ingevuld.',
    'multiple_of' => 'Het veld :attribute moet een veelvoud zijn van :value.',
    'not_in' => 'De geselecteerde waarde voor :attribute is ongeldig.',
    'not_regex' => 'Het formaat van het veld :attribute is ongeldig.',
    'numeric' => 'Het veld :attribute moet een getal zijn.',
    'password' => [
        'letters' => 'Het veld :attribute moet minimaal één letter bevatten.',
        'mixed' => 'Het veld :attribute moet minimaal één hoofdletter en één kleine letter bevatten.',
        'numbers' => 'Het veld :attribute moet minimaal één cijfer bevatten.',
        'symbols' => 'Het veld :attribute moet minimaal één speciaal teken (symbool) bevatten.',
        'uncompromised' => 'Het ingevulde :attribute is voorgekomen in een datalek. Kies een ander :attribute.',
    ],
    'present' => 'Het veld :attribute moet aanwezig zijn.',
    'present_if' => 'Het veld :attribute moet aanwezig zijn wanneer :other :value is.',
    'present_unless' => 'Het veld :attribute moet aanwezig zijn tenzij :other :value is.',
    'present_with' => 'Het veld :attribute moet aanwezig zijn wanneer :values is ingevuld.',
    'present_with_all' => 'Het veld :attribute moet aanwezig zijn wanneer :values allemaal zijn ingevuld.',
    'prohibited' => 'Het veld :attribute is niet toegestaan.',
    'prohibited_if' => 'Het veld :attribute is niet toegestaan wanneer :other :value is.',
    'prohibited_if_accepted' => 'Het veld :attribute is niet toegestaan wanneer :other is geaccepteerd.',
    'prohibited_if_declined' => 'Het veld :attribute is niet toegestaan wanneer :other is afgewezen.',
    'prohibited_unless' => 'Het veld :attribute is niet toegestaan tenzij :other voorkomt in :values.',
    'prohibits' => 'Het veld :attribute voorkomt dat :other aanwezig is.',
    'regex' => 'Het formaat van het veld :attribute is ongeldig.',
    'required' => 'Het veld :attribute is verplicht.',
    'required_array_keys' => 'Het veld :attribute moet waardes bevatten voor: :values.',
    'required_if' => 'Het veld :attribute is verplicht wanneer :other :value is.',
    'required_if_accepted' => 'Het veld :attribute is verplicht wanneer :other is geaccepteerd.',
    'required_if_declined' => 'Het veld :attribute is verplicht wanneer :other is afgewezen.',
    'required_unless' => 'Het veld :attribute is verplicht tenzij :other voorkomt in :values.',
    'required_with' => 'Het veld :attribute is verplicht wanneer :values is ingevuld.',
    'required_with_all' => 'Het veld :attribute is verplicht wanneer :values allemaal zijn ingevuld.',
    'required_without' => 'Het veld :attribute is verplicht wanneer :values niet is ingevuld.',
    'required_without_all' => 'Het veld :attribute is verplicht wanneer geen van :values zijn ingevuld.',
    'same' => 'Het veld :attribute en :other moeten met elkaar overeenkomen.',
    'size' => [
        'array' => 'Het veld :attribute moet precies :size items bevatten.',
        'file' => 'Het veld :attribute moet precies :size kilobytes groot zijn.',
        'numeric' => 'Het veld :attribute moet precies :size zijn.',
        'string' => 'Het veld :attribute moet uit precies :size karakters bestaan.',
    ],
    'starts_with' => 'Het veld :attribute moet beginnen met een van de volgende waardes: :values.',
    'string' => 'Het veld :attribute moet tekst (een string) zijn.',
    'timezone' => 'Het veld :attribute moet een geldige tijdzone zijn.',
    'unique' => 'Dit :attribute is al in gebruik.',
    'uploaded' => 'Het uploaden van :attribute is mislukt.',
    'uppercase' => 'Het veld :attribute mag alleen hoofdletters bevatten.',
    'url' => 'Het veld :attribute moet een geldige URL zijn.',
    'ulid' => 'Het veld :attribute moet een geldige ULID zijn.',
    'uuid' => 'Het veld :attribute moet een geldige UUID zijn.',

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | Here you may specify custom validation messages for attributes using the
    | convention "attribute.rule" to name the lines. This makes it quick to
    | specify a specific custom language line for a given attribute rule.
    |
    */

    'custom' => [
        'attribute-name' => [
            'rule-name' => 'custom-message',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Attributes
    |--------------------------------------------------------------------------
    |
    | The following language lines are used to swap our attribute placeholder
    | with something more reader friendly such as "E-Mail Address" instead
    | of "email". This simply helps us make our message more expressive.
    |
    */

    'attributes' => [],

];