# Changes in 5.1 upgrade to Moodle 5.3 compatibility

Every change is also marked in the code with a `PATCH (2026-11)` comment.
Comments marked `NOTE:` explain behaviour that was kept on purpose.

## Security

| # | File | Change | Why |
|---|------|--------|-----|
| S1 | view_report.php | `lessonid` must now match the course module (`$cm->instance`). All queries use `$lesson->id`. | The access check ran on `cmid`, but the data was loaded using the separate, unchecked `lessonid`. A student could see their own prompts, feedback and grades for hidden, restricted or other-course lessons. |
| S2 | view_report.php | Added `require_capability('mod/lesson:view', $context)`. | An explicit permission check, the same one Lesson's own view page uses. |
| S3 | block_lesson_essay_feedback.php | The lesson name goes through `format_string()`. The link is built with `moodle_url` and `html_writer::link()`, so the href is quoted and the title attribute is escaped. | The lesson name was printed raw into HTML and into an unescaped attribute (XSS). |
| S4 | view_report.php | `unserialize(..., ['allowed_classes' => ['stdClass']])`, and attempts whose data is not an object are skipped. | Blocks PHP object injection if the database value is ever tampered with. |
| S5 | both PHP pages | All SQL now uses `{table}` placeholders with bound parameters. `$CFG->prefix` and interpolated IDs are gone. | The old SQL was not exploitable (all values were integers), but it broke Moodle coding rules and was easy to make unsafe later. |
| S6 | package | `CLAUDE.md` removed from the release package. | It was web-readable under `public/` and revealed server paths and the repository location. Keep it in your git copy if you use it; just leave it out of release zips. |

Kept on purpose: `noclean` for the teacher-written essay prompt and the teacher's
comments. This matches core mod_lesson, and only users with RISK_XSS editing or
grading rights can write that content. Student answers are still cleaned.

## Moodle 5.3 compatibility and bugs

| # | File | Change |
|---|------|--------|
| C1 | classes/privacy/provider.php (new), lang | Added the required privacy provider (a null provider, because the block stores no data) and its `privacy:metadata` string. |
| C2 | view_report.php | `require(__DIR__ . '/../../config.php')` replaces the relative `"../../config.php"`, for the 5.1+ `public/` layout. |
| C3 | view_report.php | Fixed the page URL. It pointed to the nonexistent path `/mod/lesson_essay_feedback/` and used `id` instead of `cmid`. |
| C4 | view_report.php | PHP 8 fixes: `$lastgraded` and `$maxscore` always have a value; there is no `->grade` read when the grade row is missing (the grade line is then left out); default values for missing essay properties; no fatal error on unreadable essay data. |
| C5 | block_lesson_essay_feedback.php | Uses `get_fast_modinfo()` and `$cm->uservisible`, so availability restrictions and hidden sections are respected (it used to check only `visible`). There is also no fatal error when a course module record is missing. |
| C6 | block_lesson_essay_feedback.php | Two queries per page view instead of one per attempt per lesson (an N+1 problem). |
| C7 | block_lesson_essay_feedback.php | Guests and users who are not logged in get an empty block without running any queries. |
| C8 | block_lesson_essay_feedback.php | Output wrapped in a `<ul>` (it used to be bare `<li>` elements). Lessons are listed in course order rather than database order. |
| C9 | lang/en | `clicktosee`: `&quot;` replaced with `"`, because the string is now escaped as an attribute. |
| C10 | version.php | `version` 2026112100; `requires` raised to 2024042200 (Moodle 4.4); `supported = [404, 503]`; `release` '5.0.1 (security patch)'. |
| C11 | view_report.php | Removed the extra query for `retake` (it reuses the loaded lesson record) and the unused `$i` and `$oldretry` variables. |
| C12 | view_report.php, db/access.php | Corrected wrong docblock titles and the broken "Rézeau" characters. |

## Testing status

- All files pass `php -l` on PHP 8.3.
- **Not yet tested inside a running Moodle.** Before production, install on a 5.3
  staging site and check: a lesson with an ungraded essay, a graded essay, a
  retake, an unfinished lesson, a hidden lesson, and a URL where `lessonid` has
  been changed (it should give an "invalid course module" error).
- Then run upgrade: `php admin/cli/upgrade.php --non-interactive`.
