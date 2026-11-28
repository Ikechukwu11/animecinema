<?php

/**
 * Plugin: QrCode
 * Provides QR code and barcode scanning functionality.
 */

/**
 * Launch the QR code scanner.
 * Results delivered via event dispatch.
 */
function native_qr_scan(string $prompt = 'Scan QR Code', bool $continuous = false, array $formats = ['qr'], ?string $id = null) {
    return native_invoke('QrCode.Scan', array_filter([
        'prompt' => $prompt,
        'continuous' => $continuous,
        'formats' => $formats,
        'id' => $id
    ]));
}
