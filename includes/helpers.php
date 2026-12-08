
<?php
/**
 * Fungsi Helper Umum SIPOSITIVE
 */

function e(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function formatKodeId(int $id): string
{
    return str_pad((string) $id, 3, '0', STR_PAD_LEFT);
}

function formatHariTanggalIndo(string $dateStr, bool $includeDayName = true, bool $includeYear = false): string
{
    $ts = strtotime($dateStr);

    if ($ts === false) {
        return e($dateStr);
    }

    $hariList = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    $bulanList = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    $hari  = $hariList[(int) date('w', $ts)];
    $tgl   = (int) date('j', $ts);
    $bulan = $bulanList[(int) date('n', $ts)] ?? date('M', $ts);
    $tahun = date('Y', $ts);

    $result = $tgl . ' ' . $bulan . ($includeYear ? ' ' . $tahun : '');

    if ($includeDayName) {
        $result = $hari . ', ' . $result;
    }

    return $result;
}

function formatJam(string $timeStr): string
{
    $ts = strtotime($timeStr);

    if ($ts === false) {
        return e($timeStr);
    }

    return date('H.i', $ts);
}

/**
 * Format nomor HP tanpa menghilangkan angka 0 di depan.
 */
function formatNoHp($noHp): string
{
    $str = preg_replace('/\D+/', '', (string) $noHp);

    if ($str === '' || $str === '0') {
        return '-';
    }

    if ($str[0] !== '0') {
        $str = '0' . $str;
    }

    return $str;
}

/**
 * Validasi nomor HP.
 * Nomor HP disimpan sebagai string, bukan INT.
 * Maksimal 15 digit.
 */
function parseAndValidateNoHp(string $raw): array
{
    $digits = preg_replace('/\D+/', '', $raw);

    if ($digits === '') {
        return [
            'valid' => false,
            'value' => '',
            'error' => 'Nomor HP/WhatsApp wajib diisi dengan angka.'
        ];
    }

    if (strlen($digits) < 10 || strlen($digits) > 15) {
        return [
            'valid' => false,
            'value' => $digits,
            'error' => 'Nomor HP harus terdiri dari 10 sampai 15 digit.'
        ];
    }

    if ($digits[0] !== '0') {
        return [
            'valid' => false,
            'value' => $digits,
            'error' => 'Nomor HP harus diawali angka 0.'
        ];
    }

    return [
        'valid' => true,
        'value' => $digits,
        'error' => ''
    ];
}

function redirectWithFlash(Auth $auth, string $url, string $type, string $message): void
{
    $auth->setFlash(message: $message, type: $type);
    header('Location: ' . $url);
    exit;
}

function isMenuActive(string $currentFile, array $matchFiles): bool
{
    return in_array($currentFile, $matchFiles, true);
}
