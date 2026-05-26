<?php

if (PHP_SAPI === 'cli') {
    return;
}

if (!function_exists('slsu_ip_in_cidr')) {
    function slsu_ip_in_cidr($ip, $cidr) {
        if (strpos($cidr, '/') === false) {
            return false;
        }

        [$range, $prefixLength] = explode('/', $cidr, 2);
        $ipBinary = @inet_pton($ip);
        $rangeBinary = @inet_pton($range);
        $prefixLength = (int)$prefixLength;

        if ($ipBinary === false || $rangeBinary === false || strlen($ipBinary) !== strlen($rangeBinary)) {
            return false;
        }

        $bytes = intdiv($prefixLength, 8);
        $bits = $prefixLength % 8;

        if ($bytes > 0 && substr($ipBinary, 0, $bytes) !== substr($rangeBinary, 0, $bytes)) {
            return false;
        }

        if ($bits === 0) {
            return true;
        }

        $mask = (0xff << (8 - $bits)) & 0xff;
        return (ord($ipBinary[$bytes]) & $mask) === (ord($rangeBinary[$bytes]) & $mask);
    }
}

if (!function_exists('slsu_network_ip_allowed')) {
    function slsu_network_ip_allowed($ip) {
        $allowedExactIps = [
            '127.0.0.1',
            '::ffff:127.0.0.1',
            '::1',
        ];

        $allowedPrefixes = [
            '10.0.',
            '192.168.',
            '172.16.',
        ];

        $allowedCidrs = [
            '10.0.0.0/16',
            '192.168.0.0/16',
            '172.16.0.0/12',
        ];

        if (in_array($ip, $allowedExactIps, true)) {
            return true;
        }   

        foreach ($allowedPrefixes as $prefix) {
            if (strpos($ip, $prefix) === 0) {
                return true;
            }
        }

        foreach ($allowedCidrs as $cidr) {
            if (slsu_ip_in_cidr($ip, $cidr)) {
                return true;
            }
        }

        return false;
    }
}

$visitorIp = $_SERVER['REMOTE_ADDR'] ?? '';
if (!slsu_network_ip_allowed($visitorIp)) {
    http_response_code(403);
    echo "Access denied. This system is only accessible within the SLSU network. Please connect to the official SLSU Wi-Fi.";
    exit;
}
