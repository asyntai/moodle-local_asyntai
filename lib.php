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
 * Plugin library functions.
 *
 * @package     local_asyntai
 * @copyright   2025 Asyntai <hello@asyntai.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

define('ASYNTAI_WIDGET_URL', 'https://widget.asyntai.com/static/js/chat-widget.js');

/**
 * Where the widget script is loaded from.
 *
 * The widget moved to its own host. Sites that connected before that still
 * have the old address saved from the day they connected, and asking a
 * hundred administrators to reconnect is not reasonable. So the old address
 * is swapped for the new one here, when the page is built. Only that exact
 * address is swapped: anything else an administrator set deliberately, or
 * anything we may serve from elsewhere later, is left alone.
 *
 * @return string
 */
function local_asyntai_script_url() {
    $src = (string) get_config('local_asyntai', 'script_url');
    if ($src === '') {
        return ASYNTAI_WIDGET_URL;
    }
    $host = parse_url($src, PHP_URL_HOST);
    $path = parse_url($src, PHP_URL_PATH);
    if (in_array($host, array('asyntai.com', 'www.asyntai.com'), true)
            && $path === '/static/js/chat-widget.js') {
        return ASYNTAI_WIDGET_URL;
    }
    return $src;
}

/**
 * Page types of a quiz attempt in progress: the question pages and the
 * summary page shown before the student submits.
 */
define('ASYNTAI_QUIZ_PAGETYPES', array('mod-quiz-attempt', 'mod-quiz-summary'));

/**
 * Page types of an assignment submission in progress: the page where the
 * student writes or uploads the work, and the page that confirms it.
 */
define('ASYNTAI_ASSIGN_PAGETYPES', array('mod-assign-editsubmission', 'mod-assign-submit'));

/**
 * Whether the chat widget is left out of this page.
 *
 * During a quiz attempt the widget is hidden by default, so the assistant is
 * not available while students answer questions. The administrator can turn
 * this off on the plugin page (config showinquiz).
 *
 * When the administrator limits the widget to logged-in users (config
 * onlyloggedin), visitors who are not logged in and guests do not get it.
 *
 * On Site administration pages the widget is hidden by default, because only
 * administrators use them. The administrator can turn this off on the plugin
 * page (config showinadmin).
 *
 * When the administrator hides the widget from staff (config hidestaff), site
 * administrators, managers, course creators and teachers do not get it.
 *
 * When the administrator limits the widget to some courses and categories
 * (config limitcourses), it is left out of every page outside those courses.
 *
 * When the administrator hides the widget during assignments (config
 * hideinassign), it is left out while a student works on a submission.
 *
 * @param moodle_page $page
 * @return bool
 */
function local_asyntai_hidden_on_page($page) {
    if (get_config('local_asyntai', 'limitcourses')
            && !local_asyntai_course_is_ticked($page->course)) {
        return true;
    }
    if (get_config('local_asyntai', 'onlyloggedin') && (!isloggedin() || isguestuser())) {
        return true;
    }
    if (get_config('local_asyntai', 'hidestaff') && local_asyntai_user_is_staff()) {
        return true;
    }
    $pagetype = (string) $page->pagetype;
    if (!get_config('local_asyntai', 'showinadmin') && strpos($pagetype, 'admin-') === 0) {
        return true;
    }
    if (get_config('local_asyntai', 'hideinassign') && in_array($pagetype, ASYNTAI_ASSIGN_PAGETYPES, true)) {
        return true;
    }
    if (get_config('local_asyntai', 'showinquiz')) {
        return false;
    }
    return in_array($pagetype, ASYNTAI_QUIZ_PAGETYPES, true);
}

/**
 * Whether a course is ticked, by itself or through one of its categories.
 *
 * @param stdClass $course
 * @return bool
 */
function local_asyntai_course_is_ticked($course) {
    global $DB;

    if (in_array((int) $course->id, local_asyntai_show_course_ids(), true)) {
        return true;
    }
    $categoryids = local_asyntai_show_category_ids();
    if (!$categoryids || empty($course->category)) {
        return false;
    }
    // The path holds the category and all its parents, for example /2/5/9.
    $path = (string) $DB->get_field('course_categories', 'path', array('id' => $course->category));
    return (bool) array_intersect($categoryids, array_map('intval', explode('/', $path)));
}

/**
 * The course categories the administrator limited the widget to.
 *
 * @return int[]
 */
function local_asyntai_show_category_ids() {
    $ids = array_map('intval', explode(',', (string) get_config('local_asyntai', 'showcategories')));
    return array_values(array_filter($ids, function($id) {
        return $id > 0;
    }));
}

/**
 * The courses the administrator limited the widget to.
 *
 * Course 1 is the site front page, never a real course, so it is dropped.
 *
 * @return int[]
 */
function local_asyntai_show_course_ids() {
    $ids = array_map('intval', explode(',', (string) get_config('local_asyntai', 'showcourses')));
    return array_values(array_filter($ids, function($id) {
        return $id > 1;
    }));
}

/**
 * Whether the current user is staff: a site administrator, or a user with a
 * manager, course creator or teacher role anywhere on the site.
 *
 * The answer is kept in the session, so the role lookup runs once per user
 * and session, not on every page.
 *
 * @return bool
 */
function local_asyntai_user_is_staff() {
    global $DB, $SESSION, $USER;

    if (!isloggedin() || isguestuser()) {
        return false;
    }
    if (is_siteadmin()) {
        return true;
    }
    $userid = (int) $USER->id;
    if (isset($SESSION->local_asyntai_staff) && $SESSION->local_asyntai_staff['userid'] === $userid) {
        return $SESSION->local_asyntai_staff['isstaff'];
    }
    list($insql, $params) = $DB->get_in_or_equal(
        array('manager', 'coursecreator', 'editingteacher', 'teacher'), SQL_PARAMS_NAMED);
    $params['userid'] = $userid;
    $isstaff = $DB->record_exists_sql(
        "SELECT 1
           FROM {role_assignments} ra
           JOIN {role} r ON r.id = ra.roleid
          WHERE ra.userid = :userid AND r.archetype $insql", $params);
    $SESSION->local_asyntai_staff = array('userid' => $userid, 'isstaff' => $isstaff);
    return $isstaff;
}

/**
 * Inject the Asyntai chat widget on all pages when configured.
 * This runs on most page loads as navigation is built.
 *
 * @param global_navigation $nav
 * @return void
 */
function local_asyntai_extend_navigation(global_navigation $nav) {
    global $PAGE;

    $siteid = (string) get_config('local_asyntai', 'site_id');
    if ($siteid === '') {
        return;
    }
    if (local_asyntai_hidden_on_page($PAGE)) {
        return;
    }
    $scripturl = local_asyntai_script_url();

    // Inline loader mirrors other CMS plugins: injects the widget script only
    // after the page's load event, since an async script tag still holds the
    // load event open until its fetch times out when Asyntai is unreachable.
    $code = '(function(){var l=function(){var s=document.createElement("script");s.src=' . json_encode($scripturl) . ';s.async=true;s.setAttribute("data-asyntai-id",' . json_encode($siteid) . ');document.head.appendChild(s)};if(document.readyState==="complete"){l()}else{window.addEventListener("load",l)}})();';
    $PAGE->requires->js_init_code($code);
}

