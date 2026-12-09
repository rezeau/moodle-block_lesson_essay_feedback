<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Report page: the current user's lesson essays, the teacher's comments and the score.
 *
 * PATCH (2026-11): docblock title corrected (it said "Version details") and the
 * broken "Rézeau" character in the copyright line fixed.
 *
 * @package    block_lesson_essay_feedback
 * @copyright  Joseph Rézeau - moodle@rezeau.org
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// PATCH (2026-11): include config.php relative to __DIR__. The old relative path
// "../../config.php" depended on PHP's include path and working directory, which is
// fragile under the Moodle 5.1+ public/ layout.
require(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/mod/lesson/locallib.php');

/** PATCH (2026-11): named constant for the mod_lesson essay page type (was a bare 10). */
define('BLOCK_LESSON_ESSAY_FEEDBACK_QTYPE', 10);

$cmid = required_param('cmid', PARAM_INT);          // Course Module ID.
// PATCH (2026-11): lessonid is now optional and only checked against the course
// module, never used on its own (see the security note below). Old links that
// include it still work.
$lessonid = optional_param('lessonid', 0, PARAM_INT); // Lesson ID.

if (! $cm = get_coursemodule_from_id('lesson', $cmid)) {
    throw new moodle_exception('invalidcoursemodule');
}

// PATCH (2026-11) SECURITY: the access check (require_login) is done on $cmid, but
// the old code then loaded attempts and prompts with the separate $lessonid
// parameter. A user could pair a lesson they can open with the ID of a hidden,
// restricted or other-course lesson. The lesson ID must now match the course
// module, and every query below uses $lesson->id.
if ($lessonid && $lessonid != $cm->instance) {
    throw new moodle_exception('invalidcoursemodule');
}

if (! $course = $DB->get_record("course", ["id" => $cm->course])) {
    throw new moodle_exception('coursemisconf');
}

if (! $lesson = $DB->get_record("lesson", ["id" => $cm->instance])) {
    throw new moodle_exception('invalidid', 'lesson');
}

// PATCH (2026-11): page URL corrected. It pointed to the nonexistent path
// /mod/lesson_essay_feedback/ with the wrong parameter name ("id").
$PAGE->set_url(new moodle_url('/blocks/lesson_essay_feedback/view_report.php',
    ['cmid' => $cm->id, 'lessonid' => $lesson->id]));

require_login($course, false, $cm);

// PATCH (2026-11) SECURITY: explicit capability check, the same one mod_lesson's own
// view.php uses.
$context = context_module::instance($cm->id);
require_capability('mod/lesson:view', $context);

$userid = $USER->id;
$lessonname = format_string($lesson->name, true, ['context' => $context]);

$PAGE->navbar->ignore_active();
$PAGE->navbar->add(format_string($course->fullname, true, ['context' => context_course::instance($course->id)]),
    new moodle_url('/course/view.php', ['id' => $course->id]));
$PAGE->navbar->add($lessonname);
$PAGE->navbar->add(get_string('graderscommentsandscore', 'block_lesson_essay_feedback'));

$PAGE->set_title($lessonname);
$PAGE->set_heading(format_string($course->fullname));

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('graderscommentsandscore', 'block_lesson_essay_feedback') . '<br />' . $lessonname);

// PATCH (2026-11): a single parameterised query joins the attempts to their pages
// and keeps only essay pages. It replaces string-built SQL (interpolated IDs plus
// $CFG->prefix) and one extra query per attempt. Sort order (pageid, timeseen) is
// unchanged.
$attemptsql = "SELECT a.*, p.qtype, p.contents, p.contentsformat
                 FROM {lesson_attempts} a
                 JOIN {lesson_pages} p ON p.id = a.pageid
                WHERE a.lessonid = :lessonid
                  AND a.userid = :userid
                  AND p.qtype = :qtype
             ORDER BY a.pageid ASC, a.timeseen ASC";
$useranswers = $DB->get_records_sql($attemptsql,
    ['lessonid' => $lesson->id, 'userid' => $userid, 'qtype' => BLOCK_LESSON_ESSAY_FEEDBACK_QTYPE]);

