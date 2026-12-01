<?php

return [

    'filter' => [
        'low_stock' => 'Low stock',
        'empty' => 'Empty materials',
        'status' => 'Status',
        'reset' => 'Reset filters',
    ],

    'status' => [
        'notified' => 'Reported',
        'ordered' => 'Ordered',
        'blocked' => 'Blocked',
        'delivered' => 'Delivered',
    ],

    'show' => [
        'recent_supplier' => 'Most recent supplier',
        'all_from_supplier' => 'All materials from this supplier',
        'no_supplier' => 'No supplier attached',
        'current_stock' => 'Current stock',
        'add' => 'Add',
        'save' => 'Save',
        'threshold' => 'Threshold',
        'low_stock_warning' => 'Low stock',
        'quantity_updated' => 'Quantity updated',
        'quantity_error' => 'Error while saving',
        'audit_adjust' => 'Adjust stock',
        'audit_hint' => 'Update the current quantity of this material.',
        'audit_note' => 'Note: This action will be logged and cannot be undone.',
        'audit_actual' => 'Current Quantity',
        'audit_save' => 'Adjust Stock',
        'change_status' => 'Change Status',
    ],

    'supplier_list' => [
        'title' => 'Materials — supplier: :name',
        'empty' => 'No material in this warehouse is attached to this supplier.',
        'col' => [
            'attached_at' => 'Attached on',
        ],
    ],

    'qr_export' => [
        'title' => 'Material QR Labels',
        'sidebar_link' => 'Print QR labels',
        'open_selector' => 'Print more QR labels',
        'description' => 'Search materials, select across pages, and prepare compact QR labels for printing.',
        'search_label' => 'Name, description, article number, or QR code',
        'search_placeholder' => 'Search text or QR scan URL',
        'type' => 'Type',
        'lager' => 'Warehouse name',
        'shelf' => 'Shelf / tray',
        'apply_filters' => 'Apply filters',
        'reset_filters' => 'Reset filters',
        'selected_count' => 'Selected: :count',
        'select_page' => 'Select all on this page',
        'deselect_page' => 'Deselect this page',
        'clear_selection' => 'Clear selection',
        'print_selected' => 'Print selection',
        'no_materials' => 'No materials match these filters.',
        'select_material' => 'Select :name',
        'article_number' => 'Article number',
        'missing_code' => 'Article number missing',
        'print_title' => 'Print QR Labels',
        'print_help' => 'A4 print layout targeting about 50 labels per page. Actual page density may vary to keep codes scannable.',
        'print_now' => 'Print',
        'back_to_selection' => 'Back to material selection',
        'print_page' => 'QR label sheet',
        'qr_alt' => 'QR code for :name',
    ],

];
