<?php

return [

    'filter' => [
        'low_stock' => 'Niedrigerbestand',
        'empty' => 'Leere Materialien',
        'status' => 'Status Wählen',
        'reset' => 'Filter zurücksetzen',
    ],

    'status' => [
        'notified' => 'Bedarf gemeldet',
        'ordered' => 'Bestellt',
        'blocked' => 'Blockiert',
        'delivered' => 'Geliefert',
    ],

    'show' => [
        'recent_supplier' => 'Bisheriger Lieferant',
        'all_from_supplier' => 'Alle Materialien von diesem Lieferanten',
        'no_supplier' => 'Kein Lieferant hinterlegt',
        'current_stock' => 'Aktueller Bestand',
        'add' => 'Hinzufügen',
        'save' => 'Speichern',
        'threshold' => 'Mindestbestand',
        'low_stock_warning' => 'Niedriger Bestand',
        'quantity_updated' => 'Menge aktualisiert',
        'quantity_error' => 'Fehler beim Speichern',
        'audit_adjust' => 'Bestandsanpassen',
        'audit_hint' => 'Aktuelle Menge dieses Materials aktualisieren.',
        'audit_note' => 'Hinweis: Diese Aktion wird protokolliert und kann nicht rückgängig gemacht werden.',
        'audit_actual' => 'Aktuelle Menge',
        'audit_save' => 'Bestand anpassen',
        'change_status' => 'Status ändern',
    ],

    'supplier_list' => [
        'title' => 'Materialien — Lieferant: :name',
        'empty' => 'Kein Material in diesem Lager ist diesem Lieferanten zugeordnet.',
        'col' => [
            'attached_at' => 'Zugewiesen am',
        ],
    ],

    'qr_export' => [
        'title' => 'Material-QR-Etiketten',
        'sidebar_link' => 'QR-Code Verwalten',
        'open_selector' => 'Weitere QR-Etiketten drucken',
        'description' => 'Materialien suchen, über mehrere Seiten auswählen und kompakte QR-Etiketten für den Druck vorbereiten.',
        'search_label' => 'Name, Beschreibung, Artikelnummer oder QR-Code',
        'search_placeholder' => 'Suchtext oder QR-Scan-Adresse',
        'type' => 'Typ',
        'lager' => 'Lagername',
        'shelf' => 'Fach / Tablar',
        'apply_filters' => 'Filter anwenden',
        'reset_filters' => 'Filter zurücksetzen',
        'selected_count' => 'Ausgewählt: :count',
        'select_page' => 'Alle auf dieser Seite auswählen',
        'deselect_page' => 'Auswahl dieser Seite aufheben',
        'clear_selection' => 'Auswahl aufheben',
        'print_selected' => 'Auswahl drucken',
        'no_materials' => 'Keine Materialien zu den Filtern gefunden.',
        'select_material' => ':name auswählen',
        'article_number' => 'Artikelnummer',
        'missing_code' => 'Artikelnummer fehlt',
        'print_title' => 'QR-Etiketten drucken',
        'print_help' => 'A4-Drucklayout mit etwa 50 Etiketten pro Seite. Für einen zuverlässigen Scan kann die tatsächliche Seitendichte abweichen.',
        'print_now' => 'Drucken',
        'back_to_selection' => 'Zur Materialauswahl',
        'print_page' => 'QR-Etikettenseite',
        'qr_alt' => 'QR-Code für :name',
    ],

];
