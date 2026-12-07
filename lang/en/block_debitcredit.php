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


/**
 * English strings for the Double Entry Practice block.
 *
 * @package    block_debitcredit
 * @copyright  2026 Onyinye Asadu
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['answerline'] = 'Debit {$a->debit}, credit {$a->credit}.';
$string['cliclabel'] = 'CLIC: up with a credit';
$string['configaccounts'] = 'Accounts';
$string['configaccounts_help'] = 'List every account your transactions use, one per line, with its DEAD CLIC group after an equals sign:

Bank = Assets
Rent = Expenses
Trade payables = Liabilities

The groups are: Drawings, Expenses, Assets, Liabilities, Income, Capital. Singular or plural both work. Lines starting with # are notes and are ignored.';
$string['configtitle'] = 'Block title';
$string['configtransactions'] = 'Transactions';
$string['configtransactions_help'] = 'Write one transaction per line, with parts separated by a vertical bar (|):

Transaction | Debit account | Credit account | Extra tip (optional)

For example:
Paid rent of £{amount} from the bank | Rent | Bank

Write {amount} where you want learners to see a new random amount each time, or type a fixed amount instead. Both accounts must be in the Accounts list above. The learner sees an automatic DEAD CLIC explanation; the extra tip is added underneath it. Lines starting with # are notes and are ignored.';
$string['correct'] = 'Correct!';
$string['creditdecrease'] = '{$a->account} is in the {$a->group} group (DEAD), which goes up with a debit. Here it goes down, so it is credited.';
$string['creditincrease'] = '{$a->account} is in the {$a->group} group (CLIC), which goes up with a credit. Here it goes up, so it is credited.';
$string['deadlabel'] = 'DEAD: up with a debit';
$string['debitcredit:addinstance'] = 'Add a new Double Entry Practice block';
$string['debitdecrease'] = '{$a->account} is in the {$a->group} group (CLIC), which goes up with a credit. Here it goes down, so it is debited.';
$string['debitincrease'] = '{$a->account} is in the {$a->group} group (DEAD), which goes up with a debit. Here it goes up, so it is debited.';
$string['error_accountformat'] = 'Line {$a->line}: write each account as Account name = group, for example Bank = Assets.';
$string['error_duplicateaccount'] = 'Line {$a->line}: "{$a->detail}" is already in the list.';
$string['error_sameaccount'] = 'Line {$a->line}: the debit and credit accounts must be different.';
$string['error_toomanyaccounts'] = 'Line {$a->line}: a block can hold up to {$a->detail} accounts.';
$string['error_toomanytransactions'] = 'Line {$a->line}: a block can hold up to {$a->detail} transactions. Add a second block for more.';
$string['error_transactionformat'] = 'Line {$a->line}: each transaction needs a description, a debit account and a credit account, separated by |.';
$string['error_unknownaccount'] = 'Line {$a->line}: "{$a->detail}" is not in the Accounts list. Add it there, or check the spelling.';
$string['error_unknowngroup'] = 'Line {$a->line}: "{$a->detail}" is not a DEAD CLIC group. Use Drawings, Expenses, Assets, Liabilities, Income or Capital.';
$string['group_assets'] = 'Assets';
$string['group_capital'] = 'Capital';
$string['group_drawings'] = 'Drawings';
$string['group_expenses'] = 'Expenses';
$string['group_income'] = 'Income';
$string['group_liabilities'] = 'Liabilities';
$string['groupanswer'] = '{$a->account} belongs in the {$a->group} group.';
$string['hint'] = 'Need a hint? Remember DEAD CLIC';
$string['hintdead'] = 'DEAD (Drawings, Expenses, Assets) go up with a debit.';
$string['hintclic'] = 'CLIC (Liabilities, Income, Capital) go up with a credit.';
$string['hintreverse'] = 'To make any account go down, do the opposite.';
$string['linesskipped'] = 'Only you can see this message. Some lines in the settings could not be used, so learners will not see them:';
$string['newtransaction'] = 'New transaction';
$string['next'] = 'Next step';
$string['noaccounts'] = 'Add at least one account, for example Bank = Assets.';
$string['noitems'] = 'No transactions yet. Turn on Edit mode and open this block\'s settings to add some.';
$string['notquite'] = 'Not quite.';
$string['pluginname'] = 'Double Entry Practice';
$string['privacy:metadata'] = 'The Double Entry Practice block does not store any personal data. Learners\' answers and scores stay in their own browser and are not saved.';
$string['score'] = 'Score: {$a->score} out of {$a->total} answers right';
$string['stepclassify'] = 'Step {$a->step} of 3: sort the account';
$string['stepdebit'] = 'Step 3 of 3: post the double entry';
$string['whichdebit'] = 'Which account is debited?';
$string['whichgroup'] = 'Which DEAD CLIC group is {$a} in?';
