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
 * Strings for component 'lesson_essay_feedback', language 'en', branch 'MOODLE_25_STABLE'
 *
 * @package    block_lesson_essay_feedback
 * @copyright  Joseph Rézeau - moodle@rezeau.org
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// PATCH (2026-11): &quot; replaced with plain quotes. The string is now used in a
// title attribute that html_writer escapes, so the entities would have shown literally.
$string['clicktosee'] = 'Click to display Teacher\'s comments and your score for {$a->nbessaysinlesson} {$a->essay} in Lesson "{$a->lessonname}"';
$string['essayprompt'] = 'Essay #{$a} prompt:';
$string['finish'] = 'Finish {$a}';
$string['graderscomments'] = 'Teacher\'s comments and score:';
$string['graderscommentsandscore'] = 'Teacher\'s comments and score for Essays in Lesson:';
$string['incompletelesson'] = 'This essay was submitted in an incomplete lesson started on {$a}. You must finish that lesson before it can be graded by the teacher!';
$string['lesson_essay_feedback:addinstance'] = 'Add a new lesson_essay_feedback block';
$string['lesson_essay_feedback:myaddinstance'] = 'Add a new lesson_essay_feedback block to the My Moodle page';
$string['newgrade'] = 'Your grade for the lesson has been changed to {$a}&#37;';
$string['pluginname'] = 'Lesson essays feedback';
// PATCH (2026-11): new string for the privacy null provider (classes/privacy/provider.php).
$string['privacy:metadata'] = 'The Lesson essays feedback block does not store any personal data. It only displays essay attempts, comments and grades stored by the Lesson activity.';
$string['score'] = 'You have received {$a->earned} out of {$a->outof} for this essay question.';
$string['yourresponse'] = 'Your response:';
