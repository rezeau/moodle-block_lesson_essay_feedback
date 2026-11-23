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
 * Version details
 *
 * @package    block_lesson_essay_feedback
 * @copyright  Joseph Rézeau - moodle@rezeau.org
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->version   = 2026112100;
// PATCH (2026-11): minimum raised from 2014050800 (Moodle 2.7) to 2024042200
// (Moodle 4.4), the oldest version that can upgrade to 5.3. The patched code uses
// APIs that do not exist in 2.7. Lower this only after testing on older versions.
$plugin->requires  = 2024042200;
// PATCH (2026-11): declares the tested branch range (4.4 to 5.3).
$plugin->supported = [404, 503];
$plugin->component = 'block_lesson_essay_feedback';
$plugin->maturity = MATURITY_STABLE;
// PATCH (2026-11): release label updated (was '5.0').
$plugin->release = '5.1';
