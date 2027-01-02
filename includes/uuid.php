
<?php

function generateUuidV7(): string
{
    // Get current time in milliseconds
    $milliseconds = (int) floor(microtime(true) * 1000);

    // Convert timestamp to 12 hexadecimal characters
    $timeHex = str_pad(
        dechex($milliseconds),
        12,
        '0',
        STR_PAD_LEFT
    );

    $timeBytes = hex2bin($timeHex);

    // Generate 16 random bytes
    $bytes = random_bytes(16);

    // Store timestamp in the first 6 bytes
    for ($i = 0; $i < 6; $i++) {
        $bytes[$i] = $timeBytes[$i];
    }

    // Set UUID version to 7
    $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x70);

    // Set UUID variant
    $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80);

    // Convert into standard UUID format
    $hex = bin2hex($bytes);

    return substr($hex, 0, 8) . '-' .
           substr($hex, 8, 4) . '-' .
           substr($hex, 12, 4) . '-' .
           substr($hex, 16, 4) . '-' .
           substr($hex, 20, 12);
}
