# Double Entry Practice: a Moodle block for bookkeeping learners

`block_debitcredit` is a lightweight Moodle block that gives learners **unlimited, instant-feedback practice** at the core skill of double-entry bookkeeping: deciding which account is debited and which is credited, using the **DEAD CLIC** method.

It works inside the course page, on any device, with nothing to download.

---

## The problem it solves

While reviewing the bookkeeping courses as a learner, I noticed:

- The Q22 Basic Bookkeeping course calls double entry "one of the most important bookkeeping skills", and teaches the **DEAD CLIC** method.
- DEAD CLIC is provided as reference sheets in the **Useful Links** block ("DEADCLIC" and "DEADCLIC Categories"). These are helpful, but learners can only **read** them.
- The hands-on practice happens **outside Moodle**: a **Questions** PDF with the **Answers** PDF right next to it, to print or complete separately, and a "refreshable" practice **spreadsheet that needs macros enabled**. The same Questions/Answers pattern appears in other courses too.
- Macros can show security warnings and may not work on phones, tablets, Macs or locked-down work laptops.
- Learners then **rate their own confidence** (Needs review / Getting there / Confident), but nothing has checked their answers first.

**This block moves that practice into Moodle.** Learners get a fresh transaction every time, answer in three short steps, and get instant plain-English feedback that uses the same DEAD CLIC method the course already teaches. Their confidence rating can then be based on real results.

---

## What learners see

1. A transaction with a fresh random amount, e.g. *"Paid this month's rent of £1,250 from the bank"*.
2. **Step 1 and Step 2:** sort each account into its DEAD CLIC group (Drawings, Expenses, Assets | Liabilities, Income, Capital).
3. **Step 3:** choose which account is debited.
4. After every step, instant feedback: "Correct!" or "Not quite.", plus *why*. For example:
   > Trade payables is in the Liabilities group (CLIC), which goes up with a credit. Here it goes down, so it is debited.
5. A running score, a **New transaction** button for unlimited practice, and a "Need a hint? Remember DEAD CLIC" reminder.

The answer is only revealed after the learner tries.

## What tutors do (no coding)

Add the block to any course or activity page, then open its settings. There are two plain text boxes:

**Accounts**: one per line, with its DEAD CLIC group:
```
Bank = Assets
Rent = Expenses
Trade payables = Liabilities
```

**Transactions**: one per line:
```
Paid rent of £{amount} from the bank | Rent | Bank
Bought goods to resell for £{amount} on credit | Purchases | Trade payables | "On credit" means we will pay later.
```
- `{amount}` becomes a new random amount each time. A fixed amount can be typed instead.
- The optional 4th part is an extra tip shown under the automatic DEAD CLIC explanation.
- Lines starting with `#` are notes and are ignored.

If anything is wrong, the form won't save and says exactly which line to fix, for example:
*Line 2: "Rent" is not in the Accounts list. Add it there, or check the spelling.*

Sensible starter lists (16 accounts, 14 transactions) are filled in automatically, so the block works the moment it is added. Accounts can be copied straight from the course's **DEADCLIC Categories** sheet.

**Where it appears**
- By default the block shows on the page where it was added.
- In the block settings, under **Where this block appears**, set **Display on page types** to **Any page**, and it follows learners onto every page of the course (lessons, quizzes and so on), so they can practise while they read.
- Tutors can add **more than one** block, each with its own title and lists, for example one for basic entries and one for credit transactions.

---

## Installation

Requires **Moodle 4.5** (2024100700) or later.

1. Copy this folder to `moodle/blocks/debitcredit` (or upload the ZIP via Site administration > Plugins > Install plugins).
2. Go to **Site administration > Notifications** and click **Upgrade Moodle database now**.
3. In a course, turn on **Edit mode** > open the block drawer > **Add a block** > **Double Entry Practice**.

---

## How it is built

- **Back end (PHP, on the server):** reads the tutor's lists, checks every line, controls who can edit, and sends only valid transactions to the page.
- **Front end (JavaScript, in the browser):** runs the game: random transactions and amounts, the three steps, feedback and score.
- **Database:** only the tutor's settings (title and two lists), saved by Moodle in its standard block settings. Learner answers are never sent back or saved.

