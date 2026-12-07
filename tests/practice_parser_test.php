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
 * Tests for the practice_parser class.
 *
 * @package    block_debitcredit
 * @category   test
 * @copyright  2026 Onyinye Asadu
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_debitcredit\practice_parser
 */
final class practice_parser_test extends \basic_testcase {

    /**
     * Groups are recognised in singular, plural and any capitalisation.
     */
    public function test_normalise_group(): void {
        $this->assertSame('assets', practice_parser::normalise_group('Asset'));
        $this->assertSame('assets', practice_parser::normalise_group(' ASSETS '));
        $this->assertSame('liabilities', practice_parser::normalise_group('liability'));
        $this->assertSame('expenses', practice_parser::normalise_group('Expense'));
        $this->assertNull(practice_parser::normalise_group('Revenue'));
    }

    /**
     * A good accounts list is read, and lookups ignore capitalisation.
     */
    public function test_parse_accounts_valid(): void {
        $result = practice_parser::parse_accounts("# note\nBank = Assets\n\nRent = expense");
        $this->assertSame([], $result['errors']);
        $this->assertSame(['name' => 'Bank', 'group' => 'assets'], $result['accounts']['bank']);
        $this->assertSame('expenses', $result['accounts']['rent']['group']);
    }

    /**
     * Bad account lines are reported with their line number and reason.
     */
    public function test_parse_accounts_errors(): void {
        $result = practice_parser::parse_accounts("Bank = Assets\nRent\nSales = Revenue\nbank = Assets");
        $reasons = array_column($result['errors'], 'reason', 'line');
        $this->assertSame([2 => 'accountformat', 3 => 'unknowngroup', 4 => 'duplicateaccount'], $reasons);
        $this->assertCount(1, $result['accounts']);
    }

    /**
     * A good transaction picks up each account's group and keeps {amount} for the browser.
     */
    public function test_parse_transactions_valid(): void {
        $accounts = practice_parser::parse_accounts("Bank = Assets\nRent = Expenses")['accounts'];
        $result = practice_parser::parse_transactions("Paid rent of £{amount} | rent | BANK | Tip", $accounts);
        $this->assertSame([], $result['errors']);
        $item = $result['items'][0];
        $this->assertSame('Paid rent of £{amount}', $item['transaction']);
        $this->assertSame('Rent', $item['debit']);
        $this->assertSame('expenses', $item['debitgroup']);
        $this->assertSame('Bank', $item['credit']);
        $this->assertSame('assets', $item['creditgroup']);
        $this->assertSame('Tip', $item['explanation']);
    }

    /**
     * Missing parts, the same account twice and unknown accounts are all reported.
     */
    public function test_parse_transactions_errors(): void {
        $accounts = practice_parser::parse_accounts("Bank = Assets\nRent = Expenses")['accounts'];
        $text = "Paid rent | Rent | Bank\nNo accounts here\nOdd | Bank | bank\nPaid wages | Wages | Bank";
        $result = practice_parser::parse_transactions($text, $accounts);
        $reasons = array_column($result['errors'], 'reason', 'line');
        $this->assertSame([2 => 'transactionformat', 3 => 'sameaccount', 4 => 'unknownaccount'], $reasons);
        $this->assertSame('Wages', $result['errors'][2]['detail']);
        $this->assertCount(1, $result['items']);
    }

    /**
     * Windows line endings are handled.
     */
    public function test_windows_line_endings(): void {
        $result = practice_parser::parse_accounts("Bank = Assets\r\nCash = Assets\r\n");
        $this->assertSame([], $result['errors']);
        $this->assertCount(2, $result['accounts']);
    }

    /**
     * The transaction list is capped so one block cannot grow without limit.
     */
    public function test_transaction_cap(): void {
        $accounts = practice_parser::parse_accounts("Bank = Assets\nRent = Expenses")['accounts'];
        $text = str_repeat("Paid rent | Rent | Bank\n", practice_parser::MAX_TRANSACTIONS + 5);
        $result = practice_parser::parse_transactions($text, $accounts);
        $this->assertCount(practice_parser::MAX_TRANSACTIONS, $result['items']);
        $this->assertSame('toomanytransactions', $result['errors'][0]['reason']);
    }

    /**
     * Empty settings give no items and no errors (the block then asks the tutor to add some).
     */
    public function test_empty_text(): void {
        $this->assertSame(['accounts' => [], 'errors' => []], practice_parser::parse_accounts(''));
        $this->assertSame(['items' => [], 'errors' => []], practice_parser::parse_transactions(null, []));
    }

    /**
     * The starter lists work together with no errors.
     */
    public function test_defaults_are_valid(): void {
        $accounts = practice_parser::parse_accounts(practice_parser::default_accounts());
        $this->assertSame([], $accounts['errors']);
        $transactions = practice_parser::parse_transactions(practice_parser::default_transactions(), $accounts['accounts']);
        $this->assertSame([], $transactions['errors']);
        $this->assertCount(14, $transactions['items']);
    }
}