if ($useranswers) {

    $formattextdefoptions = new stdClass();
    // NOTE: noclean is kept for the teacher's comments, the same as core mod_lesson.
    // Only users with grading rights (which carry RISK_XSS) can write them.
    $formattextdefoptions->noclean = true;
    $formattextdefoptions->para = false;
    $formattextdefoptions->context = $context;

    // PATCH (2026-11): the retake setting is read from the $lesson record that is
    // already loaded. This drops a string-built query that used the unchecked
    // $lessonid.
    $lessonretake = !empty($lesson->retake);
    $nbessays = 0;
    $boxopen = false;

    // Get the current user's latest grade date for this lesson.
    // To find out if there is currently one attempt pending in an unfinished lesson.
    // PATCH (2026-11): $lastgraded now starts at 0 so it is never undefined.
    $lastgraded = 0;
    $params = ["userid" => $userid, "lessonid" => $lesson->id];
    if ($rs = $DB->get_record_sql('SELECT MAX(completed) AS lastgraded FROM {lesson_grades} WHERE userid = :userid
            AND lessonid = :lessonid ', $params)) {
        $lastgraded = (int) $rs->lastgraded;
    }

    foreach ($useranswers as $useranswer) {
        // PATCH (2026-11) SECURITY: unserialize() is limited to stdClass so a tampered
        // database value cannot create arbitrary PHP objects. If the data is not an
        // object the attempt is skipped; the old code hit a fatal "assign property
        // on bool" error on PHP 8.
        $essayinfo = unserialize($useranswer->useranswer, ['allowed_classes' => ['stdClass']]);
        if (!is_object($essayinfo)) {
            debugging('block_lesson_essay_feedback: could not read essay data for attempt ' . $useranswer->id,
                DEBUG_DEVELOPER);
            continue;
        }
        // PATCH (2026-11): default values for properties that older or partial essay
        // records may lack, to avoid PHP 8 "undefined property" warnings.
        $essayinfo->answer = $essayinfo->answer ?? '';
        $essayinfo->answerformat = $essayinfo->answerformat ?? FORMAT_HTML;
        $essayinfo->response = $essayinfo->response ?? '';
        $essayinfo->score = $essayinfo->score ?? 0;
        $essayinfo->graded = $essayinfo->graded ?? 0;

        if (!isset($essayinfo->responseformat)) {
            $essayinfo->response = text_to_html($essayinfo->response, false, false);
            $essayinfo->responseformat = FORMAT_HTML;
        }
        if ($useranswer->retry == 0) {
            if ($boxopen) {
                echo $OUTPUT->box_end('generalbox');
            }
            echo $OUTPUT->box_start('generalbox');
            $boxopen = true;
            $nbessays++;
            echo '<h3>' . get_string('essayprompt', 'block_lesson_essay_feedback', $nbessays) . '</h3><blockquote>';
            $contents = file_rewrite_pluginfile_urls($useranswer->contents, 'pluginfile.php',
                $context->id, 'mod_lesson', 'page_contents', $useranswer->pageid);
            // NOTE: noclean is kept for the teacher-written prompt, the same as core
            // mod_lesson's page display.
            echo format_text($contents, $useranswer->contentsformat, ['context' => $context, 'noclean' => true]);
            echo '</blockquote>';
        }
        if ($lessonretake) {
            echo '<h4>' . get_string('attempt', 'lesson', $useranswer->retry + 1) . '</h4>';
        }
        echo '<h5>' . get_string('yourresponse', 'block_lesson_essay_feedback') . '</h5>';

        // Display student's answer exactly as it was typed in the HTML editor, including smileys, images, etc.
        // (Student content is cleaned; format_text cleans it by default.)
        $answer = file_rewrite_pluginfile_urls($essayinfo->answer, 'pluginfile.php', $context->id,
            'mod_lesson', 'essay_answers', $useranswer->id);
        echo '<blockquote>' . format_text($answer, $essayinfo->answerformat, ['context' => $context]) . '</blockquote>';

        if ($essayinfo->graded) {
            // PATCH (2026-11): parameterised lookup of the maximum score. It defaults
            // to 0 when there is no answer row; the old $maxscore could be undefined.
            $maxscore = $DB->get_field('lesson_answers', 'score', ['pageid' => $useranswer->pageid], IGNORE_MULTIPLE);
            if ($maxscore === false) {
                $maxscore = 0;
            }
            // Set the grade.
            $grades = $DB->get_records('lesson_grades', ["lessonid" => $lesson->id, "userid" => $userid],
                'completed', '*', $useranswer->retry, 1);
            // PATCH (2026-11): current() returns false when there is no grade row for
            // this retry. The old code then read ->grade on false (a PHP 8 warning).
            $grade = current($grades);
            $a = new stdClass();
            // Set the points.
            $a->earned = $essayinfo->score;
            $a->outof = $lesson->custom ? $maxscore : 1;
            // Set rest of the message values.
            if ($essayinfo->response === '' || $essayinfo->response === null) {
                $comment = get_string('nocommentyet', 'lesson');
            } else {
                $comment = file_rewrite_pluginfile_urls($essayinfo->response, 'pluginfile.php',
                        $context->id, 'mod_lesson', 'essay_responses', $useranswer->id);
                $comment = format_text($comment, $essayinfo->responseformat, $formattextdefoptions);
            }
            echo '<h5>' . get_string('graderscomments', 'block_lesson_essay_feedback') . '</h5>';
            echo '<blockquote>' . $comment . '</blockquote>';
            echo '<p>' . get_string('score', 'block_lesson_essay_feedback', $a);
            if ($grade !== false) {
                echo '<br />' . get_string('newgrade', 'block_lesson_essay_feedback', $grade->grade);
            }
            echo '</p>';
        } else {
            if ($useranswer->timeseen > $lastgraded) {
                echo '<p><b><em>' . get_string('incompletelesson', 'block_lesson_essay_feedback',
                    userdate($useranswer->timeseen)) . '</em></b></p>';
                // PATCH (2026-11): link built with moodle_url and html_writer instead
                // of joining $CFG->wwwroot by hand.
                $link = html_writer::link(new moodle_url('/mod/lesson/view.php', ['id' => $cm->id]), $lessonname);
                echo get_string('finish', 'block_lesson_essay_feedback', $link);
            } else {
                echo '<p><b><em>' . get_string('defaultessayresponse', 'lesson') . '</em></b></p>';
            }
        }
        // PATCH (2026-11): removed the unused $i and $oldretry counters.
    }
    if ($boxopen) {
        echo $OUTPUT->box_end('generalbox');
    }
}
echo $OUTPUT->footer();
