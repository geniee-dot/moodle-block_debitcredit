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
 * Runs the Double Entry Practice game in the learner's browser.
 *
 * Each transaction has three steps: sort the first account into its DEAD CLIC group,
 * sort the second account, then choose which account is debited.
 * Nothing is sent to the server: answers and scores stay on the page.
 *
 * @module     block_debitcredit/exercise
 * @copyright  2026 Onyinye Asadu
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define('block_debitcredit/exercise', ['core/str'], function(Str) {

    /** The DEAD groups go up with a debit; the CLIC groups go up with a credit. */
    var DEAD = ['drawings', 'expenses', 'assets'];
    var CLIC = ['liabilities', 'income', 'capital'];

    /** Every string the game uses. They are loaded once, before the game starts. */
    var STRING_KEYS = [
        'group_drawings', 'group_expenses', 'group_assets', 'group_liabilities', 'group_income', 'group_capital',
        'stepclassify', 'stepdebit', 'whichgroup', 'whichdebit', 'correct', 'notquite',
        'groupanswer', 'answerline', 'debitincrease', 'debitdecrease', 'creditincrease', 'creditdecrease',
        'score', 'deadlabel', 'cliclabel'
    ];

    /** @type {Object} The loaded strings, by key. */
    var strings = {};

    /**
     * Get one of this plugin's strings, filling in any {$a} or {$a->name} placeholders.
     *
     * @param {String} key
     * @param {Object|String} [a] Values to put into the string.
     * @returns {String}
     */
    var str = function(key, a) {
        var text = strings[key] || key;
        if (a !== null && typeof a === 'object') {
            return text.replace(/\{\$a->(\w+)\}/g, function(match, name) {
                return a[name] !== undefined ? String(a[name]) : match;
            });
        }
        return a === undefined ? text : text.split('{$a}').join(String(a));
    };

    /**
     * A random whole amount between £20 and £5,000, in tens, written the UK way (e.g. 1,250).
     *
     * @returns {String}
     */
    var randomAmount = function() {
        var amount = (Math.floor(Math.random() * 499) + 2) * 10;
        return amount.toLocaleString('en-GB');
    };

    /**
     * Make a button.
     *
     * @param {String} label
     * @param {Function} onClick
     * @returns {HTMLButtonElement}
     */
    var makeButton = function(label, onClick) {
        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-outline-primary btn-sm';
        // textContent never runs HTML, so tutor text cannot inject scripts.
        button.textContent = label;
        button.addEventListener('click', onClick);
        return button;
    };

    /**
     * Start the game in one block.
     *
     * @param {String} uniqueid The id of the block's container.
     */
    var start = function(uniqueid) {
        var root = document.getElementById(uniqueid);
        if (!root) {
            return;
        }

        var items = JSON.parse(root.dataset.items || '[]');
        if (!items.length) {
            return;
        }

        var region = function(name) {
            return root.querySelector('[data-region="' + name + '"]');
        };
        var scoreText = region('score');
        var transactionText = region('transaction');
        var stepText = region('step');
        var prompt = region('prompt');
        var choices = region('choices');
        var feedback = region('feedback');
        var nextButton = root.querySelector('[data-action="next"]');
        var newButton = root.querySelector('[data-action="new"]');

        var item = null;
        var lastIndex = -1;
        var accounts = [];
        var step = 1;
        var score = 0;
        var answered = 0;

        /**
         * Show the feedback box under the question.
         *
         * @param {Boolean} isCorrect
         * @param {Array} lines Plain-text lines to show under the heading.
         */
        var showFeedback = function(isCorrect, lines) {
            var box = document.createElement('div');
            box.className = 'alert ' + (isCorrect ? 'alert-success' : 'alert-warning') + ' mb-0 p-2';
            var heading = document.createElement('strong');
            heading.textContent = str(isCorrect ? 'correct' : 'notquite');
            box.appendChild(heading);
            lines.forEach(function(line) {
                if (line) {
                    var row = document.createElement('div');
                    row.className = 'mt-1';
                    row.textContent = line;
                    box.appendChild(row);
                }
            });
            feedback.innerHTML = '';
            feedback.appendChild(box);
        };

        /**
         * Count the answer and update the score line.
         *
         * @param {Boolean} isCorrect
         */
        var recordAnswer = function(isCorrect) {
            answered++;
            if (isCorrect) {
                score++;
            }
            scoreText.textContent = str('score', {score: score, total: answered});
            scoreText.hidden = false;
        };

        /**
         * Lock the buttons once answered, and colour the right (and any wrong) choice.
         *
         * @param {String} rightValue
         * @param {String} chosenValue
         */
        var lockChoices = function(rightValue, chosenValue) {
            choices.querySelectorAll('button').forEach(function(button) {
                button.disabled = true;
                if (button.dataset.value === rightValue) {
                    button.className = 'btn btn-success btn-sm';
                } else if (button.dataset.value === chosenValue) {
                    button.className = 'btn btn-outline-danger btn-sm';
                }
            });
        };

        /**
         * Steps 1 and 2: which DEAD CLIC group is this account in?
         *
         * @param {Object} account {name, group}
         */
        var showClassifyStep = function(account) {
            stepText.textContent = str('stepclassify', {step: step});
            prompt.textContent = str('whichgroup', account.name);
            [[DEAD, 'deadlabel'], [CLIC, 'cliclabel']].forEach(function(set) {
                var row = document.createElement('div');
                row.className = 'block-debitcredit-row';
                var label = document.createElement('span');
                label.className = 'block-debitcredit-rowlabel';
                label.textContent = str(set[1]);
                row.appendChild(label);
                set[0].forEach(function(group) {
                    var button = makeButton(str('group_' + group), function() {
                        var isCorrect = group === account.group;
                        recordAnswer(isCorrect);
                        lockChoices(account.group, group);
                        showFeedback(isCorrect, [
                            str('groupanswer', {account: account.name, group: str('group_' + account.group)})
                        ]);
                        nextButton.hidden = false;
                        nextButton.focus();
                    });
                    button.dataset.value = group;
                    row.appendChild(button);
                });
                choices.appendChild(row);
            });
        };

        /**
         * Explain one side of the entry using DEAD CLIC.
         *
         * @param {String} side 'debit' or 'credit'
         * @returns {String}
         */
        var explainSide = function(side) {
            var group = item[side + 'group'];
            var goesUp = (side === 'debit') === (DEAD.indexOf(group) !== -1);
            var key = side + (goesUp ? 'increase' : 'decrease');
            return str(key, {account: item[side], group: str('group_' + group)});
        };

        /**
         * Step 3: which account is debited?
         */
        var showDebitStep = function() {
            stepText.textContent = str('stepdebit');
            prompt.textContent = str('whichdebit');
            var row = document.createElement('div');
            row.className = 'block-debitcredit-row';
            accounts.forEach(function(account) {
                var button = makeButton(account.name, function() {
                    var isCorrect = account.name === item.debit;
                    recordAnswer(isCorrect);
                    lockChoices(item.debit, account.name);
                    showFeedback(isCorrect, [
                        str('answerline', {debit: item.debit, credit: item.credit}),
                        explainSide('debit'),
                        explainSide('credit'),
                        item.explanation
                    ]);
                    newButton.hidden = false;
                    newButton.focus();
                });
                button.dataset.value = account.name;
                row.appendChild(button);
            });
            choices.appendChild(row);
        };

        /**
         * Show the current step.
         *
         * @param {Boolean} moveFocus Move keyboard focus to the question (not on first page load).
         */
        var showStep = function(moveFocus) {
            feedback.innerHTML = '';
            choices.innerHTML = '';
            nextButton.hidden = true;
            newButton.hidden = true;
            if (step < 3) {
                showClassifyStep(accounts[step - 1]);
            } else {
                showDebitStep();
            }
            if (moveFocus) {
                prompt.focus();
            }
        };

        /**
         * Pick a different transaction, with a fresh amount, and start at step 1.
         *
         * @param {Boolean} moveFocus
         */
        var newTransaction = function(moveFocus) {
            var index = Math.floor(Math.random() * items.length);
            if (items.length > 1 && index === lastIndex) {
                index = (index + 1) % items.length;
            }
            lastIndex = index;
            item = items[index];

            var amount = randomAmount();
            transactionText.textContent = item.transaction.split('{amount}').join(amount);

            // Ask about the two accounts in a random order, so the debit is not always first.
            accounts = [
                {name: item.debit, group: item.debitgroup},
                {name: item.credit, group: item.creditgroup}
            ];
            if (Math.random() < 0.5) {
                accounts.reverse();
            }
            step = 1;
            showStep(moveFocus);
        };

        nextButton.addEventListener('click', function() {
            step++;
            showStep(true);
        });

        newButton.addEventListener('click', function() {
            newTransaction(true);
        });

        newTransaction(false);
    };

    /**
     * Load the strings, then start the game.
     *
     * @param {String} uniqueid The id of the block's container.
     */
    var init = function(uniqueid) {
        Str.get_strings(STRING_KEYS.map(function(key) {
            return {key: key, component: 'block_debitcredit'};
        })).then(function(values) {
            STRING_KEYS.forEach(function(key, index) {
                strings[key] = values[index];
            });
            start(uniqueid);
            return values;
        }).catch(function() {
            return null;
        });
    };

    return {
        init: init
    };
});
