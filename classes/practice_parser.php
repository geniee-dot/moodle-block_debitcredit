<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace block_debitcredit;

/**
 * Reads the tutor's two plain-text lists (accounts and transactions) and checks them.
 *
 * Accounts list, one per line:      Account name = DEAD CLIC group
 * Transactions list, one per line:  Transaction | Debit account | Credit account | Explanation (optional)
 *
 * Blank lines and lines starting with # are ignored in both lists.
 * A transaction may contain {amount}, which the learner sees as a new random amount each time.
 *
 * @package    block_debitcredit
 * @copyright  2026 Onyinye Asadu
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class practice_parser {

    /** @var string[] The six DEAD CLIC groups. The first three (DEAD) go up with a debit. */
    const GROUPS = ['drawings', 'expenses', 'assets', 'liabilities', 'income', 'capital'];

    /** @var string[] The DEAD groups: these increase with a debit. */
    const DEBIT_GROUPS = ['drawings', 'expenses', 'assets'];

    /** @var int The most accounts one block will accept. */
    const MAX_ACCOUNTS = 60;

    /** @var int The most transactions one block will accept. */
    const MAX_TRANSACTIONS = 40;

    /** @var int The longest any single field may be, in characters. */
    const MAX_FIELD_LENGTH = 300;

    /**
     * Turn whatever the tutor typed for a group into one of the six group keys.
     *
     * Accepts singular or plural and any capitalisation, e.g. "Asset", "assets", "Liability".
     *
     * @param string $value
     * @return string|null The group key, or null if it is not a DEAD CLIC group.
     */
    public static function normalise_group(string $value): ?string {
        $value = \core_text::strtolower(trim($value));
        $aliases = [
            'drawing' => 'drawings', 'drawings' => 'drawings',
            'expense' => 'expenses', 'expenses' => 'expenses',
            'asset' => 'assets', 'assets' => 'assets',
            'liability' => 'liabilities', 'liabilities' => 'liabilities',
            'income' => 'income', 'incomes' => 'income',
            'capital' => 'capital',
        ];
        return $aliases[$value] ?? null;
    }

    /**
     * Read the accounts list.
     *
     * @param string|null $text
     * @return array ['accounts' => [lowercase name => ['name' => display name, 'group' => key]], 'errors' => [...]]
     */
    public static function parse_accounts(?string $text): array {
        $accounts = [];
        $errors = [];

        foreach (self::lines($text) as $number => $line) {
            $parts = array_map('trim', explode('=', $line, 2));
            if (count($parts) < 2 || $parts[0] === '' || $parts[1] === '') {
                $errors[] = ['line' => $number, 'reason' => 'accountformat', 'detail' => ''];
                continue;
            }
            $group = self::normalise_group($parts[1]);
            if ($group === null) {
                $errors[] = ['line' => $number, 'reason' => 'unknowngroup', 'detail' => self::limit($parts[1])];
                continue;
            }
            $key = \core_text::strtolower($parts[0]);
            if (isset($accounts[$key])) {
                $errors[] = ['line' => $number, 'reason' => 'duplicateaccount', 'detail' => self::limit($parts[0])];
                continue;
            }
            if (count($accounts) >= self::MAX_ACCOUNTS) {
                $errors[] = ['line' => $number, 'reason' => 'toomanyaccounts', 'detail' => self::MAX_ACCOUNTS];
                break;
            }
            $accounts[$key] = ['name' => self::limit($parts[0]), 'group' => $group];
        }

        return ['accounts' => $accounts, 'errors' => $errors];
    }

    /**
     * Read the transactions list, checking every account against the accounts list.
     *
     * @param string|null $text
     * @param array $accounts The 'accounts' part of parse_accounts().
     * @return array ['items' => [...], 'errors' => [...]]
     */
    public static function parse_transactions(?string $text, array $accounts): array {
        $items = [];
        $errors = [];

        foreach (self::lines($text) as $number => $line) {
            $parts = array_map('trim', explode('|', $line));
            if (count($parts) < 3 || $parts[0] === '' || $parts[1] === '' || $parts[2] === '') {
                $errors[] = ['line' => $number, 'reason' => 'transactionformat', 'detail' => ''];
                continue;
            }
            $debitkey = \core_text::strtolower($parts[1]);
            $creditkey = \core_text::strtolower($parts[2]);
            if ($debitkey === $creditkey) {
                $errors[] = ['line' => $number, 'reason' => 'sameaccount', 'detail' => ''];
                continue;
            }
            foreach ([$parts[1] => $debitkey, $parts[2] => $creditkey] as $name => $key) {
                if (!isset($accounts[$key])) {
                    $errors[] = ['line' => $number, 'reason' => 'unknownaccount', 'detail' => self::limit($name)];
                    continue 2;
                }
            }
            if (count($items) >= self::MAX_TRANSACTIONS) {
                $errors[] = ['line' => $number, 'reason' => 'toomanytransactions', 'detail' => self::MAX_TRANSACTIONS];
                break;
            }
            $items[] = [
                'transaction' => self::limit($parts[0]),
                'debit' => $accounts[$debitkey]['name'],
                'debitgroup' => $accounts[$debitkey]['group'],
                'credit' => $accounts[$creditkey]['name'],
                'creditgroup' => $accounts[$creditkey]['group'],
                'explanation' => self::limit($parts[3] ?? ''),
            ];
        }

        return ['items' => $items, 'errors' => $errors];
    }

    /**
     * Turn a list of errors into plain-English messages for the tutor, one per line.
     *
     * @param array $errors The 'errors' part of parse_accounts() or parse_transactions().
     * @return string[]
     */
    public static function error_messages(array $errors): array {
        $messages = [];
        foreach ($errors as $error) {
            $messages[] = get_string('error_' . $error['reason'], 'block_debitcredit',
                (object) ['line' => $error['line'], 'detail' => $error['detail']]);
        }
        return $messages;
    }

    /**
     * Split text into numbered lines, skipping blank lines and # notes.
     *
     * @param string|null $text
     * @return array [line number (from 1) => trimmed line]
     */
    private static function lines(?string $text): array {
        $result = [];
        foreach (preg_split('/\R/', (string) $text) as $index => $line) {
            $line = trim($line);
            if ($line !== '' && strpos($line, '#') !== 0) {
                $result[$index + 1] = $line;
            }
        }
        return $result;
    }

    /**
     * Cut a field down to a sensible length.
     *
     * @param string $value
     * @return string
     */
    private static function limit(string $value): string {
        return \core_text::substr($value, 0, self::MAX_FIELD_LENGTH);
    }

    /**
     * Starter accounts, used until a tutor writes their own.
     *
     * @return string
     */
    public static function default_accounts(): string {
        return implode("\n", [
            '# One account per line: Account name = DEAD CLIC group',
            '# Groups: Drawings, Expenses, Assets, Liabilities, Income, Capital',
            'Bank = Assets',
            'Cash = Assets',
            'Equipment = Assets',
            'Motor vehicles = Assets',
            'Trade receivables = Assets',
            'Trade payables = Liabilities',
            'Bank loan = Liabilities',
            'Capital = Capital',
            'Drawings = Drawings',
            'Sales = Income',
            'Commission received = Income',
            'Purchases = Expenses',
            'Rent = Expenses',
            'Wages = Expenses',
            'Electricity = Expenses',
        ]);
    }

    /**
     * Starter transactions, used until a tutor writes their own.
     *
     * @return string
     */
    public static function default_transactions(): string {
        return implode("\n", [
            '# One transaction per line: Transaction | Debit account | Credit account | Extra tip (optional)',
            '# Write {amount} where you want a new random amount each time.',
            'Bought equipment for £{amount}, paid from the bank | Equipment | Bank',
            'Sold goods for £{amount}, paid straight into the bank | Bank | Sales',
            'Paid this month\'s rent of £{amount} from the bank | Rent | Bank',
            'Paid staff wages of £{amount} in cash | Wages | Cash',
            'Bought goods to resell for £{amount} on credit | Purchases | Trade payables | ' .
                '"On credit" means we will pay later, so we now owe the supplier.',
            'Sold goods for £{amount} on credit | Trade receivables | Sales | ' .
                '"On credit" means the customer will pay later, so they now owe us.',
            'A customer paid the £{amount} they owed into the bank | Bank | Trade receivables',
            'Paid a supplier the £{amount} the business owed, from the bank | Trade payables | Bank',
            'The owner paid £{amount} of their own money into the business bank account | Bank | Capital',
            'The owner took £{amount} from the business bank account for personal use | Drawings | Bank',
            'Took out a bank loan of £{amount}, paid into the bank | Bank | Bank loan',
            'Paid the electricity bill of £{amount} from the bank | Electricity | Bank',
            'Bought a delivery van for £{amount}, paid by bank transfer | Motor vehicles | Bank',
            'Received commission of £{amount} into the bank | Bank | Commission received',
        ]);
    }
}
