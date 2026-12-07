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


use block_debitcredit\practice_parser;

/**
 * Settings form a tutor sees when they configure the block.
 *
 * @package    block_debitcredit
 * @copyright  2026 Onyinye Asadu
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_debitcredit_edit_form extends block_edit_form {

    /**
     * Add the tutor's settings: a title, the accounts list and the transactions list.
     *
     * @param MoodleQuickForm $mform
     */
    protected function specific_definition($mform) {
        $mform->addElement('header', 'configheader', get_string('blocksettings', 'block'));

        $mform->addElement('text', 'config_title', get_string('configtitle', 'block_debitcredit'));
        $mform->setType('config_title', PARAM_TEXT);
        $mform->setDefault('config_title', get_string('pluginname', 'block_debitcredit'));

        $mform->addElement('textarea', 'config_accounts',
            get_string('configaccounts', 'block_debitcredit'), ['rows' => 12, 'cols' => 60]);
        $mform->setType('config_accounts', PARAM_TEXT);
        $mform->setDefault('config_accounts', practice_parser::default_accounts());
        $mform->addHelpButton('config_accounts', 'configaccounts', 'block_debitcredit');

        $mform->addElement('textarea', 'config_transactions',
            get_string('configtransactions', 'block_debitcredit'), ['rows' => 14, 'cols' => 90]);
        $mform->setType('config_transactions', PARAM_TEXT);
        $mform->setDefault('config_transactions', practice_parser::default_transactions());
        $mform->addHelpButton('config_transactions', 'configtransactions', 'block_debitcredit');
    }

    /**
     * Stop a tutor saving lists the block cannot use, and say exactly which lines to fix.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        $accounts = practice_parser::parse_accounts($data['config_accounts'] ?? '');
        if ($accounts['errors']) {
            $errors['config_accounts'] = implode(' ', practice_parser::error_messages($accounts['errors']));
        } else if (empty($accounts['accounts'])) {
            $errors['config_accounts'] = get_string('noaccounts', 'block_debitcredit');
        }

        $transactions = practice_parser::parse_transactions($data['config_transactions'] ?? '', $accounts['accounts']);
        if ($transactions['errors']) {
            $errors['config_transactions'] = implode(' ', practice_parser::error_messages($transactions['errors']));
        } else if (empty($transactions['items'])) {
            $errors['config_transactions'] = get_string('noitems', 'block_debitcredit');
        }

        return $errors;
    }
}
