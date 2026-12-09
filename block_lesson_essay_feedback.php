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
 * Lesson essay feedback block.
 *
 * This block can be added to a course page or an activity page to enable a student
 * to view the teacher's comments and grade given to a lesson graded essay.
 *
 * @package    block_lesson_essay_feedback
 * @copyright  Joseph Rézeau - moodle@rezeau.org
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Lesson essay feedback block.
 *
 * This block can be added to a course page or an activity page to enable a student
 * to view the teacher's comments and grade given to a lesson graded essay.
 */
class block_lesson_essay_feedback extends block_base {

    /**
     * PATCH (2026-11): named constant for the mod_lesson essay page type, instead of
     * the bare number 10 repeated in the SQL. Matches LESSON_PAGE_ESSAY in
     * mod/lesson/pagetypes/essay.php, without having to load that file on every page.
     */
    const ESSAY_QTYPE = 10;

    /**
     * Core function used to initialize the block.
     */
    public function init() {
        $this->title = get_string('pluginname', 'block_lesson_essay_feedback');
    }

    /**
     * Used to generate the content for the block.
     * @return stdClass
     */
    public function get_content() {
        global $USER, $DB;

        if ($this->content !== null) {
            return $this->content;
        }

        $this->content = new stdClass;
        $this->content->text = '';
        $this->content->footer = '';

        if (empty($this->instance)) {
            return $this->content;
        }

        // PATCH (2026-11): guests and users who are not logged in cannot have essay
        // attempts, so skip the database work for them.
        if (!isloggedin() || isguestuser()) {
            return $this->content;
        }

        // PATCH (2026-11): use the course's module info instead of reading the lesson
        // table and calling get_coursemodule_from_instance() for each lesson.
        // - $cm->uservisible applies availability restrictions, hidden sections and
        //   the viewhiddenactivities capability. The old code checked only
        //   $cm->visible.
        // - It never returns false, so there is no longer a fatal error when a course
        //   module record is missing (for example while it is being deleted).
        $modinfo = get_fast_modinfo($this->page->course);
        $visiblecms = [];
        foreach ($modinfo->get_instances_of('lesson') as $lessonid => $cm) {
            if ($cm->uservisible) {
                $visiblecms[$lessonid] = $cm;
            }
        }
        if (empty($visiblecms)) {
            return $this->content;
        }

        // PATCH (2026-11): two queries in total, with {table} placeholders and bound
        // parameters. They replace the old string-built SQL, which used $CFG->prefix
        // and ran one query per attempt for every lesson on every page view (N+1).
        [$insql, $inparams] = $DB->get_in_or_equal(array_keys($visiblecms), SQL_PARAMS_NAMED, 'lid');

        // Number of essay pages in each lesson.
        $countsql = "SELECT p.lessonid, COUNT(p.id) AS nbessays
                       FROM {lesson_pages} p
                      WHERE p.lessonid $insql
                        AND p.qtype = :qtype
                   GROUP BY p.lessonid";
        $essaycounts = $DB->get_records_sql_menu($countsql, $inparams + ['qtype' => self::ESSAY_QTYPE]);

        // Lessons where the current user has answered at least one essay.
        $attemptsql = "SELECT DISTINCT a.lessonid
                         FROM {lesson_attempts} a
                         JOIN {lesson_pages} p ON p.id = a.pageid
                        WHERE a.userid = :userid
                          AND p.qtype = :qtype
                          AND a.lessonid $insql";
        $attempted = $DB->get_fieldset_sql($attemptsql,
            $inparams + ['userid' => $USER->id, 'qtype' => self::ESSAY_QTYPE]);
        if (empty($attempted)) {
            return $this->content;
        }
        $attempted = array_flip($attempted);

        $items = '';
        // Lessons are listed in course order (the old code used database order).
        foreach ($visiblecms as $lessonid => $cm) {
            if (!isset($attempted[$lessonid])) {
                continue;
            }
            $nbessaysinlesson = (int) ($essaycounts[$lessonid] ?? 0);

            $a = new stdClass();
            // PATCH (2026-11): the lesson name now goes through format_string() (XSS
            // escaping plus multilang filters). The old code printed it raw. The
            // unescaped copy is used only for the title attribute, which html_writer
            // escapes with s().
            $a->lessonname = format_string($cm->name, true, ['context' => $cm->context, 'escape' => false]);
            $a->nbessaysinlesson = $nbessaysinlesson;
            $a->essay = get_string($nbessaysinlesson == 1 ? 'essay' : 'essays', 'lesson');

            // PATCH (2026-11): build the link with moodle_url and html_writer. The old
            // code joined strings by hand, left the href unquoted and did not escape
            // the title attribute.
            $url = new moodle_url('/blocks/lesson_essay_feedback/view_report.php',
                ['cmid' => $cm->id, 'lessonid' => $lessonid]);
            $linktext = format_string($cm->name, true, ['context' => $cm->context]) . ' [' . $nbessaysinlesson . ']';
            $link = html_writer::link($url, $linktext,
                ['title' => get_string('clicktosee', 'block_lesson_essay_feedback', $a)]);
            $items .= html_writer::tag('li', $link);
        }

        // PATCH (2026-11): wrap the <li> items in a <ul>. The old code output bare
        // <li> elements, which is invalid HTML.
        if ($items !== '') {
            $this->content->text = html_writer::tag('ul', $items, ['class' => 'block_lesson_essay_feedback_list']);
        }
        return $this->content;
    }

    /**
     * Allows the block to be added multiple times to a single page
     * @return boolean
     */
    public function instance_allow_multiple() {
        return false;
    }

    /**
     * Core function, specifies where the block can be used.
     * @return array
     */
    public function applicable_formats() {
        return ['all' => true];
    }
}
