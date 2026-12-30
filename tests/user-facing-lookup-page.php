<?php

function add_shortcode($tag, $callback) {}

function get_option($name)
{
    global $options;
    return $options[$name];
}

function esc_html_e($value)
{
    echo htmlspecialchars($value);
}

class LookupTestDatabase
{
    public $prefix = 'wp_';
    public $result;

    public function prepare($query, $args)
    {
        return $query;
    }

    public function get_row($query)
    {
        return $this->result;
    }
}

require __DIR__ . '/../includes/user-facing-lookup-page.php';

$wpdb = new LookupTestDatabase();
$year = (int) date('Y');
$options = [
    'oadueslookup_dues_url' => 'https://example.test/pay',
    'oadueslookup_dues_register' => '1',
    'oadueslookup_dues_register_msg' => 'Log in before paying.',
    'oadueslookup_last_update' => '2026-01-01',
    'oadueslookup_max_dues_year' => (string) ($year + 1),
    'oadueslookup_help_email' => 'help@example.test',
];
$_POST['memberid'] = '12345';

$cases = [
    // Dues year, registered, overridden, verification status, expected link, expected warning.
    [$year - 1, 0, 0, 'Member ID Verified', false, 'registration is not current'],
    [$year, 0, 0, 'Member ID Verified', false, 'registration is not current'],
    [$year - 1, 0, 0, 'Member ID Not Found', false, 'could not verify'],
    [$year, 0, 0, '', false, 'could not verify'],
    [$year - 1, 1, 0, 'Never Run', false, 'could not verify'],
    [$year, 1, 0, 'Member ID Not Found', false, 'could not verify'],
    [$year - 1, 1, 0, 'Member ID Verified', 'Click here to pay your dues online.', false],
    [$year, 1, 0, 'Member ID Verified', "Click here to pay next year's dues online.", false],
    [$year + 1, 1, 0, 'Member ID Verified', false, false],
    [$year - 1, 1, 1, 'Member ID Verified', 'Click here to pay your dues online.', false],
    [$year, 1, 1, 'Member ID Verified', "Click here to pay next year's dues online.", false],
    [$year - 1, 0, 1, 'Member ID Verified', false, 'registration is not current'],
];

foreach ($cases as $index => [$duesYear, $registered, $overridden, $status, $link, $warning]) {
    $wpdb->result = (object) [
        'max_dues_year' => (string) $duesYear,
        'dues_paid_date' => '2026-01-01',
        'level' => 'Ordeal',
        'scouting_reg' => $registered,
        'scouting_reg_overridden' => $overridden,
        'scouting_verify_date' => '2026-01-01',
        'scouting_verify_status' => $status,
    ];
    $html = oadueslookup_user_page([]);
    if (!preg_match('/<tr><th>Dues Paid Thru<\/th>.*?<\/tr>/s', $html, $match)) {
        throw new RuntimeException("Case $index: dues row missing");
    }
    $row = $match[0];
    if (($link === false && str_contains($row, 'https://example.test/pay'))
        || ($link !== false && (!str_contains($row, 'https://example.test/pay') || !str_contains($row, $link)))) {
        throw new RuntimeException("Case $index: unexpected payment link");
    }
    if (($warning === false && str_contains($row, 'see below'))
        || ($warning !== false && !str_contains($row, $warning))) {
        throw new RuntimeException("Case $index: unexpected registration warning");
    }
}

echo "Lookup payment eligibility tests passed.\n";
