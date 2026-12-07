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
 * Double Entry Practice: unlimited, instant-feedback practice of debits and credits using DEAD CLIC.
 *
 * @package    block_debitcredit
 * @copyright  2026 Onyinye Asadu
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_debitcredit extends block_base {

    /**
     * Set the default title.
     */
    public function init() {
        $this->title = get_string('pluginname', 'block_debitcredit');
    }

    /**
     * Use the tutor's own title, if they set one.
     */
    public function specialization() {
        if (!empty($this->config->title)) {
            $this->title = format_string($this->config->title, true, ['context' => $this->context]);
        }
    }

    /**
     * Where the block can be added: course pages and activity pages.
     *
     * @return array
     */
    public function applicable_formats() {
        return ['course-view' => true, 'mod' => true, 'site' => false, 'my' => false];
    }

    /**
     * Tutors may add more than one block, for example one per chapter.
     *
     * @return bool
     */
    public function instance_allow_multiple() {
        return true;
    }

    /**
     * Build the block's content.
     *
     * @return stdClass
     */
    public function get_content() {
        global $OUTPUT;

        if ($this->content !== null) {
            return $this->content;
        }
        $this->content = new stdClass();
        $this->content->text = '';
        $this->content->footer = '';

        $accounts = practice_parser::parse_accounts($this->config->accounts ?? practice_parser::default_accounts());
        $transactions = practice_parser::parse_transactions(
            $this->config->transactions ?? practice_parser::default_transactions(),
            $accounts['accounts']
        );
        $canedit = has_capability('moodle/block:edit', $this->context);

        // Only tutors see problems with the lists; learners just see the lines that work.
        $problems = array_merge(
            practice_parser::error_messages($accounts['errors']),
            practice_parser::error_messages($transactions['errors'])
        );
        if ($canedit && $problems) {
            $this->content->text .= $OUTPUT->notification(
                get_string('linesskipped', 'block_debitcredit') . html_writer::alist(array_map('s', $problems)),
                \core\output\notification::NOTIFY_WARNING
            );
        }

        if (empty($transactions['items'])) {
            if ($canedit) {
                $this->content->text .= html_writer::div(get_string('noitems', 'block_debitcredit'));
            }
            return $this->content;
        }

        $uniqueid = html_writer::random_id('block_debitcredit_');
        $data = [
            'uniqueid' => $uniqueid,
            // Encoded once here; Mustache escapes it again for the HTML attribute.
            'itemsjson' => json_encode($transactions['items'], JSON_UNESCAPED_UNICODE),
        ];
        $this->content->text .= $OUTPUT->render_from_template('block_debitcredit/exercise', $data);

        $this->page->requires->js_call_amd('block_debitcredit/exercise', 'init', [$uniqueid]);

        return $this->content;
    }
}