| File | Job |
|---|---|
| `block_debitcredit.php` | The block: reads the settings, checks them and renders the game |
| `classes/practice_parser.php` | Reads and checks the tutor's two lists; all the rules live here |
| `edit_form.php` | The tutor settings form and its line-by-line validation |
| `templates/exercise.mustache` | The HTML layout (Mustache escapes output automatically) |
| `amd/src/exercise.js` | The game in the browser: random transactions, the three steps, feedback, score |
| `lang/en/block_debitcredit.php` | Every piece of text the user sees, so it can be translated or reworded |
| `db/access.php` | Who can add the block (teachers and managers) |
| `classes/privacy/provider.php` | Declares that the plugin stores no personal data |
| `styles.css` | Small layout tweaks: button rows, larger tap targets, focus outlines |
| `tests/practice_parser_test.php` | PHPUnit tests for the parser |

**Design decisions**
- **Lightweight on purpose.** Before building, I looked at what exists. Universities have built heavier accounting tools for Moodle, such as a full general-ledger plugin (DALab) and auto-graded journal-entry questions (JEEG). The brief asked for something pragmatic, so this is lightweight practice that fits beginners, such as Level 2 and bootcamp learners.
- **A block, not a question type or quiz.** Tutors can add it next to the content in two clicks, with no question bank set-up, and it sits in the same drawer learners already use for Useful Links. Trade-off: scores are not saved to the gradebook. That's deliberate, because this is low-stakes practice, not assessment.
- **Groups stored with accounts, not with each transaction.** Tutors define "Rent = Expenses" once and reuse it, and the DEAD CLIC explanation is generated automatically, so tutors never have to write explanations.
- **One parser class.** The form, the block and the tests all use the same rules, so what the tutor saves is exactly what learners see.
- **Randomness in the browser.** Amounts and transaction order are chosen on the learner's device, giving unlimited practice with no server load.

## Security and privacy

- Tutor text is cleaned with `PARAM_TEXT` (HTML removed) when saved, and checked line by line.
- Data reaches the page through Mustache's automatic escaping, and the JavaScript inserts text only with `textContent`, never `innerHTML`. Tested by entering `<script>` and `<img onerror>` in the settings: they appear as plain text and nothing runs.
- Only teachers and managers can add or edit the block (`addinstance` capability, flagged with XSS and spam risk).
- Warnings about skipped lines are shown only to people who can edit the block.
- Lists are capped (60 accounts, 40 transactions, 300 characters per field).
- **No learner data is stored.** Answers and scores stay in the browser. The privacy provider declares this to Moodle's GDPR tools.

## Accessibility

- All choices are real `<button>` elements, so they work with Tab and Enter/Space.
- Feedback and score are in `aria-live` regions, so screen readers announce them.
- Focus moves to "Next step" after an answer, then to the next question. Focus is not moved on first page load.
- The choices are grouped and labelled by the question (`role="group"` + `aria-labelledby`).
- Right and wrong are shown in words, not just colour.
- Larger buttons for touch screens, and text wraps on small screens.
- The hint uses the native `<details>` element, which works with keyboard and screen readers.

## Testing

**Automated** (PHPUnit: 9 tests, 29 assertions, all passing): group names in singular and plural, valid accounts, bad account lines (format, unknown group, duplicates), valid transactions, bad transaction lines (missing parts, same account twice, unknown account), Windows line endings, the transaction cap, empty settings, and that the starter lists are valid.

```
php admin/tool/phpunit/cli/init.php
vendor/bin/phpunit blocks/debitcredit/tests/practice_parser_test.php
```

**Manual / browser** (Moodle 4.5): full learner flow with right and wrong answers, score, new transaction, hint, keyboard focus, tutor validation messages, saving custom lists and title, and the script-injection test above.

## What I would improve next

1. **Optional attempt tracking** (with a full privacy provider) so tutors can see which accounts learners confuse most.
2. **Link to the confidence tracker**: if a learner marks a chapter as "Needs review", suggest practising here first.
3. **Compound entries**, e.g. a sale with VAT that has three accounts.
4. **Balancing a T-account** as a second game mode, matching Chapter 3.
5. **A course chatbot** that answers learners' "why?" questions from the course's own notes (retrieval-augmented generation), outside tutor hours.
6. **CSV import** for tutors who prefer spreadsheets, and **Behat browser tests** in Moodle's automated test suite.

---



Built by Onyinye Asadu as a take-home task for Accountancy Learning.

## Licence

GNU GPL v3 or later, the same as Moodle.
