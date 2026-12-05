<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Email Language Lines
    |--------------------------------------------------------------------------
    |
    | De volgende taalregels worden gebruikt in e-mailsjablonen.
    |
    */

    // Email Onderwerpen
    'subjects' => [
        'pin_code' => 'Je pincode',
        'two_factor' => 'Je tweestapsverificatiecode - Rijbewijs Guru',
        'invite_student' => 'Je bent uitgenodigd om te starten met Rijbewijs Guru! 🚗',
        'welcome' => 'Welkom bij Rijbewijs Guru - Je account is klaar! 🚗',
        'password_changed' => 'Je wachtwoord is gewijzigd - Rijbewijs Guru',
        'forgot_password_verification' => 'Verifieer je e-mailadres voor een nieuwe pincode - Rijbewijs Guru',
        'exam_reminder' => 'Je CBR-theorie-examen komt eraan! 📚 Nog :days dagen',
        'slot_released' => 'Je toegang tot Rijbewijs Guru is beëindigd',
        'invitation_reminder' => 'Herinnering: Je uitnodiging voor Rijbewijs Guru verloopt binnenkort! 🚗',
        'partner_invitation_reminder' => 'Leerling herinnerd aan openstaande uitnodiging',
        'custom_subscription_submitted' => 'Aanvraag maatwerkabonnement ontvangen',
        'custom_subscription_received' => 'Nieuwe aanvraag maatwerkabonnement - :code',
        'custom_subscription_approved' => 'Je maatwerkabonnement is goedgekeurd',
        'custom_subscription_rejected' => 'Je aanvraag voor een maatwerkabonnement is afgewezen',
        'badge_earned' => '🎉 Gefeliciteerd! Je hebt een nieuwe badge verdiend!',
    ],

    // PIN E-mail
    'pin' => [
        'title' => 'Je pincode 🔢',
        'greeting' => 'Hallo,',
        'intro' => 'Hier is je persoonlijke pincode voor toegang tot je account bij Rijbewijs Guru.',
        'your_pin' => 'Je pincode',
        'use_code' => 'Gebruik deze code om in te loggen op je dashboard en toegang te krijgen tot al je examens en het oefenmateriaal.',
        'security_title' => '🔒 Beveiligingstips:',
        'security_tips' => [
            'Deel je pincode nooit met anderen',
            'Bewaar deze code op een veilige plek',
            'Als je denkt dat iemand anders je pincode weet, neem dan contact op met onze support',
        ],
    ],

    // Twee-Factor Authenticatie E-mail
    'two_factor' => [
        'title' => 'Tweestapsverificatie 🔐',
        'intro' => 'We hebben een inlogpoging ontvangen voor je account <strong>:email</strong>. Om je login te voltooien, gebruik je de verificatiecode hieronder:',
        'your_code' => 'Je verificatiecode',
        'valid_for' => 'Deze code is :minutes minuten geldig',
        'security_title' => '⚠️ Belangrijke beveiligingsinformatie:',
        'security_info' => [
            'Deze code verloopt over <strong>:minutes minuten</strong>',
            'Deel deze code nooit met anderen',
            'Heb je niet zelf geprobeerd in te loggen? Wijzig dan direct je wachtwoord om je account te beveiligen',
        ],
        'questions' => 'Als je vragen of zorgen hebt, neem dan contact op met ons supportteam via',
    ],

    // Wachtwoord Vergeten Verificatie E-mail
    'forgot_password' => [
        'title' => 'Pincode herstellen 🔐',
        'intro' => 'Je hebt een verzoek ingediend om je pincode opnieuw in te stellen. Om een nieuwe pincode te genereren, moeten we eerst je e-mailadres verifiëren.',
        'instruction' => 'Klik op de onderstaande knop om je e-mailadres te verifiëren en automatisch een nieuwe pincode te ontvangen.',
        'button' => 'Verifieer & genereer nieuwe pincode',
        'important_title' => '⚠️ Belangrijk:',
        'important_points' => [
            'Deze verificatielink is <strong>60 minuten</strong> geldig',
            'Na verificatie ontvang je automatisch een nieuwe pincode per e-mail',
            'Als je niet zelf om een nieuwe pincode hebt gevraagd, kun je deze e-mail negeren',
            'Deel deze link nooit met anderen',
        ],
        'button_problem' => 'Als de bovenstaande knop niet werkt, kopieer en plak dan deze link in je browser:',
        'support' => 'Vragen? Neem contact op met ons supportteam via',
    ],

    // Uitnodiging Herinnering E-mail (aan leerling)
    'invitation_reminder' => [
        'title' => 'Vergeet je uitnodiging niet! 🚗💨',
        'greeting' => 'Hallo <strong>:name</strong>,',
        'intro' => 'Je hebt 7 dagen geleden een uitnodiging ontvangen van <strong>:partner</strong> om te starten met Rijbewijs Guru. Je uitnodiging is nog geldig — accepteer hem vandaag nog!',
        'cta_title' => 'Nog niet gestart?',
        'cta_text' => 'Via Rijbewijs Guru kun je oefenen voor je CBR-theorie-examen en je voortgang automatisch delen met je rijschool.',
        'button' => 'Accepteer uitnodiging',
        'expires_note' => '⏳ Let op: deze uitnodiging is beperkt geldig. Accepteer hem dus snel!',
        'questions' => 'Heb je vragen? Neem contact op met <strong>:partner</strong> of mail naar',
    ],

    // Uitnodiging Herinnering E-mail (aan partner)
    'partner_invitation_reminder' => [
        'title' => 'Leerling herinnerd aan uitnodiging 📋',
        'greeting' => 'Hallo <strong>:partner</strong>,',
        'intro' => 'We hebben zojuist een herinnering gestuurd aan <strong>:student</strong> over de openstaande uitnodiging voor Rijbewijs Guru.',
        'details_title' => 'Details',
        'student_label' => 'Leerling',
        'invited_on_label' => 'Uitgenodigd op',
        'expires_on_label' => 'Verloopt op',
        'status_label' => 'Status',
        'status_value' => 'Wachtend op acceptatie',
        'action_title' => 'Wat nu?',
        'action_text' => 'Als de leerling de uitnodiging nog steeds niet accepteert, kun je deze opnieuw versturen via je dashboard om de vervaldatum te verlengen.',
        'button' => 'Bekijk je leerlingen',
        'questions' => 'Heb je vragen? Neem contact op via',
    ],

    // Leerling Uitnodigen E-mail
    'invite' => [
        'title' => 'Je bent uitgenodigd! 🚗💨',
        'greeting' => 'Hallo <strong>:name</strong>,',
        'intro' => 'Goed nieuws! <strong>:partner</strong> heeft je uitgenodigd om te starten met Rijbewijs Guru. Je kunt nu oefenen voor je CBR-theorie-examen en je voortgang delen met je rijschool.',
        'ready_title' => 'Klaar om te beginnen?',
        'ready_text' => 'Accepteer de uitnodiging en start direct met oefenen. Je rijschool kan zo je voortgang volgen en je persoonlijk begeleiden.',
        'button' => 'Accepteer uitnodiging',
        'benefits_title' => 'Wat krijg je met Rijbewijs Guru?',
        'benefits' => [
            'Oefen met realistische CBR-theorie-examenvragen',
            'Ontvang persoonlijke feedback van onze AI-coach',
            'Volg je voortgang en ontdek je verbeterpunten',
            'Deel je resultaten automatisch met :partner',
            'Krijg gerichte begeleiding tijdens je rijlessen',
        ],
        'tip' => '💡 Tip: Door regelmatig te oefenen en je resultaten te delen, kan :partner je nog beter helpen om in één keer te slagen!',
        'questions' => 'Heb je vragen? Neem contact op met <strong>:partner</strong> of mail naar',
    ],

    // Welkom E-mail
    'welcome' => [
        'title' => 'Welkom bij Rijbewijs Guru 🚗💨',
        'greeting' => 'Hallo <strong>:name</strong>,',
        'intro' => 'Je bestelling <strong>:plan</strong> is gelukt! Je kunt nu inloggen om te oefenen voor je CBR-theorie-examen.',
        'your_code' => 'Jouw inlogcode',
        'access_info' => 'Met deze persoonlijke inlogcode heb je tot <strong>:date</strong> toegang tot je dashboard waar je examens kunt oefenen en door onze unieke AI gecoacht wordt.',
        'button' => 'Ga naar je dashboard',
        'what_now_title' => 'Wat kun je nu doen?',
        'what_now' => [
            'Start direct met oefenen voor je CBR-theorie-examen',
            'Krijg persoonlijke feedback van onze AI-coach',
            'Volg je voortgang en ontdek je verbeterpunten',
            'Oefen met realistische examenvragen',
        ],
        'tip' => '💡 Tip: Start met de basisexamens om je kennis te testen, en werk daarna door naar de moeilijkere examens. Onze AI-coach helpt je bij elke stap!',
        'questions' => 'Heb je vragen? Neem contact op via',
        'or_visit' => 'of bezoek onze',
        'faq_page' => 'FAQ-pagina',
    ],

    // Wachtwoord Gewijzigd E-mail
    'password_changed' => [
        'title' => 'Wachtwoord gewijzigd ✓',
        'intro' => 'Dit is een bevestiging dat het wachtwoord voor je account <strong>:email</strong> bij Rijbewijs Guru succesvol is gewijzigd.',
        'success_title' => '✓ Je wachtwoord is succesvol bijgewerkt',
        'changed_on' => 'Gewijzigd op: <strong>:date (CET)</strong>',
        'what_this_means_title' => 'ℹ️ Wat betekent dit?',
        'what_this_means' => [
            'Als <strong>jij</strong> deze wijziging hebt gedaan, hoef je verder niets te doen',
            'Je kunt nu inloggen met je nieuwe wachtwoord',
            'Je account is veilig en up-to-date',
        ],
        'not_you_title' => '⚠️ Heb je dit niet zelf gedaan?',
        'not_you_text' => 'Als je deze wachtwoordwijziging <strong>niet</strong> hebt aangevraagd, neem dan <strong>direct</strong> contact op met ons supportteam of stel je wachtwoord opnieuw in om je account te beveiligen.',
        'questions' => 'Vragen of zorgen? Neem contact op via',
        'or_visit' => 'of bezoek onze',
        'faq_page' => 'FAQ-pagina',
    ],

    // Examen Herinnering E-mail
    'exam_reminder' => [
        'title' => 'Je examen komt eraan! 📚',
        'intro' => 'Over <strong style="color:#21AFE3;">:days dagen</strong> is het zover! Op <strong>:date</strong> ga je je CBR-theorie-examen doen. Hier is een overzicht van je huidige voortgang en prestaties.',
        'success_rate_title' => 'Jouw slagingskans',
        'based_on' => 'Gebaseerd op :total oefenexamens',
        'exams_passed' => 'Examens gehaald',
        'total_exams' => 'Totaal oefenexamens',
        'weak_categories_title' => '⚠️ Aandachtspunten',
        'focus_on' => 'Focus op deze categorieën:',
        'performance_title' => '📊 Jouw prestaties per categorie',
        'correct' => 'correct',
        'tips_title' => '💡 Tips voor de laatste dagen:',
        'tips' => [
            'Oefen dagelijks, maar overdrijf niet - je hersenen hebben ook rust nodig',
            'Focus extra op je zwakkere categorieën',
            'Maak minimaal één volledig oefenexamen onder examenomstandigheden',
            'Zorg voor voldoende slaap de nacht voor je examen',
            'Blijf rustig en zelfverzekerd - je bent goed voorbereid!',
        ],
        'button' => 'Ga verder met oefenen',
        'support' => 'Vragen? Neem contact op met ons supportteam via',
    ],

    // Leerlingplek Vrijgegeven E-mail
    'slot_released' => [
        'title' => 'Je toegang is beëindigd',
        'greeting' => 'Hallo <strong>:name</strong>,',
        'intro' => 'We willen je laten weten dat <strong>:partner</strong> je toegang tot Rijbewijs Guru heeft beëindigd per <strong>:date</strong>.',
        'no_access' => 'Je kunt niet langer oefenexamens maken via de leerlingplek van :partner. Als je denkt dat dit een vergissing is, neem dan contact op met je rijschool.',
        'keep_practicing_title' => 'Wil je toch blijven oefenen?',
        'keep_practicing_intro' => 'Je kunt altijd zelf een abonnement afsluiten om toegang te houden tot alle functies van Rijbewijs Guru:',
        'features' => [
            'Onbeperkt oefenen met examenvragen',
            'Persoonlijke feedback van onze AI-coach',
            'Voortgangsrapportages en statistieken',
            'Toegang tot alle categorieën en examens',
        ],
        'button' => 'Bekijk onze abonnementen',
        'tip' => '💡 Tip: Met een eigen abonnement blijf je altijd toegang houden tot je voortgang en kun je in je eigen tempo doorgaan met oefenen!',
        'questions' => 'Heb je vragen? Neem contact op met <strong>:partner</strong> of mail naar',
    ],

    // Algemene E-mail Elementen
    'common' => [
        'support_email' => 'info@rijbewijsguru.nl',
        'from_name' => 'Rijbewijs Guru',
        'footer_text' => 'Je ontvangt deze e-mail omdat je een account hebt bij Rijbewijs Guru.',
        'unsubscribe' => 'Afmelden voor deze e-mails',
    ],

    // Maatwerkabonnement Aanvraag Ingediend E-mail
    'custom_subscription_submitted' => [
        'title' => 'Aanvraag maatwerkabonnement ontvangen ✅',
        'intro' => 'Bedankt voor je aanvraag voor een B2B-maatwerkabonnement bij Rijbewijs Guru!',
        'request_reference' => 'Aanvraagreferentie',
        'details' => 'We hebben je aanvraag voor <strong>:slots leerlingplekken</strong> voor <strong>:partner</strong> ontvangen.',
        'review' => 'Ons team zal je aanvraag zo snel mogelijk beoordelen en neemt via e-mail contact met je op.',
        'button' => 'Neem contact op',
        'what_next_title' => 'Wat gebeurt er nu?',
        'what_next' => [
            'Ons team beoordeelt je aanvraag',
            'Je ontvangt een bevestiging met de prijs en verdere details',
            'Na goedkeuring kun je direct aan de slag',
        ],
        'tip' => '💡 Tip: Bewaar je aanvraagreferentie (:code) voor eventuele vragen.',
    ],

    // Maatwerkabonnement Aanvraag Ontvangen E-mail (Admin)
    'custom_subscription_received' => [
        'title' => 'Nieuwe aanvraag maatwerkabonnement 📋',
        'intro' => 'Er is een nieuwe aanvraag voor een B2B-maatwerkabonnement binnengekomen.',
        'request_code' => 'Aanvraagcode',
        'partner_name' => 'Naam partner',
        'kvk' => 'KVK-nummer',
        'email' => 'E-mailadres',
        'requested_slots' => 'Aangevraagde leerlingplekken',
        'notes' => 'Opmerkingen',
        'button' => 'Bekijk aanvraag in adminomgeving',
        'footer' => 'Log in op de adminomgeving om deze aanvraag te beoordelen en goed te keuren.',
    ],

    // Maatwerkabonnement Goedgekeurd E-mail
    'custom_subscription_approved' => [
        'title' => 'Je maatwerkabonnement is goedgekeurd! 🎉',
        'intro' => 'Goed nieuws! Je aanvraag voor een B2B-maatwerkabonnement is goedgekeurd.',
        'request_code' => 'Aanvraagcode',
        'partner_name' => 'Naam partner',
        'approved_slots' => 'Goedgekeurde leerlingplekken',
        'price' => 'Prijs',
        'details' => 'Je kunt nu naar de facturatiepagina gaan om je betaling te voltooien en direct te starten met je maatwerkabonnement.',
        'button' => 'Ga naar facturatiepagina',
        'next_steps_title' => 'Volgende stappen',
        'next_steps' => [
            'Klik op de knop hierboven om naar de facturatiepagina te gaan',
            'Voltooi de betaling om je abonnement te activeren',
            'Start direct met het beheren en uitnodigen van je leerlingen',
        ],
        'note' => '💡 Let op: Je abonnement wordt pas actief zodra de betaling is afgerond.',
    ],

    // Maatwerkabonnement Afgewezen E-mail
    'custom_subscription_rejected' => [
        'title' => 'Je aanvraag voor een maatwerkabonnement is afgewezen',
        'intro' => 'Helaas kunnen we je aanvraag voor een B2B-maatwerkabonnement op dit moment niet goedkeuren.',
        'request_code' => 'Aanvraagcode',
        'partner_name' => 'Naam partner',
        'rejection_reason' => 'Reden voor afwijzing',
        'details' => 'Als je vragen hebt over dit besluit of de situatie graag wilt bespreken, neem dan gerust contact met ons op.',
        'button' => 'Neem contact op',
        'contact_info_title' => 'Contactinformatie',
        'contact_info' => [
            'Voor vragen of opmerkingen kun je altijd contact met ons opnemen',
            'E-mail: support@rijbewijsguru.nl',
            'We staan klaar om je te helpen',
        ],
        'note' => '💡 Je kunt altijd een nieuwe aanvraag indienen als de situatie verandert.',
    ],

    'badge_earned' => [
        'title' => 'Gefeliciteerd! Je hebt een nieuwe badge verdiend!',
        'greeting' => 'Goed gedaan, :name!',
        'badge_name_label' => 'Badge Verdiend',
        'keep_going' => 'Ga zo door en maak meer examens om nog meer badges te verdienen!',
        'view_badges' => 'Bekijk je badges',
        'tip_title' => 'Tip:',
        'tip_text' => 'Probeer examens in verschillende categorieën te maken om meer badges te verdienen en je voortgang te volgen!',
        'support' => 'Vragen? Neem contact op via',
    ],

];